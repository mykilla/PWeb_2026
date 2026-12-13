<?php
/**
 * Logika bisnis PPDB Online SMK Nusantara (PDO Prepared Statements).
 */

function user_find_by_email(string $email): ?array
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([strtolower(trim($email))]);
    return $stmt->fetch() ?: null;
}

function user_find_by_id(int $id): ?array
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id_user = ? LIMIT 1');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** Registrasi akun calon siswa (FR-001). Mengembalikan [id_user|null, errors]. */
function user_register(string $nama, string $email, string $pw, string $pw2): array
{
    global $pdo;
    $e = [];
    $nama = trim($nama);
    $email = strtolower(trim($email));

    if ($nama === '' || mb_strlen($nama) > 100) {
        $e['nama'] = 'Nama lengkap wajib diisi (maks. 100 karakter).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
        $e['email'] = 'Format email tidak valid.';
    }
    if ($err = password_policy_error($pw)) {
        $e['password'] = $err;
    } elseif ($pw !== $pw2) {
        $e['password2'] = 'Konfirmasi password tidak cocok.';
    }
    if ($e) return [null, $e];

    $hash = password_hash($pw, PASSWORD_DEFAULT);
    try {
        $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'siswa')");
        $stmt->execute([$nama, $email, $hash]);
    } catch (PDOException $ex) {
        if (($ex->errorInfo[1] ?? 0) === 1062) {
            return [null, ['email' => 'Email sudah terdaftar. Silakan masuk.']];
        }
        throw $ex;
    }
    return [(int)$pdo->lastInsertId(), []];
}

function pengaturan_get(): ?array
{
    global $pdo;
    $row = $pdo->query('SELECT * FROM pengaturan_ppdb ORDER BY id_pengaturan DESC LIMIT 1')->fetch();
    return $row ?: null;
}

function pendaftaran_sedang_buka(?array $cfg = null): bool
{
    $cfg = $cfg ?? pengaturan_get();
    if (!$cfg || !(int)$cfg['pendaftaran_aktif']) return false;
    $today = date('Y-m-d');
    return $today >= $cfg['tanggal_mulai'] && $today <= $cfg['tanggal_selesai'];
}

/** Daftar jurusan beserta jumlah pendaftar, diterima, dan sisa kuota. */
function jurusan_with_quota(bool $onlyActive = true, ?string $tahunAjaran = null): array
{
    global $pdo;
    $taCond = $tahunAjaran ? ' AND p.tahun_ajaran = ?' : '';
    $sql = "SELECT j.id_jurusan, j.kode_jurusan, j.nama_jurusan, j.kuota, j.deskripsi, j.aktif,
                (SELECT COUNT(*) FROM pendaftaran p WHERE p.id_jurusan = j.id_jurusan AND p.status = 'Diterima'{$taCond}) AS diterima,
                (SELECT COUNT(*) FROM pendaftaran p WHERE p.id_jurusan = j.id_jurusan{$taCond}) AS pendaftar
            FROM jurusan j" . ($onlyActive ? ' WHERE j.aktif = 1' : '') . ' ORDER BY j.nama_jurusan';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($tahunAjaran ? [$tahunAjaran, $tahunAjaran] : []);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $r['sisa'] = max(0, (int)$r['kuota'] - (int)$r['diterima']);
    }
    return $rows;
}

function jurusan_aktif_exists(int $idJurusan): bool
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT 1 FROM jurusan WHERE id_jurusan = ? AND aktif = 1 LIMIT 1');
    $stmt->execute([$idJurusan]);
    return (bool)$stmt->fetchColumn();
}

function siswa_by_user(int $idUser): ?array
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT s.*, u.email, u.nama AS nama_akun FROM siswa s JOIN users u ON u.id_user = s.id_user WHERE s.id_user = ? LIMIT 1');
    $stmt->execute([$idUser]);
    return $stmt->fetch() ?: null;
}

function siswa_by_id(int $idSiswa): ?array
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT s.*, u.email, u.nama AS nama_akun FROM siswa s JOIN users u ON u.id_user = s.id_user WHERE s.id_siswa = ? LIMIT 1');
    $stmt->execute([$idSiswa]);
    return $stmt->fetch() ?: null;
}

/** Simpan atau perbarui biodata siswa (1:1 dengan users). Mengembalikan [id_siswa|null, errors]. */
function siswa_save_biodata(int $idUser, array $c): array
{
    global $pdo;
    $existing = siswa_by_user($idUser);
    $pdo->beginTransaction();
    try {
        // Sinkronisasi nama & email akun user
        $stmtU = $pdo->prepare('UPDATE users SET nama = ?, email = ? WHERE id_user = ?');
        $stmtU->execute([$c['nama_lengkap'], $c['email'], $idUser]);

        if ($existing) {
            $stmt = $pdo->prepare(
                'UPDATE siswa SET nisn = ?, nama_lengkap = ?, jenis_kelamin = ?, tempat_lahir = ?, tanggal_lahir = ?,
                 alamat = ?, asal_sekolah = ?, no_hp = ?, nama_ortu = ?, no_hp_ortu = ? WHERE id_siswa = ?'
            );
            $stmt->execute([
                $c['nisn'], $c['nama_lengkap'], $c['jenis_kelamin'], $c['tempat_lahir'], $c['tanggal_lahir'],
                $c['alamat'], $c['asal_sekolah'], $c['no_hp'],
                $c['nama_ortu'] !== '' ? $c['nama_ortu'] : null,
                $c['no_hp_ortu'] !== '' ? $c['no_hp_ortu'] : null,
                (int)$existing['id_siswa'],
            ]);
            $idSiswa = (int)$existing['id_siswa'];
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO siswa (id_user, nisn, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir, alamat, asal_sekolah, no_hp, nama_ortu, no_hp_ortu)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $idUser, $c['nisn'], $c['nama_lengkap'], $c['jenis_kelamin'], $c['tempat_lahir'], $c['tanggal_lahir'],
                $c['alamat'], $c['asal_sekolah'], $c['no_hp'],
                $c['nama_ortu'] !== '' ? $c['nama_ortu'] : null,
                $c['no_hp_ortu'] !== '' ? $c['no_hp_ortu'] : null,
            ]);
            $idSiswa = (int)$pdo->lastInsertId();
        }
        $pdo->commit();
    } catch (PDOException $ex) {
        $pdo->rollBack();
        if (($ex->errorInfo[1] ?? 0) === 1062) {
            $msg = $ex->getMessage();
            if (stripos($msg, 'email') !== false) return [null, ['email' => 'Email sudah dipakai akun lain.']];
            return [null, ['nisn' => 'NISN sudah terdaftar pada sistem.']];
        }
        throw $ex;
    }

    if (isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] === $idUser) {
        $_SESSION['nama'] = $c['nama_lengkap'];
        $_SESSION['email'] = $c['email'];
    }
    return [$idSiswa, []];
}

function pendaftaran_by_siswa(int $idSiswa, ?string $tahunAjaran = null): ?array
{
    global $pdo;
    $sql = 'SELECT p.*, j.kode_jurusan, j.nama_jurusan, s.nama_lengkap, s.nisn, s.jenis_kelamin, s.tempat_lahir, s.tanggal_lahir,
                   s.alamat, s.asal_sekolah, s.no_hp, s.nama_ortu, s.no_hp_ortu, s.id_user, u.email
            FROM pendaftaran p
            JOIN siswa s ON s.id_siswa = p.id_siswa
            JOIN users u ON u.id_user = s.id_user
            JOIN jurusan j ON j.id_jurusan = p.id_jurusan
            WHERE p.id_siswa = ?';
    $args = [$idSiswa];
    if ($tahunAjaran !== null) {
        $sql .= ' AND p.tahun_ajaran = ?';
        $args[] = $tahunAjaran;
    }
    $sql .= ' ORDER BY p.id_pendaftaran DESC LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($args);
    return $stmt->fetch() ?: null;
}

function pendaftaran_by_id(int $idPendaftaran): ?array
{
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT p.*, j.kode_jurusan, j.nama_jurusan, s.nama_lengkap, s.nisn, s.jenis_kelamin, s.tempat_lahir, s.tanggal_lahir,
                s.alamat, s.asal_sekolah, s.no_hp, s.nama_ortu, s.no_hp_ortu, s.id_user, u.email
         FROM pendaftaran p
         JOIN siswa s ON s.id_siswa = p.id_siswa
         JOIN users u ON u.id_user = s.id_user
         JOIN jurusan j ON j.id_jurusan = p.id_jurusan
         WHERE p.id_pendaftaran = ? LIMIT 1'
    );
    $stmt->execute([$idPendaftaran]);
    return $stmt->fetch() ?: null;
}

/** Buat pendaftaran PPDB baru (1 siswa per tahun ajaran). Mengembalikan [id_pendaftaran|null, errors]. */
function pendaftaran_create(int $idSiswa, int $idJurusan, float $nilaiRataRata): array
{
    global $pdo;
    $cfg = pengaturan_get();
    if (!pendaftaran_sedang_buka($cfg)) {
        return [null, ['_' => 'Periode pendaftaran PPDB sedang ditutup.']];
    }
    if (!jurusan_aktif_exists($idJurusan)) {
        return [null, ['id_jurusan' => 'Jurusan tidak tersedia atau nonaktif.']];
    }
    $ta = $cfg['tahun_ajaran'];
    if (pendaftaran_by_siswa($idSiswa, $ta)) {
        return [null, ['_' => "Anda sudah terdaftar untuk tahun ajaran {$ta}."]];
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO pendaftaran (id_siswa, id_jurusan, tahun_ajaran, nilai_rata_rata, status)
             VALUES (?, ?, ?, ?, 'Menunggu')"
        );
        $stmt->execute([$idSiswa, $idJurusan, $ta, $nilaiRataRata]);
        $idPend = (int)$pdo->lastInsertId();
        $tahun = substr($ta, 0, 4);
        $noPend = sprintf('PPDB-%s-%05d', $tahun, $idPend);

        $pdo->prepare('UPDATE pendaftaran SET no_pendaftaran = ? WHERE id_pendaftaran = ?')->execute([$noPend, $idPend]);
        $pdo->prepare(
            "INSERT INTO riwayat_status (id_pendaftaran, status_sebelumnya, status_baru, catatan, id_admin)
             VALUES (?, NULL, 'Menunggu', 'Pendaftaran diajukan oleh calon siswa.', NULL)"
        )->execute([$idPend]);

        $pdo->commit();
    } catch (PDOException $ex) {
        $pdo->rollBack();
        if (($ex->errorInfo[1] ?? 0) === 1062) {
            return [null, ['_' => 'Anda sudah memiliki pendaftaran pada tahun ajaran ini.']];
        }
        throw $ex;
    }

    audit('pendaftaran.buat', 'pendaftaran', $idPend, $noPend);
    return [$idPend, []];
}

/** Siswa memperbarui pilihan jurusan / nilai / mengajukan ulang perbaikan saat status masih Menunggu atau Perlu Perbaikan. */
function pendaftaran_siswa_update(int $idPendaftaran, int $idJurusan, float $nilaiRataRata, bool $ajukanUlang = false): array
{
    global $pdo;
    if (!jurusan_aktif_exists($idJurusan)) {
        return ['id_jurusan' => 'Jurusan tidak tersedia atau nonaktif.'];
    }
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT status FROM pendaftaran WHERE id_pendaftaran = ? FOR UPDATE');
        $stmt->execute([$idPendaftaran]);
        $row = $stmt->fetch();
        if (!$row || !siswa_can_edit_status($row['status'])) {
            $pdo->rollBack();
            return ['_' => 'Pendaftaran tidak dapat diubah karena sudah diverifikasi/diproses.'];
        }
        $from = $row['status'];
        $to = ($ajukanUlang && $from === 'Perlu Perbaikan') ? 'Menunggu' : $from;

        $pdo->prepare('UPDATE pendaftaran SET id_jurusan = ?, nilai_rata_rata = ?, status = ? WHERE id_pendaftaran = ?')
            ->execute([$idJurusan, $nilaiRataRata, $to, $idPendaftaran]);

        if ($to !== $from) {
            $pdo->prepare(
                "INSERT INTO riwayat_status (id_pendaftaran, status_sebelumnya, status_baru, catatan, id_admin)
                 VALUES (?, ?, ?, 'Calon siswa mengirim ulang perbaikan data.', NULL)"
            )->execute([$idPendaftaran, $from, $to]);
        }
        $pdo->commit();
    } catch (Throwable $t) {
        $pdo->rollBack();
        throw $t;
    }
    return [];
}

/** Jika siswa memperbaiki berkas saat status Perlu Perbaikan, kembalikan ke antrean Menunggu. */
function pendaftaran_resubmit_after_fix(int $idPendaftaran): void
{
    global $pdo;
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT status FROM pendaftaran WHERE id_pendaftaran = ? FOR UPDATE');
        $stmt->execute([$idPendaftaran]);
        $row = $stmt->fetch();
        if ($row && $row['status'] === 'Perlu Perbaikan') {
            $pdo->prepare("UPDATE pendaftaran SET status = 'Menunggu' WHERE id_pendaftaran = ?")->execute([$idPendaftaran]);
            $pdo->prepare(
                "INSERT INTO riwayat_status (id_pendaftaran, status_sebelumnya, status_baru, catatan, id_admin)
                 VALUES (?, 'Perlu Perbaikan', 'Menunggu', 'Berkas/data telah diperbaiki oleh calon siswa.', NULL)"
            )->execute([$idPendaftaran]);
        }
        $pdo->commit();
    } catch (Throwable $t) {
        $pdo->rollBack();
        throw $t;
    }
}

/* ---------- Berkas Upload (KK, Akta Kelahiran, Rapor, Pas Foto) ---------- */
function berkas_by_pendaftaran(int $idPendaftaran): array
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM berkas WHERE id_pendaftaran = ? ORDER BY id_berkas');
    $stmt->execute([$idPendaftaran]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[$row['jenis_berkas']] = $row;
    }
    return $out;
}

function berkas_by_id(int $idBerkas): ?array
{
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT b.*, p.id_siswa, s.id_user
         FROM berkas b
         JOIN pendaftaran p ON p.id_pendaftaran = b.id_pendaftaran
         JOIN siswa s ON s.id_siswa = p.id_siswa
         WHERE b.id_berkas = ? LIMIT 1'
    );
    $stmt->execute([$idBerkas]);
    return $stmt->fetch() ?: null;
}

/**
 * Simpan file tervalidasi.
 * - Dokumen umum: JPG, JPEG, PNG, PDF (maks 2 MB).
 * - Pas Foto: khusus JPG, JPEG, PNG dengan rasio 3:4 melalui getimagesize() (maks 2 MB).
 * Mengembalikan [meta|null, error|null].
 */
function handle_upload(?array $file, ?string $jenis = null, ?callable $mover = null, ?string $uploadDir = null): array
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Berkas gagal diunggah (kode error ' . (int)$file['error'] . ').'];
    }
    $size = isset($file['size']) ? (int)$file['size'] : (int)@filesize((string)$file['tmp_name']);
    if ($size <= 0 || $size > BERKAS_MAX_BYTES) {
        $label = $jenis === 'Pas Foto' ? 'Ukuran pas foto melebihi batas maksimal 2 MB.' : 'Ukuran berkas melebihi batas maksimal 2 MB.';
        return [null, $label];
    }

    $tmpName = (string)($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_file($tmpName)) {
        return [null, 'File sementara tidak ditemukan.'];
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpName);
    $allowed = allowed_mimes_for_jenis($jenis);
    if (!isset($allowed[$mime])) {
        if ($jenis === 'Pas Foto') {
            return [null, 'Pas foto harus berformat JPG, JPEG, atau PNG (file PDF tidak diperbolehkan).'];
        }
        return [null, 'Format berkas harus JPG, JPEG, PNG, atau PDF.'];
    }

    if ($jenis === 'Pas Foto') {
        $imgInfo = @getimagesize($tmpName);
        if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
            return [null, 'File pas foto bukan gambar yang valid atau rusak.'];
        }
        $imgMime = (string)($imgInfo['mime'] ?? '');
        if (!isset(PAS_FOTO_MIMES[$imgMime]) || $imgMime !== $mime) {
            return [null, 'Format gambar pas foto tidak valid. Gunakan JPG, JPEG, atau PNG.'];
        }
        $w = (int)$imgInfo[0];
        $h = (int)$imgInfo[1];
        if (!is_pas_foto_ratio($w, $h)) {
            return [null, "Rasio pas foto harus 3:4 (potret, misalnya 300x400 px). Gambar Anda berukuran {$w}x{$h} px."];
        }
    }

    $dir = $uploadDir ?? (__DIR__ . '/../uploads');
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $dest = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $name;
    $moveFn = $mover ?? 'move_uploaded_file';

    if (!$moveFn($tmpName, $dest)) {
        return [null, 'Berkas gagal disimpan di server. File lama tetap dipertahankan.'];
    }

    return [[
        'nama_file' => $name,
        'nama_asli' => mb_substr(basename((string)($file['name'] ?? $name)), 0, 255),
        'ukuran'    => $size,
    ], null];
}

function delete_upload(?string $name, ?string $uploadDir = null): void
{
    if (!$name) return;
    $dir = $uploadDir ?? (__DIR__ . '/../uploads');
    $p = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . basename($name);
    if (is_file($p)) @unlink($p);
}

function berkas_save(int $idPendaftaran, string $jenis, array $meta, ?string $uploadDir = null): bool
{
    global $pdo;
    $oldFile = null;
    $forUpdate = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT id_berkas, nama_file FROM berkas WHERE id_pendaftaran = ? AND jenis_berkas = ? LIMIT 1{$forUpdate}");
        $stmt->execute([$idPendaftaran, $jenis]);
        $old = $stmt->fetch();
        $now = date('Y-m-d H:i:s');

        if ($old) {
            $oldFile = $old['nama_file'];
            $pdo->prepare('UPDATE berkas SET nama_file = ?, nama_asli = ?, ukuran = ?, tanggal_upload = ? WHERE id_berkas = ?')
                ->execute([$meta['nama_file'], $meta['nama_asli'], $meta['ukuran'], $now, (int)$old['id_berkas']]);
        } else {
            $pdo->prepare('INSERT INTO berkas (id_pendaftaran, jenis_berkas, nama_file, nama_asli, ukuran, tanggal_upload) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$idPendaftaran, $jenis, $meta['nama_file'], $meta['nama_asli'], $meta['ukuran'], $now]);
        }
        $pdo->commit();
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('berkas_save failed: ' . $t->getMessage());
        delete_upload($meta['nama_file'], $uploadDir);
        return false;
    }

    if ($oldFile && $oldFile !== $meta['nama_file']) {
        delete_upload($oldFile, $uploadDir);
    }
    if (function_exists('audit')) {
        audit('berkas.upload', 'pendaftaran', $idPendaftaran, $jenis);
    }
    return true;
}

function riwayat_by_pendaftaran(int $idPendaftaran): array
{
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT r.*, u.nama AS nama_admin
         FROM riwayat_status r
         LEFT JOIN users u ON u.id_user = r.id_admin
         WHERE r.id_pendaftaran = ?
         ORDER BY r.id_riwayat DESC'
    );
    $stmt->execute([$idPendaftaran]);
    return $stmt->fetchAll();
}

/* ---------- Verifikasi & Seleksi Admin ---------- */
function admin_change_status(int $idPendaftaran, string $to, ?string $catatan, ?int $idAdmin = null): array
{
    global $pdo;
    if (!in_array($to, STATUS_LIST, true)) {
        return [false, 'Status tidak dikenal.'];
    }
    $catatan = $catatan !== null ? mb_substr(trim($catatan), 0, 255) : null;
    if ($catatan === '') $catatan = null;

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT status, id_jurusan, tahun_ajaran FROM pendaftaran WHERE id_pendaftaran = ? FOR UPDATE');
        $stmt->execute([$idPendaftaran]);
        $row = $stmt->fetch();
        if (!$row) {
            $pdo->rollBack();
            return [false, 'Data pendaftaran tidak ditemukan.'];
        }
        $from = $row['status'];
        if (!admin_can_transition($from, $to)) {
            $pdo->rollBack();
            return [false, "Perubahan status {$from} → {$to} tidak diizinkan."];
        }
        if ($to === 'Diterima') {
            $sj = $pdo->prepare('SELECT kuota FROM jurusan WHERE id_jurusan = ? FOR UPDATE');
            $sj->execute([(int)$row['id_jurusan']]);
            $kuota = (int)$sj->fetchColumn();

            $sc = $pdo->prepare("SELECT COUNT(*) FROM pendaftaran WHERE id_jurusan = ? AND tahun_ajaran = ? AND status = 'Diterima'");
            $sc->execute([(int)$row['id_jurusan'], $row['tahun_ajaran']]);
            if ((int)$sc->fetchColumn() >= $kuota) {
                $pdo->rollBack();
                return [false, 'Kuota jurusan sudah penuh.'];
            }
        }

        $pdo->prepare('UPDATE pendaftaran SET status = ?, catatan_admin = ? WHERE id_pendaftaran = ?')
            ->execute([$to, $catatan, $idPendaftaran]);
        $pdo->prepare(
            'INSERT INTO riwayat_status (id_pendaftaran, status_sebelumnya, status_baru, catatan, id_admin) VALUES (?, ?, ?, ?, ?)'
        )->execute([$idPendaftaran, $from, $to, $catatan, $idAdmin]);

        $pdo->commit();
    } catch (Throwable $t) {
        $pdo->rollBack();
        throw $t;
    }

    audit('pendaftaran.status', 'pendaftaran', $idPendaftaran, "$from -> $to");
    return [true, "Status berhasil diperbarui menjadi {$to}."];
}

/** Seleksi otomatis berdasarkan peringkat nilai_rata_rata dan sisa kuota jurusan. */
function admin_seleksi_otomatis(int $idJurusan, string $tahunAjaran, float $nilaiMinimal, bool $tolakSisa, ?int $idAdmin): array
{
    global $pdo;
    $pdo->beginTransaction();
    $diterima = 0;
    $ditolak = 0;
    try {
        $sj = $pdo->prepare('SELECT kuota, nama_jurusan FROM jurusan WHERE id_jurusan = ? FOR UPDATE');
        $sj->execute([$idJurusan]);
        $jur = $sj->fetch();
        if (!$jur) {
            $pdo->rollBack();
            return [false, 'Jurusan tidak ditemukan.', 0, 0];
        }

        $sc = $pdo->prepare("SELECT COUNT(*) FROM pendaftaran WHERE id_jurusan = ? AND tahun_ajaran = ? AND status = 'Diterima'");
        $sc->execute([$idJurusan, $tahunAjaran]);
        $sisa = max(0, (int)$jur['kuota'] - (int)$sc->fetchColumn());

        $sk = $pdo->prepare(
            "SELECT id_pendaftaran, nilai_rata_rata FROM pendaftaran
             WHERE id_jurusan = ? AND tahun_ajaran = ? AND status = 'Diverifikasi'
             ORDER BY nilai_rata_rata DESC, tanggal_daftar ASC, id_pendaftaran ASC FOR UPDATE"
        );
        $sk->execute([$idJurusan, $tahunAjaran]);
        $kandidat = $sk->fetchAll();

        $upd = $pdo->prepare('UPDATE pendaftaran SET status = ?, catatan_admin = ? WHERE id_pendaftaran = ?');
        $insR = $pdo->prepare('INSERT INTO riwayat_status (id_pendaftaran, status_sebelumnya, status_baru, catatan, id_admin) VALUES (?, ?, ?, ?, ?)');

        foreach ($kandidat as $k) {
            $idP = (int)$k['id_pendaftaran'];
            $nilai = (float)$k['nilai_rata_rata'];
            if ($sisa > 0 && $nilai >= $nilaiMinimal) {
                $cat = "Lulus seleksi {$jur['nama_jurusan']} (nilai {$nilai}).";
                $upd->execute(['Diterima', $cat, $idP]);
                $insR->execute([$idP, 'Diverifikasi', 'Diterima', $cat, $idAdmin]);
                $sisa--;
                $diterima++;
            } elseif ($tolakSisa) {
                $cat = $nilai < $nilaiMinimal
                    ? "Nilai ({$nilai}) di bawah batas minimal ({$nilaiMinimal})."
                    : "Kuota jurusan {$jur['nama_jurusan']} telah terpenuhi.";
                $upd->execute(['Ditolak', $cat, $idP]);
                $insR->execute([$idP, 'Diverifikasi', 'Ditolak', $cat, $idAdmin]);
                $ditolak++;
            }
        }
        $pdo->commit();
    } catch (Throwable $t) {
        $pdo->rollBack();
        throw $t;
    }

    audit('seleksi.otomatis', 'jurusan', $idJurusan, "Diterima: $diterima, Ditolak: $ditolak");
    return [true, "Seleksi selesai: {$diterima} diterima, {$ditolak} ditolak.", $diterima, $ditolak];
}

/* ---------- Filter & Laporan ---------- */
function admin_pendaftar_filter(string $q, string $status, int $jurusan, string $gender = '', string $tahun = ''): array
{
    $w = [];
    $args = [];
    if ($q !== '') {
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $w[] = '(s.nama_lengkap LIKE ? OR s.nisn LIKE ? OR p.no_pendaftaran LIKE ? OR s.asal_sekolah LIKE ?)';
        array_push($args, $like, $like, $like, $like);
    }
    if (in_array($status, STATUS_LIST, true)) {
        $w[] = 'p.status = ?';
        $args[] = $status;
    }
    if ($jurusan > 0) {
        $w[] = 'p.id_jurusan = ?';
        $args[] = $jurusan;
    }
    if (in_array($gender, GENDERS, true)) {
        $w[] = 's.jenis_kelamin = ?';
        $args[] = $gender;
    }
    if ($tahun !== '') {
        $w[] = 'p.tahun_ajaran = ?';
        $args[] = $tahun;
    }
    return [$w ? 'WHERE ' . implode(' AND ', $w) : '', $args];
}

function laporan_summary(string $where = '', array $args = []): array
{
    global $pdo;
    $from = 'FROM pendaftaran p JOIN siswa s ON s.id_siswa = p.id_siswa JOIN jurusan j ON j.id_jurusan = p.id_jurusan ' . $where;

    $stStatus = array_fill_keys(STATUS_LIST, 0);
    $stmt = $pdo->prepare("SELECT p.status, COUNT(*) c $from GROUP BY p.status");
    $stmt->execute($args);
    foreach ($stmt->fetchAll() as $r) {
        $stStatus[$r['status']] = (int)$r['c'];
    }

    $stGender = array_fill_keys(GENDERS, 0);
    $stmt = $pdo->prepare("SELECT s.jenis_kelamin, COUNT(*) c $from GROUP BY s.jenis_kelamin");
    $stmt->execute($args);
    foreach ($stmt->fetchAll() as $r) {
        $stGender[$r['jenis_kelamin']] = (int)$r['c'];
    }

    $stmt = $pdo->prepare(
        "SELECT j.kode_jurusan, j.nama_jurusan, j.kuota,
                COUNT(*) AS total,
                SUM(p.status = 'Diterima') AS diterima,
                SUM(p.status = 'Ditolak') AS ditolak,
                SUM(p.status = 'Diverifikasi') AS diverifikasi,
                SUM(p.status IN ('Menunggu','Perlu Perbaikan')) AS menunggu
         $from GROUP BY j.id_jurusan, j.kode_jurusan, j.nama_jurusan, j.kuota ORDER BY j.nama_jurusan"
    );
    $stmt->execute($args);
    $perJurusan = $stmt->fetchAll();

    return [
        'total'       => array_sum($stStatus),
        'per_status'  => $stStatus,
        'per_gender'  => $stGender,
        'per_jurusan' => $perJurusan,
    ];
}

/** Cek status publik menggunakan nomor pendaftaran dan tanggal lahir. */
function ppdb_public_status(string $noPendaftaran, string $tglLahir): ?array
{
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT p.no_pendaftaran, p.status, p.catatan_admin, p.tahun_ajaran, p.tanggal_daftar,
                s.nama_lengkap, j.nama_jurusan, j.kode_jurusan
         FROM pendaftaran p
         JOIN siswa s ON s.id_siswa = p.id_siswa
         JOIN jurusan j ON j.id_jurusan = p.id_jurusan
         WHERE p.no_pendaftaran = ? AND s.tanggal_lahir = ? LIMIT 1'
    );
    $stmt->execute([$noPendaftaran, $tglLahir]);
    return $stmt->fetch() ?: null;
}

/* ---------- Backup & Restore SQL (PDO) ---------- */
function ppdb_export_sql(): string
{
    global $pdo;
    $tables = ['users', 'siswa', 'jurusan', 'pendaftaran', 'berkas', 'riwayat_status', 'pengaturan_ppdb', 'audit_log'];
    $out = "-- Backup Database PPDB Online SMK Nusantara\n";
    $out .= '-- Tanggal: ' . date('Y-m-d H:i:s') . "\n\n";
    $out .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $t) {
        $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch();
        $out .= "DROP TABLE IF EXISTS `$t`;\n";
        $out .= ($create['Create Table'] ?? '') . ";\n\n";

        $rows = $pdo->query("SELECT * FROM `$t`")->fetchAll();
        if ($rows) {
            $cols = '`' . implode('`, `', array_keys($rows[0])) . '`';
            foreach ($rows as $r) {
                $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), array_values($r));
                $out .= "INSERT INTO `$t` ($cols) VALUES (" . implode(', ', $vals) . ");\n";
            }
            $out .= "\n";
        }
    }
    $out .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return $out;
}

function ppdb_restore_sql(string $sql): array
{
    global $pdo;
    $sql = trim($sql);
    if ($sql === '' || stripos($sql, 'CREATE TABLE') === false) {
        return [false, 'File SQL tidak valid atau kosong.'];
    }
    try {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        // Pisahkan statement SQL per titik koma di akhir baris
        $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql);
        foreach ($statements as $stmt) {
            $stmt = trim($stmt);
            if ($stmt === '' || strpos($stmt, '--') === 0) continue;
            $pdo->exec($stmt);
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    } catch (Throwable $t) {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        return [false, 'Gagal memulihkan database: ' . $t->getMessage()];
    }
    audit('database.restore', 'system', null, 'Restore SQL berhasil');
    return [true, 'Database berhasil dipulihkan dari file backup.'];
}
