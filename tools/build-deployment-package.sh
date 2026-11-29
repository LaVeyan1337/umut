#!/usr/bin/env bash
# Deployment package builder v1.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

FILES=(
  admin/analytics.php
  admin/content.php
  admin/glass-theme.css
  admin/glass-theme.js
  admin/index.php
  admin/layout.php
  admin/messages.php
  admin/migrations/003_contact_messages.sql
  admin/rich-editor-controls.css
  iletisim.php
)

for file in "${FILES[@]}"; do
  test -f "$file"
done

for file in admin/analytics.php admin/content.php admin/index.php admin/layout.php admin/messages.php iletisim.php; do
  php -l "$file"
done
node --check admin/glass-theme.js
grep -q "CREATE TABLE IF NOT EXISTS contact_messages" admin/migrations/003_contact_messages.sql

rm -rf dist
mkdir -p dist/UPLOAD dist/INSTALL
for file in "${FILES[@]}"; do
  mkdir -p "dist/UPLOAD/$(dirname "$file")"
  cp "$file" "dist/UPLOAD/$file"
done
cp admin/migrations/003_contact_messages.sql dist/INSTALL/003_contact_messages.sql
printf '%s\n' "${FILES[@]}" > dist/INSTALL/FILES.txt

cat > dist/INSTALL/README_TR.txt <<'EOF'
UMUTSARIARSLAN.COM — YÖNETİM PANELİ GÜNCELLEME PAKETİ

PAKET YAPISI
- UPLOAD/: FileZilla ile public_html köküne aktarılacak yalnızca değiştirilmiş dosyalar.
- INSTALL/003_contact_messages.sql: İletişim mesaj kutusu için tek seferlik veritabanı kurulumu.
- INSTALL/FILES.txt: Paketteki dosyaların listesi.

YÜKLEMEDEN ÖNCE
1. cPanel Dosya Yöneticisi veya FileZilla ile mevcut public_html klasörünün yedeğini alın.
2. phpMyAdmin üzerinden mevcut veritabanının ayrıca yedeğini alın.
3. config.php, db.php, uploads/, cache/, mevcut .htaccess ve pakette bulunmayan diğer dosyaları değiştirmeyin.

FILEZILLA İLE AKTARIM
1. RAR arşivini bilgisayarınızda çıkarın.
2. FileZilla'da sunucudaki public_html klasörünü açın.
3. Arşivdeki UPLOAD klasörünün İÇERİĞİNİ public_html köküne aktarın ve aynı isimli dosyaların üzerine yazın.
4. UPLOAD klasörünün kendisini public_html altına koymayın. admin klasörü ve iletisim.php doğrudan public_html içinde olmalıdır.
5. INSTALL klasörünü sunucuya yüklemeyin.

VERİTABANI — ZORUNLU TEK SEFERLİK ADIM
1. cPanel > phpMyAdmin ile sitenin kullandığı mevcut veritabanını açın.
2. INSTALL/003_contact_messages.sql dosyasını bilgisayarınızdan İçe Aktar (Import) bölümünden seçip çalıştırın.
3. contact_messages tablosunun oluştuğunu doğrulayın. Bu migration mevcut tabloları silmez veya değiştirmez.

YÜKLEME SONRASI KONTROL
- /iletisim.php sayfasından kendi kontrol ettiğiniz test bilgileriyle bir mesaj gönderin.
- /admin/messages.php sayfasında mesajın göründüğünü kontrol edin.
- Mesajı açınca okundu durumunun ve sol menüdeki okunmamış sayısının güncellendiğini doğrulayın.

ÖNEMLİ
Bu paket tam site yedeği değildir; yalnızca bu geliştirme kapsamında değişen dosyaları içerir.
PHP sözdizimi ve JavaScript kontrolü paket oluşturulurken çalıştırılır. Canlı veritabanı ve tarayıcı entegrasyon testi sunucuda, yükleme sonrasında yapılmalıdır.
EOF

curl -fsSL https://www.rarlab.com/rar/rarlinux-x64-723.tar.gz -o /tmp/rarlinux.tar.gz
mkdir -p /tmp/rar-bin
tar -xzf /tmp/rarlinux.tar.gz -C /tmp/rar-bin
RAR_BIN="$(find /tmp/rar-bin -type f -name rar -perm -u+x | head -n 1)"
test -n "$RAR_BIN"

cd dist
"$RAR_BIN" a -r -ep1 -m5 umutsariarslan-admin-update.rar UPLOAD INSTALL
"$RAR_BIN" t umutsariarslan-admin-update.rar
"$RAR_BIN" lb umutsariarslan-admin-update.rar
sha256sum umutsariarslan-admin-update.rar > umutsariarslan-admin-update.sha256
ls -lh umutsariarslan-admin-update.rar umutsariarslan-admin-update.sha256
