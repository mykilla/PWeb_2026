#!/usr/bin/env bash
# Uji end-to-end PPDB Online SMK Nusantara.
# Prasyarat: database baru dari database.sql, server berjalan:
#   php -S 127.0.0.1:8080 -t .   lalu   bash tests/e2e.sh
B=${BASE:-http://127.0.0.1:8080}; T=$(mktemp -d); pass=0; fail=0
ok(){ if [ "$2" = "1" ]; then pass=$((pass+1)); echo "  ok   $1"; else fail=$((fail+1)); echo "  FAIL $1"; fi; }
has(){ grep -q -- "$2" <<<"$1" && echo 1 || echo 0; }
csrf(){ curl -s -b $T/$2 -c $T/$2 "$B/$1" | grep -o 'name="csrf_token" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
code(){ curl -s -o /dev/null -w '%{http_code}' "$@"; }

# Siapkan file uji: PNG 3:4 (300x400), PNG rasio salah (400x300), JPG 3:4 (300x400), dan PDF valid
php -r '
function png($w,$h){$r="";for($y=0;$y<$h;$y++)$r.="\x00".str_repeat("\x33\x66\xcc",$w);$c=fn($t,$d)=>pack("N",strlen($d)).$t.$d.pack("N",crc32($t.$d));return "\x89PNG\r\n\x1a\n".$c("IHDR",pack("NNC5",$w,$h,8,2,0,0,0)).$c("IDAT",gzcompress($r)).$c("IEND","");}
file_put_contents($argv[1]."/foto_3x4.png", png(300,400));
file_put_contents($argv[1]."/foto_4x3.png", png(400,300));
file_put_contents($argv[1]."/foto_3x4.jpg", "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xFF\xDB\x00\x43\x00".str_repeat("\x10",64)."\xFF\xC0\x00\x0B\x08".pack("nn",400,300)."\x01\x01\x11\x00\xFF\xC4\x00\x1F\x00".str_repeat("\x00",28)."\xFF\xDA\x00\x08\x01\x01\x00\x00\x3F\x00\x00\xFF\xD9");
file_put_contents($argv[1]."/dok.pdf", "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
' "$T"

echo "[Siswa A]"
t=$(csrf auth/register.php a)
r=$(curl -s -i -b $T/a -c $T/a -d "csrf_token=$t&nama=Budi Santoso&email=budi@example.com&password=Rahasia2026&password2=Rahasia2026" $B/auth/register.php)
ok "registrasi akun -> redirect ke biodata" $(has "$(grep -i "^location:" <<<"$r")" "siswa/biodata.php")

t=$(csrf siswa/biodata.php a)
r=$(curl -s -b $T/a -c $T/a -d "csrf_token=$t&nisn=123&nama_lengkap=Budi Santoso&jenis_kelamin=Laki-laki&tempat_lahir=Surabaya&tanggal_lahir=2011-05-20&asal_sekolah=SMPN 1&no_hp=081234567890&email=budi@example.com&alamat=Jl. Mawar 1" $B/siswa/biodata.php)
ok "validasi NISN salah ditolak" $(has "$r" "10 digit")

r=$(curl -s -i -b $T/a -c $T/a -d "csrf_token=$t&nisn=0012345678&nama_lengkap=Budi Santoso&jenis_kelamin=Laki-laki&tempat_lahir=Surabaya&tanggal_lahir=2011-05-20&asal_sekolah=SMPN 1&no_hp=081234567890&email=budi@example.com&alamat=Jl. Mawar 1" $B/siswa/biodata.php)
ok "biodata tersimpan -> redirect pendaftaran" $(has "$(grep -i "^location:" <<<"$r")" "siswa/pendaftaran.php")

t=$(csrf siswa/pendaftaran.php a)
r=$(curl -s -i -b $T/a -c $T/a -d "csrf_token=$t&id_jurusan=1&nilai_rata_rata=89.5" $B/siswa/pendaftaran.php)
ok "pendaftaran dikirim -> redirect upload berkas" $(has "$(grep -i "^location:" <<<"$r")" "siswa/upload_berkas.php")

d=$(curl -s -b $T/a $B/siswa/dashboard.php)
ok "nomor pendaftaran PPDB-2026-00001" $(has "$d" "PPDB-2026-00001")

t=$(csrf siswa/upload_berkas.php a)
kk=$(php -r 'echo "berkas_" . md5("KK");')
akta=$(php -r 'echo "berkas_" . md5("Akta Kelahiran");')
rapor=$(php -r 'echo "berkas_" . md5("Rapor");')
foto=$(php -r 'echo "berkas_" . md5("Pas Foto");')

# Uji penolakan PDF sebagai Pas Foto dan rasio salah sambil tetap menyimpan dokumen PDF valid
r=$(curl -s -L -b $T/a -c $T/a -F csrf_token=$t -F "$kk=@$T/dok.pdf" -F "$foto=@$T/dok.pdf" $B/siswa/upload_berkas.php)
ok "PDF sebagai Pas Foto ditolak" $(has "$r" "PDF tidak diperbolehkan")
ok "upload KK PDF tetap tersimpan meski Pas Foto gagal" $(has "$r" "1 berkas lainnya berhasil disimpan")

r=$(curl -s -L -b $T/a -c $T/a -F csrf_token=$t -F "$foto=@$T/foto_4x3.png" $B/siswa/upload_berkas.php)
ok "Pas Foto rasio 4:3 ditolak" $(has "$r" "Rasio pas foto harus 3:4")

r=$(curl -s -L -b $T/a -c $T/a -F csrf_token=$t -F "$akta=@$T/dok.pdf" -F "$rapor=@$T/dok.pdf" -F "$foto=@$T/foto_3x4.png" $B/siswa/upload_berkas.php)
ok "unggah dokumen PDF & Pas Foto PNG 3:4 berhasil" $(has "$r" "3 berkas berhasil diunggah")
ok "preview Pas Foto tampil di upload_berkas.php" $(has "$r" "Preview Pas Foto")

# Uji penggantian Pas Foto dengan JPG 3:4
t=$(csrf siswa/upload_berkas.php a)
r=$(curl -s -L -b $T/a -c $T/a -F csrf_token=$t -F "$foto=@$T/foto_3x4.jpg" $B/siswa/upload_berkas.php)
ok "penggantian Pas Foto JPG 3:4 berhasil" $(has "$r" "1 berkas berhasil diunggah")
ok "bukti pendaftaran tersedia (200)" $([ "$(code -b $T/a $B/bukti.php?id=1)" = 200 ] && echo 1 || echo 0)

echo "[Otorisasi]"
t=$(csrf auth/register.php b)
curl -s -o /dev/null -b $T/b -c $T/b -d "csrf_token=$t&nama=Mallory&email=m@example.com&password=Rahasia2026&password2=Rahasia2026" $B/auth/register.php
ok "IDOR: bukti milik orang lain -> 404" $([ "$(code -b $T/b $B/bukti.php?id=1)" = 404 ] && echo 1 || echo 0)
ok "IDOR: dokumen milik orang lain -> 404" $([ "$(code -b $T/b $B/dokumen.php?id=1)" = 404 ] && echo 1 || echo 0)
ok "siswa tidak boleh buka admin (403)" $([ "$(code -b $T/b $B/admin/dashboard.php)" = 403 ] && echo 1 || echo 0)
ok "tanpa login -> redirect (302)" $([ "$(code $B/admin/dashboard.php)" = 302 ] && echo 1 || echo 0)
ok "dokumen milik sendiri dapat dibuka" $([ "$(code -b $T/a $B/dokumen.php?id=1)" = 200 ] && echo 1 || echo 0)

echo "[Admin]"
t=$(csrf auth/login.php c)
r=$(curl -s -i -b $T/c -c $T/c -d "csrf_token=$t&email=admin@smknusantara.sch.id&password=AdminPPDB!2026" $B/auth/login.php)
ok "login admin default -> wajib ganti password" $(has "$(grep -i "^location:" <<<"$r")" "auth/ganti_password.php")
t=$(csrf auth/ganti_password.php c)
curl -s -o /dev/null -b $T/c -c $T/c -d "csrf_token=$t&lama=AdminPPDB!2026&baru=AdminBaru2026&baru2=AdminBaru2026" $B/auth/ganti_password.php
ok "dashboard admin terbuka" $([ "$(code -b $T/c $B/admin/dashboard.php)" = 200 ] && echo 1 || echo 0)

r=$(curl -s -b $T/c "$B/admin/siswa_detail.php?id=1")
ok "thumbnail Pas Foto tampil di detail siswa admin" $(has "$r" "pas-foto-thumb")

t=$(csrf admin/verifikasi.php c)
curl -s -o /dev/null -b $T/c -c $T/c -d "csrf_token=$t&id_pendaftaran=1&status=Diverifikasi&catatan=Lengkap" $B/admin/verifikasi.php
t=$(csrf admin/seleksi.php c)
curl -s -o /dev/null -b $T/c -c $T/c -d "csrf_token=$t&aksi=keputusan&id_pendaftaran=1&status=Diterima" $B/admin/seleksi.php
r=$(curl -s -d "no_pendaftaran=PPDB-2026-00001&tanggal_lahir=2011-05-20" $B/api/status.php)
ok "API status: Diterima & nama disamarkan" $([ "$(has "$r" '"status":"Diterima"')" = 1 ] && [ "$(has "$r" 'B\*\*\*')" = 1 ] && echo 1 || echo 0)
r=$(curl -s -b $T/c "$B/admin/laporan.php?export=csv")
ok "ekspor CSV berisi data" $(has "$r" "PPDB-2026-00001")
r=$(curl -s -b $T/c "$B/admin/laporan.php?export=excel")
ok "ekspor Excel berisi data" $(has "$r" "PPDB-2026-00001")

echo; echo "$pass lulus, $fail gagal"; rm -rf $T; [ $fail -eq 0 ]
