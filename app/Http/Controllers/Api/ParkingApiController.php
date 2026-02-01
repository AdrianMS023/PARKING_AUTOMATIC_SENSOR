<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ParkingSlot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ParkingApiController extends Controller
{
    public function set(Request $request)
    {
        $request->validate([
            'slot_terisi' => 'required|integer|min:0',
            'total_slot'  => 'required|integer|min:1'
        ]);

        $slotTerisi = $request->slot_terisi;
        $totalSlot  = $request->total_slot;

        // CUMULATIVE: Hanya mark slot yang dikasih sebagai TERISI
        // Slot yang sebelumnya TERISI tetap TERISI
        
        $exitDetected = false;

        if ($slotTerisi >= 1 && $slotTerisi <= 4) {
            // Mark slot ini sebagai TERISI (cumulative - tidak reset yang lain)
            $slot = ParkingSlot::where('slot_number', $slotTerisi)->first();
            
            if ($slot && $slot->status == 'KOSONG') {
                // Masuk baru - reset entry_time dan clear exit_time
                $slot->update([
                    'status' => 'TERISI', 
                    'entry_time' => now(),
                    'exit_time' => null  // Clear exit time untuk kendaraan baru
                ]);
            }
        } else if ($slotTerisi == 0) {
            // Event KELUAR terdeteksi - perlu user pilih parking mana yang keluar
            $exitDetected = true;
            
            // Store flag exit ke cache/session untuk 35 detik (lebih lama dari timeout 30 detik Arduino)
            \Illuminate\Support\Facades\Cache::put('parking_exit_alert', true, now()->addSeconds(35));
        }

        // Update parking summary
        DB::table('parkings')->updateOrInsert(
            ['id' => 1],
            [
                'used_slot'  => ParkingSlot::where('status', 'TERISI')->count(),
                'total_slot' => $totalSlot,
                'updated_at' => now()
            ]
        );

        return response()->json([
            'status' => 'success',
            'used' => ParkingSlot::where('status', 'TERISI')->count(),
            'total' => $totalSlot,
            'exit_detected' => $exitDetected
        ]);
    }

    public function status()
    {
        $slots = ParkingSlot::orderBy('slot_number')->get();
        
        // Initialize default slots jika belum ada
        if ($slots->count() == 0) {
            for ($i = 1; $i <= 4; $i++) {
                ParkingSlot::create([
                    'slot_number' => $i,
                    'status' => 'KOSONG'
                ]);
            }
            $slots = ParkingSlot::orderBy('slot_number')->get();
        }

        $used = $slots->where('status', 'TERISI')->count();
        $total = $slots->count();

        // Get total masuk dan keluar
        $parking = DB::table('parkings')->where('id', 1)->first();
        $totalMasuk = $parking->total_masuk ?? 0;
        $totalKeluar = $parking->total_keluar ?? 0;

        // Check exit alert dari cache
        $exitDetected = \Illuminate\Support\Facades\Cache::has('parking_exit_alert');

        return response()->json([
            'total' => $total,
            'used' => $used,
            'available' => $total - $used,
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'exit_detected' => $exitDetected,
            'slots' => $slots
        ]);
    }

    // Endpoint untuk entry kendaraan di slot tertentu
    public function entry(Request $request)
    {
        $request->validate([
            'slot_number' => 'required|integer|min:1|max:4'
        ]);

        $slot = ParkingSlot::where('slot_number', $request->slot_number)->first();

        if (!$slot) {
            return response()->json([
                'status' => 'error',
                'message' => 'Slot not found'
            ], 404);
        }

        if ($slot->status == 'TERISI') {
            return response()->json([
                'status' => 'error',
                'message' => 'Slot already occupied'
            ], 400);
        }

        $slot->update([
            'status' => 'TERISI',
            'entry_time' => now()
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Vehicle entered',
            'slot' => $slot
        ]);
    }

    // Endpoint untuk get parking slots yang TERISI
    public function getOccupied()
    {
        $occupiedSlots = ParkingSlot::where('status', 'TERISI')
            ->orderBy('slot_number')
            ->get();

        return response()->json([
            'occupied_slots' => $occupiedSlots
        ]);
    }

    // Endpoint untuk Arduino mendeteksi exit kendaraan
    public function exitDetected(Request $request)
    {
        try {
            $request->validate([
                'total_slot'  => 'required|integer|min:1'
            ]);

            // Cache-only check - jangan query database
            $hasExitAlert = \Illuminate\Support\Facades\Cache::has('parking_exit_alert');
            
            if ($hasExitAlert) {
                $timestamp = date('H:i:s');
                Log::info("[$timestamp] 🔔 Exit alert detected - will consume flag");
                // Consume alert (hapus flag) - tapi delay sedikit untuk multiple reads
                \Illuminate\Support\Facades\Cache::forget('parking_exit_alert');
            }

            return response()->json([
                'status' => 'success',
                'exit_detected' => $hasExitAlert,
                'timestamp' => now()
            ]);
        } catch (\Exception $e) {
            Log::error('EXIT-DETECTED ERROR: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'exit_detected' => false
            ], 200); // Return 200 to prevent HTML error page
        }
    }

    // Endpoint untuk exit kendaraan dari slot tertentu
    public function exit(Request $request)
    {
        $request->validate([
            'slot_number' => 'required|integer|min:1|max:4'
        ]);

        $slot = ParkingSlot::where('slot_number', $request->slot_number)->first();

        if (!$slot) {
            return response()->json([
                'status' => 'error',
                'message' => 'Slot not found'
            ], 404);
        }

        if ($slot->status == 'KOSONG') {
            return response()->json([
                'status' => 'error',
                'message' => 'Slot already empty'
            ], 400);
        }

        $slot->update([
            'status' => 'KOSONG',
            'exit_time' => now()
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Vehicle exited',
            'slot' => $slot
        ]);
    }

    // Endpoint untuk reset semua parking slots ke KOSONG
    public function reset()
    {
        // Reset semua slots ke KOSONG
        ParkingSlot::query()->update(['status' => 'KOSONG', 'entry_time' => null, 'exit_time' => null]);

        // Reset parking summary
        DB::table('parkings')->updateOrInsert(
            ['id' => 1],
            [
                'used_slot'  => 0,
                'total_slot' => 4,
                'updated_at' => now()
            ]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'All parking slots reset to KOSONG',
            'used' => 0,
            'total' => 4
        ]);
    }

    // Endpoint untuk update total masuk dan keluar
    public function totals(Request $request)
    {
        $request->validate([
            'total_masuk' => 'required|integer|min:0',
            'total_keluar' => 'required|integer|min:0'
        ]);

        $totalMasuk = $request->total_masuk;
        $totalKeluar = $request->total_keluar;

        DB::table('parkings')->updateOrInsert(
            ['id' => 1],
            [
                'total_masuk' => $totalMasuk,
                'total_keluar' => $totalKeluar,
                'updated_at' => now()
            ]
        );

        return response()->json([
            'status' => 'success',
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar
        ]);
    }

    // Endpoint untuk get recent activity
    public function recentActivity()
    {
        $slots = ParkingSlot::orderBy('slot_number')->get();
        $activities = [];

        foreach ($slots as $slot) {
            // Tambah entry activity jika ada entry_time
            if ($slot->entry_time) {
                $activities[] = [
                    'slot_number' => $slot->slot_number,
                    'type' => 'Entry',
                    'time' => $slot->entry_time,
                    'timestamp' => strtotime($slot->entry_time) // untuk sorting
                ];
            }

            // Tambah exit activity jika ada exit_time
            if ($slot->exit_time) {
                $activities[] = [
                    'slot_number' => $slot->slot_number,
                    'type' => 'Exit',
                    'time' => $slot->exit_time,
                    'timestamp' => strtotime($slot->exit_time)
                ];
            }
        }

        // Sort by timestamp descending (terbaru duluan)
        usort($activities, function($a, $b) {
            return $b['timestamp'] - $a['timestamp'];
        });

        // Ambil 10 aktivitas terbaru
        $activities = array_slice($activities, 0, 10);

        return response()->json([
            'activities' => $activities
        ]);
    }

    // Endpoint untuk konfirmasi exit - sinyal ke Arduino untuk buka gate
    public function confirmExit(Request $request)
    {
        $request->validate([
            'slot_number' => 'required|integer|min:1|max:4'
        ]);

        $timestamp = date('H:i:s');
        $slotNumber = $request->slot_number;

        // Set flag di cache untuk Arduino polling
        \Illuminate\Support\Facades\Cache::put('exit_confirmed', true, now()->addSeconds(25));
        \Illuminate\Support\Facades\Cache::put('exit_slot_confirmed', $slotNumber, now()->addSeconds(25));

        // Verify cache was set correctly
        $confirmed = \Illuminate\Support\Facades\Cache::get('exit_confirmed');
        $slotFromCache = \Illuminate\Support\Facades\Cache::get('exit_slot_confirmed');

        Log::info("[$timestamp] ✅ EXIT CONFIRMED - Slot: $slotNumber | Cache verified: confirmed=$confirmed, slot=$slotFromCache");

        return response()->json([
            'status' => 'success',
            'message' => 'Exit confirmed - servo will move',
            'slot_number' => $slotNumber,
            'cache_verified' => $confirmed && $slotFromCache == $slotNumber,
            'timestamp' => $timestamp
        ]);
    }

    // Endpoint untuk Arduino check apakah exit sudah dikonfirmasi
    public function checkExitConfirmed()
    {
        $timestamp = date('H:i:s');
        
        $isConfirmed = \Illuminate\Support\Facades\Cache::has('exit_confirmed');
        $slot = \Illuminate\Support\Facades\Cache::get('exit_slot_confirmed', null);

        if ($isConfirmed) {
            Log::info("[$timestamp] ✅ ARDUINO RECEIVED CONFIRMATION for slot: $slot");
            // Consume flag (hapus after Arduino baca)
            \Illuminate\Support\Facades\Cache::forget('exit_confirmed');
            \Illuminate\Support\Facades\Cache::forget('exit_slot_confirmed');
        } else {
            Log::info("[$timestamp] ⏳ WAITING for user confirmation... (cache check #)");
        }

        return response()->json([
            'status' => 'success',
            'exit_confirmed' => $isConfirmed,
            'slot_number' => $slot,
            'timestamp' => $timestamp
        ]);
    }

    // Endpoint untuk reset exit alert (user tutup modal tanpa confirm)
    public function resetExitAlert()
    {
        \Illuminate\Support\Facades\Cache::forget('parking_exit_alert');
        Log::info('🔄 Exit alert reset - modal closed without confirmation');

        return response()->json([
            'status' => 'success',
            'message' => 'Exit alert reset'
        ]);
    }

    // Endpoint untuk cek status cache (debug)
    public function debugStatus()
    {
        return response()->json([
            'status' => 'success',
            'exit_alert' => \Illuminate\Support\Facades\Cache::has('parking_exit_alert'),
            'exit_confirmed' => \Illuminate\Support\Facades\Cache::has('exit_confirmed'),
            'exit_slot_confirmed' => \Illuminate\Support\Facades\Cache::get('exit_slot_confirmed', null),
            'timestamp' => now()
        ]);
    }
}

