# 🚀 Quick Exit Flow Testing (5-10 minutes)

## Pre-Check (1 minute)

```bash
# 1. Open PowerShell in project folder
cd c:\xampp\htdocs\parking-iot

# 2. Start Laravel server
php artisan serve --host=192.168.100.17 --port=8000
# Should show: Laravel development server started at http://192.168.100.17:8000
```

```
# 3. Upload Code.ino to Arduino (2-3 minutes)
- Open Arduino IDE
- Load Code.ino
- Verify IP is 192.168.100.17:8000 (line 15-18)
- Select ESP32 board and correct COM port
- Click Upload
- Wait for "Leaving..." and board reset
```

## Test Phase (5 minutes)

### Step 1: Check Dashboard
1. Open browser: `http://192.168.100.17:8000`
2. Press F12 to open Developer Tools
3. Go to **Console** tab
4. Should see clean dashboard with 4 empty slots

### Step 2: Trigger Entry
1. Wave hand near **first sensor** (entry)
2. Keep hand there for 2 seconds
3. Expected:
   - Serial Monitor shows: `🚗 MASUK` and `Slot yang diisi: 1`
   - Dashboard shows: "SLOT 2/4" (next available)
   - One slot marked as TERISI (filled/colored)

### Step 3: Trigger Exit (THE KEY TEST)
1. Open **Serial Monitor** (115200 baud)
2. Open **Browser DevTools** Console tab (F12)
3. Position hand near **second sensor** (exit)
4. Wave to trigger sensor

### CRITICAL OBSERVATION POINTS:

#### Point A: Did popup appear? (0-1 second)
- **YES:** Go to Point B
- **NO:** Check browser console for `EXIT DETECTED` message
  - If not there → Polling not working
  - If there but no modal → openExitModal() not called

#### Point B: Can you select and confirm? (1-3 seconds)
1. Click the filled slot in popup
2. Click "KONFIRMASI KELUAR" button
3. Check browser console for timestamped messages

#### Point C: Did servo open? (2-5 seconds)
- Serial Monitor should show:
  ```
  ✅ USER CONFIRMED
  🚪 OPENING GATE...
  ✅ GATE CLOSED
  ```
- If not → Arduino didn't receive confirmation

### Step 4: Check Final State
1. Dashboard should show all 4 slots empty
2. Serial Monitor shows: `✅ Total Keluar incremented: 1`
3. Activity log shows entry and exit times

---

## Success Criteria ✅

- [ ] Popup appeared within 1 second of exit sensor trigger
- [ ] Can select and click confirm button
- [ ] Arduino logs show "✅ USER CONFIRMED"
- [ ] Servo physically moves open then closed
- [ ] No "⏱️ EXIT TIMEOUT" message in Serial Monitor
- [ ] Dashboard updates after exit
- [ ] All done within 5 seconds from sensor trigger to servo close

---

## Quick Troubleshooting

### If popup doesn't appear:
```javascript
// In browser console, manually test:
fetch('/api/parking/exit-detected?total_slot=4')
  .then(r => r.json())
  .then(d => console.log(d))
  // Should show: exit_detected: true
```

### If confirm doesn't work:
```javascript
// Check CSRF token
document.querySelector('meta[name="csrf-token"]').content
// Should be a long string, not empty
```

### If Arduino times out:
```
Serial Monitor should show during wait:
⏳ Still waiting (3s, poll #30)
⏳ Still waiting (6s, poll #60)
...
⏱️ EXIT TIMEOUT
```
This means popup isn't appearing or browser is frozen.

---

## Expected Console Output

### Browser Console:
```
🚨 EXIT DETECTED at 10:30:45 - modalOpened: false
✅ Opening modal NOW
[10:30:45] 🔄 USER CLICKED CONFIRM - Slot: 1
[10:30:45] ✅ CONFIRM-EXIT SENT - Server response: {...}
[10:30:45] ✅ Cache should now have: exit_confirmed=true, exit_slot=1
[10:30:46] ✅ FULL EXIT SEQUENCE COMPLETE
```

### Serial Monitor:
```
🚗 KELUAR - Tunggu konfirmasi user
📱 Dashboard modal should open - waiting for user confirmation...
✅ USER CONFIRMED (after 1234ms, poll #12) - Slot: 1
🚪 OPENING GATE...
✅ GATE CLOSED - Vehicle can now exit
✅ Total Keluar incremented: 1
📍 Next slot to fill adjusted to: 2
```

---

## If Everything Works ✅

**Congratulations!** Your system is functioning correctly:
1. Entry detection ✅
2. Exit detection ✅
3. Popup modal ✅
4. User confirmation ✅
5. Servo activation ✅
6. Database update ✅

---

## If Something Fails ❌

Copy-paste these to a text file and share:
1. **Full Serial Monitor output** from "🚗 KELUAR" to end
2. **Full Browser Console output** (screenshot or copy from F12)
3. **Time taken** from sensor trigger to any timeout

Then follow [DEBUGGING_GUIDE.md](./DEBUGGING_GUIDE.md) for advanced troubleshooting.

---

**Ready?** Let's test! 🚗
