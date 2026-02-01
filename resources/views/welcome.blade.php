<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Smart Parking Dashboard</title>
  <meta http-equiv="refresh" content="300" />
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
      height: 100vh;
      overflow: hidden;
      background: linear-gradient(135deg, #f0f4f8 0%, #d9e8f5 100%);
      padding: 8px;
    }

    .dashboard {
      display: grid;
      grid-template-rows: auto 1fr;
      gap: 8px;
      height: 100%;
    }

    /* HEADER */
    .header {
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .header h1 {
      font-size: 24px;
      font-weight: 700;
      color: #333;
    }

    .header-right {
      display: flex;
      gap: 20px;
      align-items: center;
    }

    .status-badge {
      background: #2ecc71;
      color: white;
      padding: 8px 16px;
      border-radius: 20px;
      font-weight: 600;
      font-size: 14px;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .status-badge::before {
      content: '✓';
      font-weight: bold;
    }

    .date-time {
      text-align: right;
      color: #333;
    }

    .date-time .time {
      font-size: 14px;
      font-weight: 700;
    }

    .date-time .date {
      font-size: 12px;
      color: #666;
    }

    /* MAIN CONTENT */
    .main-content {
      display: grid;
      grid-template-columns: 1.2fr 1.5fr 1.2fr;
      gap: 12px;
      height: 100%;
    }

    /* CARD */
    .card {
      background: white;
      border-radius: 12px;
      border: 2px solid #333;
      padding: 12px;
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }

    .card-title {
      font-size: 11px;
      font-weight: 700;
      color: #0066cc;
      margin-bottom: 8px;
      text-transform: uppercase;
      letter-spacing: 1px;
    }

    /* SPOTS AVAILABLE SECTION */
    .spots-available {
      display: flex;
      flex-direction: column;
      gap: 6px;
    }

    .stat-number {
      font-size: 32px;
      font-weight: 700;
      color: #333;
    }

    .progress-bar {
      width: 100%;
      height: 24px;
      background: #e0e0e0;
      border-radius: 12px;
      overflow: hidden;
    }

    .progress-bar-fill {
      height: 100%;
      background: linear-gradient(90deg, #0066cc 0%, #0052a3 100%);
      width: 25%;
      border-radius: 12px;
    }

    .parking-map {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 6px;
      flex: 1;
      margin-top: 6px;
      min-height: 0;
    }

    .parking-slot {
      border: 2px solid #333;
      border-radius: 10px;
      padding: 8px;
      text-align: center;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      gap: 4px;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .parking-slot:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .parking-slot.available {
      background: #f0f7ff;
    }

    .parking-slot.occupied {
      background: #fff5f5;
    }

    .slot-badge {
      display: inline-block;
      padding: 4px 12px;
      border-radius: 16px;
      font-size: 11px;
      font-weight: 700;
    }

    .slot-badge.available {
      background: #2ecc71;
      color: white;
    }

    .slot-badge.occupied {
      background: #e74c3c;
      color: white;
    }

    .slot-icon {
      font-size: 18px;
    }

    .slot-name {
      font-size: 10px;
      font-weight: 700;
      color: #333;
    }

    /* CAR IMAGE PLACEHOLDER */
    .car-image-placeholder {
      width: 100%;
      height: 60px;
      background: linear-gradient(135deg, #e0e0e0 0%, #f0f0f0 100%);
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #999;
      font-size: 12px;
      border: 2px dashed #ccc;
      margin-bottom: 8px;
    }

    /* PARKING FEES SECTION */
    .parking-fees {
      display: flex;
      flex-direction: column;
      gap: 8px;
      flex: 1;
      overflow-y: auto;
    }

    .parking-fees::-webkit-scrollbar {
      width: 6px;
    }

    .parking-fees::-webkit-scrollbar-track {
      background: #f1f1f1;
      border-radius: 10px;
    }

    .parking-fees::-webkit-scrollbar-thumb {
      background: #0066cc;
      border-radius: 10px;
    }

    .fee-card {
      background: linear-gradient(135deg, #cce9ff 0%, #b3deff 100%);
      border-radius: 10px;
      padding: 8px;
      border: 1px solid #0066cc;
    }

    .fee-card-title {
      font-weight: 700;
      color: #333;
      margin-bottom: 6px;
      font-size: 11px;
    }

    .fee-card-info {
      font-size: 12px;
      color: #555;
      line-height: 1.6;
    }

    .fee-label {
      font-weight: 600;
      color: #333;
    }

    /* PARKING STATS */
    .parking-stats {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 6px;
      margin-top: 8px;
    }

    .stat-box {
      background: linear-gradient(135deg, #e8f5ff 0%, #d4ebff 100%);
      border-radius: 10px;
      padding: 8px;
      border: 1px solid #0066cc;
      text-align: center;
    }

    .stat-box-label {
      font-size: 11px;
      font-weight: 700;
      color: #0066cc;
      text-transform: uppercase;
      margin-bottom: 8px;
    }

    .stat-box-value {
      font-size: 20px;
      font-weight: 700;
      color: #333;
    }

    .stat-box-change {
      font-size: 11px;
      color: #2ecc71;
      margin-top: 4px;
      font-weight: 600;
    }

    /* RECENT ACTIVITY SECTION */
    .recent-activity {
      display: flex;
      flex-direction: column;
      gap: 12px;
      flex: 1;
      overflow-y: auto;
    }

    .recent-activity::-webkit-scrollbar {
      width: 6px;
    }

    .recent-activity::-webkit-scrollbar-track {
      background: #f1f1f1;
      border-radius: 10px;
    }

    .recent-activity::-webkit-scrollbar-thumb {
      background: #0066cc;
      border-radius: 10px;
    }

    .activity-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 12px;
    }

    .activity-table thead {
      background: #f0f7ff;
      border-bottom: 2px solid #0066cc;
    }

    .activity-table th {
      padding: 10px 8px;
      font-weight: 700;
      color: #0066cc;
      text-align: left;
      text-transform: uppercase;
      font-size: 11px;
    }

    .activity-table td {
      padding: 10px 8px;
      border-bottom: 1px solid #e0e0e0;
      color: #555;
    }

    .activity-status {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 12px;
      font-weight: 700;
      font-size: 10px;
      text-align: center;
      width: 60px;
    }

    .activity-status.entry {
      background: #d4edda;
      color: #2ecc71;
    }

    .activity-status.exit {
      background: #f8d7da;
      color: #e74c3c;
    }

    /* PARKING AREA IMAGE PLACEHOLDER */
    .parking-area-placeholder {
      width: 100%;
      height: 200px;
      background: linear-gradient(135deg, #e0e0e0 0%, #f0f0f0 100%);
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #999;
      font-size: 14px;
      border: 2px dashed #ccc;
      margin-bottom: 12px;
    }

    /* MODAL STYLES */
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 0, 0, 0.6);
      animation: fadeIn 0.3s ease;
    }

    .modal.show {
      display: flex;
      align-items: center;
      justify-content: center;
    }

    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }

    .modal-content {
      background: white;
      padding: 32px;
      border-radius: 16px;
      border: 3px solid #333;
      text-align: center;
      box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
      animation: slideIn 0.3s ease;
      min-width: 400px;
    }

    @keyframes slideIn {
      from { transform: translateY(-50px); opacity: 0; }
      to { transform: translateY(0); opacity: 1; }
    }

    .modal-title {
      font-size: 24px;
      font-weight: 700;
      color: #333;
      margin-bottom: 24px;
    }

    .slots-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 16px;
      margin-bottom: 24px;
    }

    .slot-btn {
      padding: 16px;
      border: 2px solid #0066cc;
      background: #e8f5ff;
      border-radius: 12px;
      font-size: 16px;
      font-weight: 700;
      color: #0066cc;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .slot-btn:hover {
      background: #0066cc;
      color: white;
      transform: scale(1.05);
    }

    .slot-btn:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }

    .modal-buttons {
      display: flex;
      gap: 12px;
      justify-content: center;
    }

    .btn {
      padding: 12px 24px;
      border: none;
      border-radius: 8px;
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .btn-exit {
      background: #e74c3c;
      color: white;
    }

    .btn-exit:hover {
      background: #c0392b;
    }

    .btn-cancel {
      background: #bdc3c7;
      color: white;
    }

    .btn-cancel:hover {
      background: #95a5a6;
    }

    .exit-button-container {
      display: flex;
      justify-content: center;
      margin-top: 8px;
    }

    .btn-exit-main {
      background: #e74c3c;
      color: white;
      padding: 12px 24px;
      border: none;
      border-radius: 12px;
      font-size: 16px;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .btn-exit-main:hover {
      background: #c0392b;
      transform: scale(1.05);
    }
  </style>
</head>
<body>

<div class="dashboard">
  <!-- HEADER -->
  <div class="header">
    <h1>DASHBOARD</h1>
    <div class="header-right">
      <div class="status-badge">System Online</div>
      <div class="date-time">
        <div class="time" id="current-time">00:00</div>
        <div class="date" id="current-date">Oct 24, 2025</div>
      </div>
    </div>
  </div>

  <!-- MAIN CONTENT -->
  <div class="main-content">
    <!-- LEFT: SPOTS AVAILABLE -->
    <div class="card">
      <div class="card-title">Spot's Available</div>
      
      <div class="car-image-placeholder">[Gambar Mobil]</div>
      
      <div class="spots-available">
        <div class="stat-number"><span id="used-slots">{{ $used }}</span> / <span id="total-slots">{{ $total }}</span></div>
        <div class="progress-bar">
          <div class="progress-bar-fill"></div>
        </div>

        <div class="parking-map" id="parking-slots">
          @foreach($slots as $slot)
          <div class="parking-slot {{ $slot->status == 'TERISI' ? 'occupied' : 'available' }}" data-slot="{{ $slot->slot_number }}">
            <span class="slot-badge {{ $slot->status == 'TERISI' ? 'occupied' : 'available' }}">{{ $slot->status }}</span>
            <div class="slot-icon">🅿️</div>
            <div class="slot-name">PARKIR {{ str_pad($slot->slot_number, 2, '0', STR_PAD_LEFT) }}</div>
          </div>
          @endforeach
        </div>
      </div>

      <div class="exit-button-container">
        <button class="btn-exit-main" onclick="openExitModal()">🚗 KELUAR</button>
      </div>
    </div>

    <!-- CENTER: PARKING AREA & FEES -->
    <div class="card" style="display: grid; grid-template-rows: auto auto 1fr;">
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 16px;">
        <div class="stat-box">
          <div class="stat-box-label">Total Masuk</div>
          <div class="stat-box-value" id="total-masuk">00</div>
          <div class="stat-box-change">Hari ini</div>
        </div>
        <div class="stat-box">
          <div class="stat-box-label">Total Keluar</div>
          <div class="stat-box-value" id="total-keluar">00</div>
          <div class="stat-box-change">Hari ini</div>
        </div>
      </div>

      <div style="display: flex; flex-direction: column; gap: 12px;">
        <div class="card-title">Parkir Detail</div>
      <div class="parking-fees" id="parking-details">
        <!-- Dinamis di-generate oleh JavaScript -->
      </div>
      </div>
    </div>
    <div class="card">
      <div class="card-title">Recent Activity</div>
      <div style="font-size: 12px; font-weight: 700; color: #999; margin-bottom: 12px;">Lihat Semua</div>
      
      <table class="activity-table">
        <thead>
          <tr>
            <th>Parking Number</th>
            <th>Status</th>
            <th>Time</th>
          </tr>
        </thead>
        <tbody id="recent-activity-body">
          <tr><td colspan="3" style="text-align: center; color: #999;">Loading activities...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>

<script>
// State untuk track exit event
let lastExitStatus = false;
let exitModalOpened = false;
let lastStatusData = null;

// Function untuk fetch dan update semua data
function updateParkingStatus() {
  fetch('/api/parking/status')
    .then(response => response.json())
    .then(data => {
      lastStatusData = data;
      
      // Update counter
      document.getElementById('used-slots').textContent = data.used;
      document.getElementById('total-slots').textContent = data.total;

      // Update total masuk dan keluar dengan format 2 digit
      const totalMasuk = String(data.total_masuk || 0).padStart(2, '0');
      const totalKeluar = String(data.total_keluar || 0).padStart(2, '0');
      document.getElementById('total-masuk').textContent = totalMasuk;
      document.getElementById('total-keluar').textContent = totalKeluar;

      // Update progress bar
      const totalSlots = data.total || 4;
      const usedSlots = data.used || 0;
      const percentage = totalSlots > 0 ? (usedSlots / totalSlots) * 100 : 0;
      document.querySelector('.progress-bar-fill').style.width = percentage + '%';

      // Update setiap slot
      data.slots.forEach(slot => {
        const slotElement = document.querySelector(`[data-slot="${slot.slot_number}"]`);
        if (slotElement) {
          const badge = slotElement.querySelector('.slot-badge');
          
          // Update class dan text
          if (slot.status === 'TERISI') {
            slotElement.classList.remove('available');
            slotElement.classList.add('occupied');
            badge.classList.remove('available');
            badge.classList.add('occupied');
            badge.textContent = 'TERISI';
          } else {
            slotElement.classList.remove('occupied');
            slotElement.classList.add('available');
            badge.classList.remove('occupied');
            badge.classList.add('available');
            badge.textContent = 'KOSONG';
          }
        }
      });

      // Update parking details dari data ini juga
      renderParkingDetails(data.slots);

      // Check untuk exit detection di sini juga
      if (data.exit_detected && !exitModalOpened) {
        console.log('✅ Exit detected from Arduino - opening modal');
        exitModalOpened = true;
        openExitModal();
      }
    })
    .catch(error => console.error('Error:', error));
}

// Fetch initial data immediately saat page load
updateParkingStatus();

// Consolidated polling - fetch status setiap 2000ms (was 500ms - too aggressive!)
// Changed to reduce rate limiting issues
setInterval(updateParkingStatus, 2000);

// Function untuk fetch recent activities
function updateRecentActivity() {
  fetch('/api/parking/recent-activity')
    .then(response => response.json())
    .then(data => {
      renderRecentActivity(data.activities);
    })
    .catch(error => console.error('Error fetching activities:', error));
}

// Fetch recent activities immediately saat page load
updateRecentActivity();

// Fetch recent activities setiap 3000ms (was 500ms - too aggressive!)
// Changed to reduce rate limiting issues
setInterval(updateRecentActivity, 3000);

// Function untuk update current date dan time di header
function updateDateTime() {
  const now = new Date();
  const options = {
    timeZone: 'Asia/Jakarta',
    hour: '2-digit',
    minute: '2-digit',
    hour12: false
  };
  const timeStr = new Intl.DateTimeFormat('id-ID', options).format(now);
  
  const dateOptions = {
    timeZone: 'Asia/Jakarta',
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  };
  const dateStr = new Intl.DateTimeFormat('en-US', dateOptions).format(now);
  
  document.getElementById('current-time').textContent = timeStr;
  document.getElementById('current-date').textContent = dateStr;
}

// Update date/time immediately saat page load
updateDateTime();

// Update date/time setiap detik
setInterval(updateDateTime, 1000);

// Function untuk format time HH:MM:SS
function formatTime(date) {
  if (!date) return '00:00:00';
  let h = String(Math.floor(date / 3600000)).padStart(2, '0');
  let m = String(Math.floor((date % 3600000) / 60000)).padStart(2, '0');
  let s = String(Math.floor((date % 60000) / 1000)).padStart(2, '0');
  return h + ':' + m + ':' + s;
}

// Function untuk format datetime ke Jakarta timezone (HH.MM.SS)
function formatJakartaTime(dateString) {
  if (!dateString) return '00.00.00';
  const date = new Date(dateString);
  // Format ke Jakarta timezone
  const options = {
    timeZone: 'Asia/Jakarta',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hour12: false
  };
  const formatter = new Intl.DateTimeFormat('id-ID', options);
  const parts = formatter.formatToParts(date);
  const hour = parts.find(p => p.type === 'hour')?.value || '00';
  const minute = parts.find(p => p.type === 'minute')?.value || '00';
  const second = parts.find(p => p.type === 'second')?.value || '00';
  return `${hour}.${minute}.${second}`;
}

// Function untuk render parking details
function renderParkingDetails(slots) {
  const container = document.getElementById('parking-details');
  let html = '';

  for (let i = 1; i <= 4; i++) {
    const slot = slots.find(s => s.slot_number === i);
    
    // Show slot jika pernah ada entry_time (tidak peduli status sekarang)
    if (slot && slot.entry_time) {
      const entryTime = new Date(slot.entry_time);
      const exitTime = slot.exit_time ? new Date(slot.exit_time) : null;
      
      // Calculate duration
      let durationMs = 0;
      if (entryTime) {
        const now = new Date();
        // Jika sudah keluar, hitung dari entry ke exit
        // Jika masih di parking, hitung dari entry ke sekarang
        const endTime = exitTime || now;
        durationMs = endTime - entryTime;
      }

      // Jika negative, set ke 0 (prevent display error)
      if (durationMs < 0) durationMs = 0;

      const entryTimeStr = formatJakartaTime(slot.entry_time);
      const exitTimeStr = slot.exit_time ? formatJakartaTime(slot.exit_time) : '00.00.00';
      const durationStr = formatTime(durationMs);
      
      // Color: Green jika TERISI, Gray jika KOSONG
      const bgColor = slot.status === 'TERISI' ? '#cce9ff' : '#f5f5f5';
      const textColor = slot.status === 'TERISI' ? '#0066cc' : '#999';

      html += `
        <div class="fee-card" style="background: ${bgColor}; border-color: ${textColor};">
          <div class="fee-card-title">PARKIR ${String(i).padStart(2, '0')}</div>
          <div class="fee-card-info">
            <div><span class="fee-label">Masuk:</span> ${entryTimeStr}</div>
            <div><span class="fee-label">Durasi:</span> ${durationStr}</div>
            <div><span class="fee-label">Keluar:</span> ${exitTimeStr}</div>
            <div style="margin-top: 8px; text-align: center;">🖨️ Print Receipt</div>
          </div>
        </div>
      `;
    }
  }

  container.innerHTML = html || '<p style="color: #999; text-align: center;">Tidak ada data parkir</p>';
}

// Function untuk render recent activities
function renderRecentActivity(activities) {
  const tbody = document.getElementById('recent-activity-body');
  let html = '';

  if (activities.length === 0) {
    html = '<tr><td colspan="3" style="text-align: center; color: #999;">Tidak ada aktivitas</td></tr>';
  } else {
    activities.forEach(activity => {
      const slotNum = String(activity.slot_number).padStart(2, '0');
      const timeStr = formatJakartaTime(activity.time);
      const statusClass = activity.type === 'Exit' ? 'exit' : 'entry';
      
      html += `
        <tr>
          <td>PARKING ${slotNum}</td>
          <td><span class="activity-status ${statusClass}">${activity.type}</span></td>
          <td>${timeStr}</td>
        </tr>
      `;
    });
  }

  tbody.innerHTML = html;
}

// AGGRESSIVE POLLING CAUSES 429 RATE LIMIT - CHANGED TO CONSERVATIVE INTERVALS

// Exit detection polling every 1.5 seconds (was 200ms - too aggressive!)
let lastExitDetectionCheck = 0;
setInterval(function() {
  const now = Date.now();
  
  fetch('/api/parking/exit-detected?total_slot=4')
    .then(response => {
      // Check if response is JSON before parsing
      if (!response.ok && response.status !== 200) {
        if (response.status === 429) {
          console.warn(`⚠️ Rate limited (429) - server says we're requesting too fast`);
        } else {
          console.warn(`⚠️ exit-detected returned status: ${response.status}`);
        }
        return null;
      }
      return response.json().catch(e => {
        console.error('❌ Failed to parse JSON from exit-detected:', e);
        return null;
      });
    })
    .then(data => {
      if (data && data.exit_detected) {
        console.log('🚨 EXIT DETECTED at', new Date().toLocaleTimeString('id-ID'), '- modalOpened:', exitModalOpened);
        if (!exitModalOpened) {
          console.log('✅ Opening modal NOW');
          exitModalOpened = true;
          openExitModal();
        }
      }
      lastExitDetectionCheck = now;
    })
    .catch(error => {
      console.error('❌ Error polling exit-detected:', error);
    });
}, 1500); // Changed from 200ms to 1500ms (7.5x slower)

// Backup polling every 2 seconds (was 300ms - too aggressive!)
setInterval(function() {
  if (!exitModalOpened) {
    fetch('/api/parking/status')
      .then(response => response.json().catch(() => null))
      .then(data => {
        if (data && data.exit_detected && !exitModalOpened) {
          console.log('✅ Backup exit detection triggered');
          exitModalOpened = true;
          openExitModal();
        }
      })
      .catch(() => {
        // Silent fail for backup polling
      });
  }
}, 2000); // Changed from 300ms to 2000ms (6.6x slower)

// Monitor exit completion - reset flag saat exit selesai
setInterval(function() {
  // Check apakah ada exit yang sedang pending
  if (exitModalOpened && selectedSlot) {
    // Jika modalnya visible, jangan lakukan apa-apa
    if (document.getElementById('exit-modal')?.classList.contains('show')) {
      return;
    }
  }
  
  // Reset flag jika modal sudah ditutup (exit selesai atau dibatalkan)
  if (exitModalOpened && !document.getElementById('exit-modal')?.classList.contains('show')) {
    console.log('🔄 Resetting exit modal flag...');
    exitModalOpened = false;
    selectedSlot = null;
  }
}, 3000); // Changed from 500ms to 3000ms

// Modal Exit Functions
let selectedSlot = null;

function openExitModal() {
  const timestamp = new Date().toLocaleTimeString('id-ID');
  console.log(`🔔 [${timestamp}] openExitModal called`);
  
  fetch('/api/parking/occupied')
    .then(response => {
      if (!response.ok) {
        console.error(`❌ Failed to fetch occupied slots: ${response.status}`);
        alert('Error loading parking slots. Please refresh the page.');
        return null;
      }
      return response.json().catch(e => {
        console.error('❌ Failed to parse occupied slots JSON:', e);
        alert('Error: ' + e.message);
        return null;
      });
    })
    .then(data => {
      if (!data) return; // Failed to fetch
      
      console.log('📋 Occupied slots:', data);
      const slotsGrid = document.getElementById('slots-grid');
      slotsGrid.innerHTML = '';

      if (data.occupied_slots.length === 0) {
        slotsGrid.innerHTML = '<p style="grid-column: 1/-1; color: #999;">Semua parking kosong</p>';
        console.log('⚠️ No occupied slots found');
      } else {
        data.occupied_slots.forEach(slot => {
          const btn = document.createElement('button');
          btn.className = 'slot-btn';
          btn.textContent = 'PARKIR ' + String(slot.slot_number).padStart(2, '0');
          btn.onclick = () => selectSlot(btn, slot.slot_number);
          slotsGrid.appendChild(btn);
        });
        console.log('✅ Created', data.occupied_slots.length, 'slot buttons');
      }

      const modal = document.getElementById('exit-modal');
      modal.classList.add('show');
      console.log('🚪 Modal shown - user should see popup now');
    })
    .catch(error => {
      console.error('❌ Error opening modal:', error);
      alert('Error membuka popup: ' + error.message);
    });
}

function selectSlot(btn, slotNumber) {
  // Remove previous selection
  document.querySelectorAll('.slot-btn').forEach(b => {
    b.style.background = '#e8f5ff';
    b.style.color = '#0066cc';
  });

  // Highlight selected
  btn.style.background = '#0066cc';
  btn.style.color = 'white';
  selectedSlot = slotNumber;
  console.log('📍 Slot terpilih: ' + slotNumber);
}

function closeExitModal() {
  document.getElementById('exit-modal').classList.remove('show');
  selectedSlot = null;
  exitModalOpened = false;
  
  // Reset exit alert flag jika user tutup modal tanpa confirm
  fetch('/api/parking/reset-exit-alert', {
    method: 'POST',
    headers: {
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
    }
  }).catch(() => {});
  
  console.log('🚪 Modal ditutup');
}

function confirmExit() {
  if (!selectedSlot) {
    alert('Pilih parking terlebih dahulu');
    return;
  }

  const slot = selectedSlot; // Save slot number
  const timestamp = new Date().toLocaleTimeString('id-ID');
  
  console.log(`[${timestamp}] 🔄 USER CLICKED CONFIRM - Slot: ${slot}`);
  console.log('🔄 Mengirim request confirm exit untuk slot: ' + slot);
  
  // Step 1: Kirim sinyal ke Arduino bahwa user sudah confirm (servo akan gerak)
  fetch('/api/parking/confirm-exit', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
    },
    body: JSON.stringify({
      slot_number: slot
    })
  })
    .then(response => {
      if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
      return response.json();
    })
    .then(data => {
      const responseTime = new Date().toLocaleTimeString('id-ID');
      console.log(`[${responseTime}] ✅ CONFIRM-EXIT SENT - Server response:`, data);
      console.log(`[${responseTime}] ✅ Cache should now have: exit_confirmed=true, exit_slot=${slot}`);
      
      // Step 2: Kirim request exit ke database untuk update status slot
      return fetch('/api/parking/exit', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
        },
        body: JSON.stringify({
          slot_number: slot
        })
      });
    })
    .then(response => {
      if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
      const exitTime = new Date().toLocaleTimeString('id-ID');
      console.log(`[${exitTime}] 📡 EXIT-REQUEST sent successfully`);
      return response.json();
    })
    .then(data => {
      const endTime = new Date().toLocaleTimeString('id-ID');
      console.log(`[${endTime}] ✅ FULL EXIT SEQUENCE COMPLETE - Response:`, data);
      if (data.status === 'success') {
        alert('Kendaraan di Parking ' + String(slot).padStart(2, '0') + ' berhasil keluar');
        closeExitModal();
      } else {
        alert('Error: ' + (data.message || 'Unknown error'));
      }
    })
    .catch(error => {
      const errorTime = new Date().toLocaleTimeString('id-ID');
      console.error(`[${errorTime}] ❌ ERROR during exit confirmation:`, error);
      console.error(`[${errorTime}] ❌ Arduino may NOT receive confirmation - cache may not be set!`);
      alert('Error: ' + error.message + '\n\nSilakan refresh halaman jika masalah berlanjut');
    });
}

// Close modal when clicking outside
document.getElementById('exit-modal')?.addEventListener('click', function(e) {
  if (e.target === this) {
    closeExitModal();
  }
});
</script>

<!-- MODAL EXIT -->
<div id="exit-modal" class="modal">
  <div class="modal-content">
    <div class="modal-title">🚗 Pilih Parking yang Keluar</div>
    <div class="slots-grid" id="slots-grid">
      <!-- Slots akan di-populate oleh JavaScript -->
    </div>
    <div class="modal-buttons">
      <button class="btn btn-exit" onclick="confirmExit()">Konfirmasi Keluar</button>
      <button class="btn btn-cancel" onclick="closeExitModal()">Batal</button>
    </div>
  </div>
</div>

</body>

</html>