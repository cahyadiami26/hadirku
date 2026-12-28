/*
 * ============================================================
 *  HadirQu — Firmware Terminal Presensi RFID (ESP32)
 * ============================================================
 *  Fitur:
 *   - Koneksi WiFi; bila SSID kosong/gagal → Mode Access Point
 *     dengan SSID "presensiterminal_<HWID>" + halaman konfigurasi
 *     di http://192.168.4.1 (simpan ke NVS, lalu restart).
 *   - Jam dari NTP (WIB, UTC+7).
 *   - Baca kartu RFID (MFRC522), kirim {hwid, rfid} ke server
 *     HadirQu (POST /api/terminal.php), tampilkan hasil di LCD 20x4.
 *   - Buzzer & LED indikator hasil.
 *
 *  PINOUT (sesuai spesifikasi proyek — JANGAN diubah):
 *   RC522  SS  → GPIO 5   (SS_PIN)
 *   RC522  RST → GPIO 2   (RST_PIN)
 *   BUZZER     → GPIO 12  (PIN_BUZZER)
 *   LED        → GPIO 13  (ledPin)      indikator hasil
 *   BUSY LED   → GPIO 14  (busyledPin)  indikator proses
 *   LCD I2C    → 0x27, 20x4 (SDA 21, SCL 22 default)
 *
 *  Library yang harus dipasang via Library Manager:
 *   - MFRC522            (GithubCommunity)
 *   - LiquidCrystal I2C  (Frank de Brabander / marco c)
 *   - ArduinoJson        (Benoit Blanchon)
 *  Board: ESP32 (Arduino core for ESP32)
 * ============================================================
 */

#include <WiFi.h>
#include <WebServer.h>
#include <Preferences.h>
#include <HTTPClient.h>
#include <WiFiClient.h>
#include <time.h>
#include <MFRC522.h>
#include <SPI.h>
#include <LiquidCrystal_I2C.h>
#include <ArduinoJson.h>

// ---------------- PINOUT WAJIB ----------------
#define SS_PIN       5    // RC522 SDA/SS
#define RST_PIN      2    // RC522 RST
#define PIN_BUZZER   12   // Buzzer aktif
#define ledPin       13   // LED hasil (ON = sukses)
#define busyledPin   14   // LED proses (ON = sedang memproses)

// ---------------- KONFIGURASI DEFAULT ----------------
// Bila WIFI_SSID kosong, terminal otomatis masuk Mode AP.
const char* DEFAULT_WIFI_SSID = "";           // contoh: "MyWiFi"
const char* DEFAULT_WIFI_PASS = "";
// URL server HadirQu produksi (ubah via portal AP bila berbeda):
String      defaultServerUrl  = "https://hardirqu.paduapps.web.id";

// HWID: 4 digit hex. Bila kosong → dibuat otomatis dari MAC chip.
String      defaultHwid = "";

// ---------------- KONSTANTA ----------------
#define AP_PASSWORD     "presensi123"   // min. 8 karakter (kosongkan = open)
#define WIFI_TIMEOUT_S  20
#define NTP_SERVER      "pool.ntp.org"
#define GMT_OFFSET_WIB  7 * 3600
#define BUZZER_CHANNEL  0

// ---------------- OBJEK ----------------
MFRC522 mfrc522(SS_PIN, RST_PIN);
LiquidCrystal_I2C lcd(0x27, 20, 4);   // alamat 0x27, LCD 20x4
Preferences prefs;
WebServer apServer(80);

// ---------------- STATE ----------------
String wifiSsid, wifiPass, serverUrl, hwid, terminalName;
bool   apMode = false;
unsigned long lastLcdClock = 0;
unsigned long lcdMessageUntil = 0;    // tampilkan pesan sementara
String lcdMsgLines[4];

// ============================================================
//  BUZZER & LED
// ============================================================
void beep(int count, int onMs = 120, int offMs = 100) {
  for (int i = 0; i < count; i++) {
    ledcWriteTone(BUZZER_CHANNEL, 2600);
    delay(onMs);
    ledcWriteTone(BUZZER_CHANNEL, 0);
    if (i < count - 1) delay(offMs);
  }
}

void longBeep(int ms = 900) {
  ledcWriteTone(BUZZER_CHANNEL, 800);
  delay(ms);
  ledcWriteTone(BUZZER_CHANNEL, 0);
}

void ledResult(bool ok) {
  digitalWrite(ledPin, ok ? HIGH : LOW);
  if (!ok) { delay(150); digitalWrite(ledPin, LOW); }
}

// ============================================================
//  LCD HELPER
// ============================================================
void lcdClearMsg() { lcdMessageUntil = 0; }

void lcdShowMessage(const String& l0, const String& l1 = "", const String& l2 = "", const String& l3 = "", unsigned long ms = 2500) {
  lcdMsgLines[0] = l0; lcdMsgLines[1] = l1; lcdMsgLines[2] = l2; lcdMsgLines[3] = l3;
  lcdMessageUntil = millis() + ms;
  for (int i = 0; i < 4; i++) {
    String s = lcdMsgLines[i];
    while (s.length() < 20) s += ' ';
    lcd.setCursor(0, i);
    lcd.print(s.substring(0, 20));
  }
}

void lcdDrawIdle() {
  time_t now = time(nullptr);
  struct tm* t = localtime(&now);
  char dBuf[21], tBuf[21];
  const char* hari[] = {"Minggu","Senin","Selasa","Rabu","Kamis","Jumat","Sabtu"};
  const char* bulan[] = {"","Jan","Feb","Mar","Apr","Mei","Jun","Jul","Agu","Sep","Okt","Nov","Des"};
  snprintf(dBuf, sizeof(dBuf), "%s %.2d %s %d", hari[t->tm_wday], t->tm_mday, bulan[t->tm_mon + 1], 1900 + t->tm_year);
  snprintf(tBuf, sizeof(tBuf), "        %.2d:%.2d:%.2d", t->tm_hour, t->tm_min, t->tm_sec);

  String l0 = terminalName.length() ? terminalName : ("Terminal " + hwid);
  l0 = l0.substring(0, 20);
  String l3 = apMode ? "AP:" + String(WiFi.softAPSSID().c_str()) : ("IP:" + WiFi.localIP().toString());
  l3 = l3.substring(0, 20);

  lcd.setCursor(0, 0); lcd.print(l0);
  lcd.setCursor(0, 1); lcd.print(dBuf);
  lcd.setCursor(0, 2); lcd.print(tBuf);
  lcd.setCursor(0, 3); lcd.print(l3);
}

// ============================================================
//  KONFIGURASI (NVS)
// ============================================================
void loadConfig() {
  prefs.begin("hadirqu", false);
  wifiSsid  = prefs.getString("ssid", DEFAULT_WIFI_SSID);
  wifiPass  = prefs.getString("wpass", DEFAULT_WIFI_PASS);
  serverUrl = prefs.getString("server", defaultServerUrl);
  hwid      = prefs.getString("hwid", defaultHwid);
  terminalName = prefs.getString("tname", "");
  if (hwid.length() == 0) {
    // HWID otomatis: 2 byte terakhir MAC → 4 digit hex
    uint8_t mac[6];
    WiFi.macAddress(mac);
    char buf[5];
    snprintf(buf, sizeof(buf), "%02X%02X", mac[4], mac[5]);
    hwid = String(buf);
  }
  prefs.end();
}

void saveConfig(const String& ssid, const String& pass, const String& server, const String& hw, const String& tname) {
  prefs.begin("hadirqu", false);
  prefs.putString("ssid", ssid);
  prefs.putString("wpass", pass);
  prefs.putString("server", server);
  prefs.putString("hwid", hw);
  prefs.putString("tname", tname);
  prefs.end();
}

// ============================================================
//  MODE AP + HALAMAN KONFIGURASI
// ============================================================
void startApPortal() {
  apMode = true;
  String apSsid = "presensiterminal_" + hwid;
  WiFi.mode(WIFI_AP);
  bool ok = AP_PASSWORD[0] ? WiFi.softAP(apSsid.c_str(), AP_PASSWORD) : WiFi.softAP(apSsid.c_str());
  IPAddress ip = WiFi.softAPIP();

  Serial.printf("[AP] SSID=%s pass=%s IP=%s (started=%d)\n", apSsid.c_str(), AP_PASSWORD, ip.toString().c_str(), ok);

  apServer.on("/", HTTP_GET, []() {
    String html = "<!DOCTYPE html><html><head><meta charset='utf-8'>"
                  "<meta name='viewport' content='width=device-width,initial-scale=1'>"
                  "<title>Konfigurasi Terminal HadirQu</title>"
                  "<style>body{font-family:sans-serif;max-width:420px;margin:24px auto;padding:0 12px}"
                  "input{width:100%;padding:10px;margin:6px 0 14px;box-sizing:border-box}"
                  "button{width:100%;padding:12px;background:#4f46e5;color:#fff;border:0;border-radius:8px}</style></head><body>"
                  "<h2>HadirQu Terminal</h2><p>HWID: <b>" + hwid + "</b></p>"
                  "<form method='POST' action='/save'>"
                  "<label>WiFi SSID</label><input name='ssid' value='" + wifiSsid + "'>"
                  "<label>WiFi Password</label><input name='pass' type='password' value='" + wifiPass + "'>"
                  "<label>URL Server</label><input name='server' value='" + serverUrl + "' placeholder='http://ipserver/hadirku'>"
                  "<label>HWID (4 hex)</label><input name='hwid' maxlength='4' value='" + hwid + "'>"
                  "<label>Nama Terminal</label><input name='tname' value='" + terminalName + "' placeholder='Gerbang Utama'>"
                  "<button type='submit'>Simpan &amp; Restart</button></form></body></html>";
    apServer.send(200, "text/html", html);
  });
  apServer.on("/save", HTTP_POST, []() {
    String s = apServer.arg("ssid"), p = apServer.arg("pass");
    String sv = apServer.arg("server"), hw = apServer.arg("hwid"), tn = apServer.arg("tname");
    hw.toUpperCase();
    if (sv.length() && sv[sv.length() - 1] == '/') sv.remove(sv.length() - 1);
    saveConfig(s, p, sv, hw.length() == 4 ? hw : hwid, tn);
    apServer.send(200, "text/html",
      "<meta charset='utf-8'><body style='font-family:sans-serif'>Tersimpan. Terminal restart…"
      "<script>setTimeout(function(){},1000)</script></body>");
    delay(1500);
    ESP.restart();
  });
  apServer.begin();

  lcdShowMessage("  Mode Konfigurasi", "SSID:", apSsid, "192.168.4.1", 8000);
}

// ============================================================
//  KONEKSI WIFI + NTP
// ============================================================
bool connectWifi() {
  if (wifiSsid.length() == 0) return false;
  WiFi.mode(WIFI_STA);
  WiFi.begin(wifiSsid.c_str(), wifiPass.c_str());
  Serial.printf("[WiFi] Menghubungkan ke %s", wifiSsid.c_str());
  unsigned long start = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - start < WIFI_TIMEOUT_S * 1000UL) {
    digitalWrite(busyledPin, !digitalRead(busyledPin));
    delay(250);
    Serial.print(".");
  }
  digitalWrite(busyledPin, LOW);
  Serial.println();
  if (WiFi.status() == WL_CONNECTED) {
    Serial.printf("[WiFi] Terhubung, IP: %s\n", WiFi.localIP().toString().c_str());
    configTime(GMT_OFFSET_WIB, 0, NTP_SERVER);
    return true;
  }
  WiFi.disconnect();
  return false;
}

// ============================================================
//  KIRIM TAP KE SERVER
// ============================================================
void sendTap(const String& rfid) {
  digitalWrite(busyledPin, HIGH);
  HTTPClient http;
  String url = serverUrl + "/api/terminal.php";
  http.begin(url);
  http.addHeader("Content-Type", "application/json");
  http.setTimeout(8000);

  StaticJsonDocument<128> doc;
  doc["hwid"] = hwid;
  doc["rfid"] = rfid;
  String body;
  serializeJson(doc, body);

  Serial.printf("[Tap] %s -> %s\n", rfid.c_str(), url.c_str());
  // HTTPS (produksi https://hardirqu.paduapps.web.id): ESP32 core membutuhkan
  // setInsecure() bila tanpa sertifikat CA. Untuk keamanan penuh, pasang sertifikat.
  if (url.startsWith("https://")) http.setInsecure();
  int code = http.POST(body);
  String resp = http.getString();
  http.end();
  digitalWrite(busyledPin, LOW);

  Serial.printf("[Tap] HTTP %d: %s\n", code, resp.c_str());

  if (code != 200) {
    lcdShowMessage("  Koneksi Server", "GAGAL (" + String(code) + ")", "Cek server/WiFi", "", 3000);
    longBeep();
    ledResult(false);
    return;
  }

  StaticJsonDocument<512> r;
  DeserializationError err = deserializeJson(r, resp);
  if (err) {
    lcdShowMessage("  Response Server", "Tidak valid", "", "", 2500);
    longBeep();
    ledResult(false);
    return;
  }

  const char* result = r["result"] | "?";
  String member = r["member"] | "";
  String direction = r["direction"] | "";
  String status = r["status"] | "";

  if (strcmp(result, "ok") == 0) {
    bool late = (status == "terlambat");
    String l2 = (direction == "in") ? "Masuk  " : "Pulang ";
    l2 += (late ? "TERLAMBAT" : "Tepat Waktu");
    lcdShowMessage("Halo,", member, l2, "", 4000);
    beep(late ? 2 : 1);
    ledResult(true);
  } else if (strcmp(result, "complete") == 0) {
    lcdShowMessage("Presensi lengkap", "hari ini. Terima kasih!", member, "", 3000);
    beep(2, 200, 150);
    ledResult(true);
  } else if (strcmp(result, "unknown_card") == 0) {
    lcdShowMessage("Kartu tidak", "terdaftar!", "Hubungi admin.", "", 3000);
    beep(3, 90, 90);
    ledResult(false);
  } else if (strcmp(result, "terminal_not_found") == 0 || strcmp(result, "terminal_inactive") == 0) {
    lcdShowMessage("Terminal belum", "terdaftar/aktif.", "HWID: " + hwid, "", 3500);
    longBeep();
    ledResult(false);
  } else {
    lcdShowMessage("Error:", result, "", "", 2500);
    longBeep();
    ledResult(false);
  }
}

// ============================================================
//  SETUP & LOOP
// ============================================================
void setup() {
  Serial.begin(115200);
  pinMode(PIN_BUZZER, OUTPUT);
  pinMode(ledPin, OUTPUT);
  pinMode(busyledPin, OUTPUT);
  digitalWrite(ledPin, LOW);
  digitalWrite(busyledPin, LOW);
  ledcAttachChannel(PIN_BUZZER, 2000, 8, BUZZER_CHANNEL); // ESP32 core 3.x
  // Untuk core 2.x: ledcSetup(BUZZER_CHANNEL, 2000, 8); ledcAttachPin(PIN_BUZZER, BUZZER_CHANNEL);

  lcd.init();
  lcd.backlight();
  lcd.setCursor(0, 0); lcd.print("  HadirQu Terminal");
  lcd.setCursor(0, 1); lcd.print("  Memuat konfigurasi...");

  loadConfig();
  lcdShowMessage("HWID: " + hwid, "Server:", serverUrl.substring(0, 20), "", 2500);

  SPI.begin();          // SCK 18, MISO 19, MOSI 23 (default VSPI)
  mfrc522.PCD_Init();
  mfrc522.PCD_DumpVersionToSerial();

  if (!connectWifi()) {
    Serial.println("[WiFi] Gagal / SSID kosong -> Mode AP");
    startApPortal();
  } else {
    // tunggu NTP sinkron maks 5 detik
    unsigned long start = millis();
    while (time(nullptr) < 100000 && millis() - start < 5000) { delay(200); }
    lcdShowMessage("WiFi terhubung", WiFi.localIP().toString(), "Siap melayani tap", "", 2500);
  }
}

void loop() {
  if (apMode) apServer.handleClient();

  // Layar kembali ke idle setelah pesan selesai
  if (lcdMessageUntil && millis() > lcdMessageUntil) {
    lcdMessageUntil = 0;
    lcd.clear();
  }

  // Jam idle refresh tiap detik
  if (!lcdMessageUntil && millis() - lastLcdClock > 1000) {
    lastLcdClock = millis();
    lcdDrawIdle();
  }

  // Baca kartu RFID
  if (mfrc522.PICC_IsNewCardPresent() && mfrc522.PICC_ReadCardSerial()) {
    String rfid = "";
    for (byte i = 0; i < mfrc522.uid.size; i++) {
      if (mfrc522.uid.uidByte[i] < 0x10) rfid += "0";
      rfid += String(mfrc522.uid.uidByte[i], HEX);
    }
    rfid.toUpperCase();
    mfrc522.PICC_HaltA();
    mfrc522.PCD_StopCrypto1();

    lcdShowMessage("Memproses...", rfid, "", "", 0);   // tahan sampai hasil
    sendTap(rfid);
  }

  delay(10);
}
