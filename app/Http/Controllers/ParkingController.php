<?php

namespace App\Http\Controllers;

use App\Models\ParkingSlot;
use Illuminate\Support\Facades\DB;

class ParkingController extends Controller
{
    public function index()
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

        return view('welcome', [
            'total' => $total,
            'used' => $used,
            'available' => $total - $used,
            'slots' => $slots
        ]);
    }
}