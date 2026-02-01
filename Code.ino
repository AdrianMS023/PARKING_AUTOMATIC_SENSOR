// ================== LIBRARY ==================
#include <WiFi.h>
#include <HTTPClient.h>
#include <ESP32Servo.h>
#include <LiquidCrystal_I2C.h>

// ================== LCD ==================
LiquidCrystal_I2C lcd(0x27, 16, 2);

// ================== WIFI ==================
const char* ssid     = "san";
const char* password = "Sinarasih1a";

// IP PC LARAVEL (Update this if server IP changes)
const char* apiUrl = "http://192.168.100.17:8000/api/parking/set";
const char* exitUrl = "http://192.168.100.17:8000/api/parking/exit";
const char* totalsUrl = "http://192.168.100.17:8000/api/parking/totals";
const char* resetUrl = "http://192.168.100.17:8000/api/parking/reset";
  
// ================== ULTRASONIK ==================
#define trigPinMasuk  25
#define echoPinMasuk  26
#define trigPinKeluar 32
#define echoPinKeluar 33

// ================== SERVO ==================
#define servoPin 14
Servo gateServo;

// ================== PARKING ==================
#define MAX_SLOT 4
int slotTerisi = 0;
int nextSlotToFill = 1; // Track slot berikutnya yang akan diisi
int lastKnownOccupied = 0; // Track occupied slots dari database
unsigned long lastStatusCheck = 0; // Track waktu last status check
int totalMasuk = 0; // Total kendaraan masuk
int totalKeluar = 0; // Total kendaraan keluar

// Anti double trigger
bool masukAktif  = false;
bool keluarAktif = false;

// ================== FUNCTION ==================
int bacaUltrasonik(int trigPin, int echoPin) {
  digitalWrite(trigPin, LOW);
  delayMicroseconds(2);
  digitalWrite(trigPin, HIGH);
  delayMicroseconds(10);
  digitalWrite(trigPin, LOW);

  long durasi = pulseIn(echoPin, HIGH, 25000);
  if (durasi == 0) return -1;
  return durasi * 0.034 / 2;
}

// ===== LCD HELPER (CENTER TEXT) =====
void lcdCenter(int row, String text) {
  if (text.length() > 16) text = text.substring(0, 16);
  int col = (16 - text.length()) / 2;
  lcd.setCursor(0, row);
  lcd.print("                "); // clear row
  lcd.setCursor(col, row);
  lcd.print(text);
}

// ================== KIRIM KE LARAVEL (WITH INFINITE RETRY) ==================
bool kirimKeLaravel() {
  int attempt = 0;
  int delayMs = 1000; // Start dengan 1 second delay
  
  // INFINITE RETRY sampai HTTP CODE: 200
  while (true) {
    attempt++;
    
    if (WiFi.status() != WL_CONNECTED) {
      Serial.println("❌ WiFi NOT CONNECTED - Reconnecting...");
      delay(2000);
      continue;
    }

    HTTPClient http;
    WiFiClient client;
    String url = String(apiUrl) +
                 "?slot_terisi=" + String(slotTerisi) +
                 "&total_slot=" + String(MAX_SLOT);

    Serial.print("➡️ SEND: ");
    Serial.print(url);
    Serial.print(" (Attempt ");
    Serial.print(attempt);
    Serial.println(")");

    if (!http.begin(client, url)) {
      Serial.println("❌ Failed to start HTTP connection");
      http.end();
      client.stop();
      delay(delayMs);
      continue;
    }
    
    http.addHeader("Connection", "close");
    http.setTimeout(5000); // Longer timeout
    
    int httpCode = http.GET();
    Serial.print("HTTP CODE: ");
    Serial.println(httpCode);

    String response = (httpCode == 200) ? http.getString() : "";
    
    http.end();
    client.stop();

    if (httpCode == 200) {
      Serial.println("✅ Success");
      return true;
    }

    // Jika gagal, retry dengan delay exponential backoff
    if (httpCode == -11) {
      // Connection error - long delay
      Serial.print("⚠️ Connection Error -11 - Retrying in ");
      Serial.print(delayMs);
      Serial.println("ms...");
    } else {
      Serial.print("🔄 Retrying in ");
      Serial.print(delayMs);
      Serial.println("ms...");
    }
    
    delay(delayMs);
    
    // Increase delay, max 5000ms
    if (delayMs < 5000) {
      delayMs = min(delayMs * 2, 5000);
    }
  }
  
  return false;
}

// ================== KIRIM EXIT KE LARAVEL (WITH RETRY) ==================
bool kirimExitKeLaravel(int slotNumber) {
  int maxRetries = 3;
  int delayMs = 500;
  
  for (int attempt = 1; attempt <= maxRetries; attempt++) {
    if (WiFi.status() != WL_CONNECTED) {
      Serial.println("❌ WiFi NOT CONNECTED");
      return false;
    }

    HTTPClient http;
    WiFiClient client;

    String url = String(exitUrl) + "?slot_number=" + String(slotNumber);

    Serial.println("🚗 EXIT SEND: " + url + " (Attempt " + String(attempt) + "/" + String(maxRetries) + ")");

    http.begin(client, url);
    http.setTimeout(5000);

    int httpCode = http.GET();
    Serial.print("HTTP CODE: ");
    Serial.println(httpCode);

    http.end();

    if (httpCode == 200) {
      Serial.println("✅ Exit Success");
      return true;
    }

    // Retry dengan delay exponential backoff
    if (attempt < maxRetries) {
      Serial.println("🔄 Retrying in " + String(delayMs) + "ms...");
      delay(delayMs);
      delayMs *= 2; // Double the delay each time
    }
  }

  Serial.println("❌ Exit Failed after " + String(maxRetries) + " attempts");
  return false;
}

// ================== RESET KE LARAVEL ==================
bool resetParking() {
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("❌ WiFi NOT CONNECTED");
    return false;
  }

  HTTPClient http;
  WiFiClient client;

  Serial.println("🔄 RESET: " + String(resetUrl));

  http.begin(client, resetUrl);
  http.setTimeout(10000);

  int httpCode = http.GET();
  Serial.print("HTTP CODE: ");
  Serial.println(httpCode);

  http.end();
  return httpCode == 200;
}

// ================== KIRIM TOTAL MASUK/KELUAR KE LARAVEL ==================
void kirimTotals() {
  if (WiFi.status() != WL_CONNECTED) {
    return;
  }

  HTTPClient http;
  WiFiClient client;
  String url = String(totalsUrl) + 
               "?total_masuk=" + String(totalMasuk) +
               "&total_keluar=" + String(totalKeluar);

  Serial.print("📊 SEND TOTALS: ");
  Serial.println(url);

  if (!http.begin(client, url)) {
    Serial.println("❌ Failed to start HTTP connection");
    return;
  }
  
  http.addHeader("Connection", "close");
  http.setTimeout(3000);

  int httpCode = http.GET();
  Serial.print("HTTP CODE: ");
  Serial.println(httpCode);

  http.end();
  client.stop();
  
  if (httpCode != 200) {
    Serial.println("⚠️ Totals update may have failed, will retry next time");
  }
}

// ================== CHECK STATUS DAN AUTO-ADJUST COUNTER ==================
void checkStatusAndAdjustCounter() {
  if (WiFi.status() != WL_CONNECTED) {
    return;
  }

  HTTPClient http;
  WiFiClient client;
  String statusUrl = "http://192.168.100.17:8000/api/parking/status";
  
  if (!http.begin(client, statusUrl)) {
    Serial.println("❌ Failed to check status");
    return;
  }
  
  http.addHeader("Connection", "close");
  http.setTimeout(3000);

  int httpCode = http.GET();
  
  if (httpCode == 200) {
    String payload = http.getString();
    
    // Parse JSON untuk ambil nilai "used"
    // Format: {"total":4,"used":X,"available":Y,"slots":[...]}
    // Cari pattern "used":X dan extract X
    int usedIdx = payload.indexOf("\"used\":");
    
    if (usedIdx > 0) {
      // Extract angka setelah "used":
      int numStart = usedIdx + 7; // panjang "used": adalah 7
      
      // Cari angka (0-9) dan stop saat menemukan non-digit
      int numValue = 0;
      int pos = numStart;
      
      while (pos < payload.length() && pos < numStart + 2) { // max 2 digit
        char c = payload[pos];
        if (c >= '0' && c <= '9') {
          numValue = numValue * 10 + (c - '0');
          pos++;
        } else {
          break;
        }
      }
      
      // Jika occupied berkurang, update nextSlotToFill
      if (numValue < lastKnownOccupied && numValue >= 0) {
        int diff = lastKnownOccupied - numValue;
        Serial.print("📊 Occupied berkurang ");
        Serial.print(diff);
        Serial.print(" slot (dari ");
        Serial.print(lastKnownOccupied);
        Serial.print(" → ");
        Serial.print(numValue);
        Serial.println(")");
        
        // Set nextSlotToFill = occupied + 1 (bukan decrement!)
        // Occupied 0 → nextSlotToFill 1 (0/4)
        // Occupied 1 → nextSlotToFill 2 (1/4)
        // Occupied 2 → nextSlotToFill 3 (2/4)
        nextSlotToFill = numValue + 1;
        
        Serial.print("✅ Counter updated - nextSlotToFill: ");
        Serial.println(nextSlotToFill);
      }
      
      // Update lastKnownOccupied
      if (numValue >= 0) {
        lastKnownOccupied = numValue;
      }
    }
  }

  http.end();
  client.stop();
}

// ================== SETUP ==================
void setup() {
  Serial.begin(115200);

  pinMode(trigPinMasuk, OUTPUT);
  pinMode(echoPinMasuk, INPUT);
  pinMode(trigPinKeluar, OUTPUT);
  pinMode(echoPinKeluar, INPUT);

  gateServo.setPeriodHertz(50);
  gateServo.attach(servoPin, 500, 2400);
  gateServo.write(0);

  lcd.init();
  lcd.backlight();

  lcdCenter(0, "SMART PARKING");
  lcdCenter(1, "CONNECTING");

  WiFi.mode(WIFI_STA);
  WiFi.setSleep(false);
  WiFi.begin(ssid, password);

  while (WiFi.status() != WL_CONNECTED) {
    delay(300);
    Serial.print(".");
  }

  Serial.println("\n✅ WIFI CONNECTED");

  lcdCenter(0, "WIFI CONNECTED");
  lcdCenter(1, "SYSTEM READY");

  delay(1500);

  // Reset semua parking slots saat startup
  Serial.println("🔄 Resetting parking slots...");
  resetParking();
  delay(500);

  kirimKeLaravel();
}

// ================== LOOP ==================
void loop() {
  int dMasuk  = bacaUltrasonik(trigPinMasuk, echoPinMasuk);
  int dKeluar = bacaUltrasonik(trigPinKeluar, echoPinKeluar);

  // ===== MASUK =====
  if (dMasuk > 0 && dMasuk < 15 && !masukAktif) {
    masukAktif = true;

    if (nextSlotToFill <= MAX_SLOT) {
      Serial.println("🚗 MASUK");
      Serial.print("Slot yang diisi: ");
      Serial.println(nextSlotToFill);
      
      // Kirim slot number yang sedang diisi
      slotTerisi = nextSlotToFill;
      kirimKeLaravel();
      
      // Increment total masuk
      totalMasuk++;
      Serial.print("Total Masuk: ");
      Serial.println(totalMasuk);
      kirimTotals(); // Send updated totals
      
      // Increment untuk next entry
      if (nextSlotToFill < MAX_SLOT) {
        nextSlotToFill++;
      }
    }
  }
  if (dMasuk >= 15 || dMasuk == -1) masukAktif = false;

  // ===== KELUAR =====
  if (dKeluar > 0 && dKeluar < 15 && !keluarAktif) {
    keluarAktif = true;

    if (nextSlotToFill > 1) {
      Serial.println("🚗 KELUAR - Tunggu konfirmasi user");
      
      // Kirim signal keluar (0) ke dashboard untuk trigger modal
      slotTerisi = 0;
      kirimKeLaravel();

      // Tunggu user konfirmasi di dashboard - polling setiap 100ms
      unsigned long waitStart = millis();
      unsigned long waitTimeout = 35000; // Tunggu max 35 detik
      bool exitConfirmed = false;
      int confirmedSlot = 0;
      int pollCount = 0;
      int consecutiveErrors = 0;
      unsigned long lastLogTime = 0;

      Serial.println("📱 Dashboard modal should open - waiting for user confirmation...");
      Serial.println("⏱️ [Starting exit confirmation polling - will wait up to 35 seconds]");
      Serial.println("⏱️ [Polling every 100ms with exponential backoff on errors]");

      while (!exitConfirmed && (millis() - waitStart) < waitTimeout) {
        pollCount++;
        unsigned long elapsedTime = millis() - waitStart;
        
        // Log progress every 5 seconds during polling
        if (elapsedTime - lastLogTime >= 5000) {
          Serial.print("📡 Polling (");
          Serial.print(elapsedTime / 1000);
          Serial.print("s elapsed, poll #");
          Serial.print(pollCount);
          Serial.print(", errors: ");
          Serial.print(consecutiveErrors);
          Serial.println(") - checking if user confirmed...");
          lastLogTime = elapsedTime;
        }
        
        // Check apakah user sudah konfirmasi di dashboard
        if (WiFi.status() == WL_CONNECTED) {
          HTTPClient http;
          WiFiClient client;
          
          String url = "http://192.168.100.17:8000/api/parking/check-exit-confirmed";

          // Explicit WiFiClient untuk http
          if (!http.begin(client, url)) {
            Serial.println("❌ Failed to start HTTP connection");
            delay(200);
            continue;
          }
          
          // Set HTTP headers
          http.addHeader("Connection", "close");
          http.addHeader("User-Agent", "ESP32-Parking");
          http.setTimeout(3000); // Increased timeout untuk handle slower response
          int httpCode = http.GET();

          if (httpCode == 200) {
            String response = http.getString();
            unsigned long elapsedTime = millis() - waitStart;
            
            consecutiveErrors = 0; // Reset error counter on success
            
            // Simple check - JSON mungkin berisi "exit_confirmed":true
            if (response.indexOf("true") != -1 && response.indexOf("exit_confirmed") != -1) {
              exitConfirmed = true;
              
              // Simple parsing untuk slot_number - cari digit
              int slotPos = response.indexOf("slot_number");
              if (slotPos != -1) {
                for (int i = slotPos; i < response.length() && i < slotPos + 20; i++) {
                  char c = response[i];
                  if (c >= '0' && c <= '9') {
                    confirmedSlot = c - '0';
                    break;
                  }
                }
              }
              
              Serial.print("✅ USER CONFIRMED (after ");
              Serial.print(elapsedTime);
              Serial.print("ms, poll #");
              Serial.print(pollCount);
              Serial.print(") - Slot: ");
              Serial.println(confirmedSlot);
            } else {
              // Still waiting - log less frequently to avoid spam
              if (pollCount % 20 == 0) { // Log setiap 20 polling = 2 detik
                unsigned long elapsedTime = millis() - waitStart;
                Serial.print("⏳ Still waiting (");
                Serial.print(elapsedTime / 1000);
                Serial.print("s, poll #");
                Serial.print(pollCount);
                Serial.print(", consecutive errors: ");
                Serial.print(consecutiveErrors);
                Serial.println(")");
              }
            }
          } else if (httpCode == -11) {
            // Connection lost - exponential backoff
            consecutiveErrors++;
            unsigned long backoffDelay = min(1000UL * consecutiveErrors, 5000UL);
            Serial.print("⚠️ HTTP Error -11 - Backoff: ");
            Serial.print(backoffDelay);
            Serial.println("ms");
            delay(backoffDelay);
          } else if (httpCode == -1) {
            // Connection timeout
            consecutiveErrors++;
            Serial.println("⚠️ HTTP Timeout - retrying...");
            delay(500);
          } else if (httpCode != 0) {
            Serial.print("❌ HTTP Error: ");
            Serial.println(httpCode);
            delay(200);
          } else {
            Serial.println("❌ HTTP Error: No response from server");
            delay(200);
          }
          
          // Proper cleanup
          http.end();
          client.stop();
        } else {
          Serial.println("❌ WiFi NOT CONNECTED - waiting...");
          delay(500);
        }

        if (!exitConfirmed) {
          unsigned long pollDelay = 100;
          if (consecutiveErrors > 3) {
            pollDelay = 500; // Slow down if many errors
          }
          delay(pollDelay);
        }
      }

      if (exitConfirmed) {
        // Buka gate dengan smooth ke arah atas (180 ke 0)
        Serial.println("🚪 OPENING GATE SMOOTHLY (UPWARD)...");
        
        // Smooth open: dari 180 ke 0 secara bertahap (1 derajat setiap 20ms)
        for (int angle = 180; angle >= 0; angle--) {
          gateServo.write(angle);
          delay(20); // 20ms per derajat = 3.6 detik untuk full open
        }
        Serial.println("✅ GATE FULLY OPEN (UPWARD)");
        
        // Tetap terbuka selama 4 detik
        delay(4000);
        Serial.println("⏱️ Gate will now close slowly (DOWNWARD)...");
        
        // Smooth close: dari 0 ke 180 secara bertahap (1 derajat setiap 20ms)
        for (int angle = 0; angle <= 180; angle++) {
          gateServo.write(angle);
          delay(20); // 20ms per derajat = 3.6 detik untuk full close
        }
        
        Serial.println("✅ GATE CLOSED (DOWNWARD) - Vehicle can now exit");
        
        // Increment total keluar
        totalKeluar++;
        Serial.print("✅ Total Keluar incremented: ");
        Serial.println(totalKeluar);
        kirimTotals();
        
        // Decrement next slot counter
        if (nextSlotToFill > 1) {
          nextSlotToFill--;
        }
        Serial.print("📍 Next slot to fill adjusted to: ");
        Serial.println(nextSlotToFill);
      } else {
        Serial.println("⏱️ EXIT TIMEOUT - user did not confirm within 35 seconds");
        Serial.println("📊 The popup may be stuck or dashboard not responding");
      }
    }
  }
  if (dKeluar >= 15 || dKeluar == -1) keluarAktif = false;

  // ===== AUTO-CHECK STATUS (setiap 5 detik, bukan 2 detik) =====
  // Arduino akan auto-adjust counter jika occupied berkurang
  // Reduced frequency untuk mengurangi beban memory
  if (millis() - lastStatusCheck > 5000) {
    checkStatusAndAdjustCounter();
    lastStatusCheck = millis();
  }

  // ===== LCD DISPLAY (CENTER & CAPS) =====
  lcdCenter(0, "SLOT " + String(nextSlotToFill - 1) + "/" + String(MAX_SLOT));
  lcdCenter(1, "SISA " + String(MAX_SLOT - (nextSlotToFill - 1)));

  delay(300);
}
