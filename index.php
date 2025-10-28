<?php
// Dashboard untuk Arsip Dokumen
// Mengatur zona waktu
date_default_timezone_set('Asia/Jakarta');

// Fungsi untuk mendapatkan ukuran file dalam format yang mudah dibaca
function formatFileSize($bytes)
{
    if ($bytes >= 1073741824) {
        $bytes = number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        $bytes = number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        $bytes = number_format($bytes / 1024, 2) . ' KB';
    } elseif ($bytes > 1) {
        $bytes = $bytes . ' bytes';
    } elseif ($bytes == 1) {
        $bytes = $bytes . ' byte';
    } else {
        $bytes = '0 bytes';
    }
    return $bytes;
}

// Fungsi untuk mendapatkan ekstensi file
function getFileExtension($filename)
{
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

// Fungsi untuk mendapatkan ikon berdasarkan ekstensi
function getFileIcon($extension)
{
    $icons = [
        'pdf' => '📄',
        'doc' => '📝',
        'docx' => '📝',
        'xls' => '📊',
        'xlsx' => '📊',
        'ppt' => '📽️',
        'pptx' => '📽️',
        'txt' => '📄',
        'jpg' => '🖼️',
        'jpeg' => '🖼️',
        'png' => '🖼️',
        'gif' => '🖼️',
        'zip' => '📦',
        'rar' => '📦'
    ];
    return isset($icons[$extension]) ? $icons[$extension] : '📄';
}

// Direktori arsip
$archiveDir = 'archives/';

// Pastikan direktori ada
if (!is_dir($archiveDir)) {
    mkdir($archiveDir, 0755, true);
}

// Handle upload file
$uploadMessage = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['document'])) {
    $file = $_FILES['document'];
    $fileName = basename($file['name']);
    $targetPath = $archiveDir . $fileName;

    // Validasi file
    $allowedTypes = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'jpg', 'jpeg', 'png', 'gif', 'zip', 'rar'];
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $maxFileSize = 10 * 1024 * 1024; // 10MB

    if (!in_array($fileExtension, $allowedTypes)) {
        $uploadMessage = 'Tipe file tidak diizinkan. Hanya file dokumen, gambar, dan arsip yang diperbolehkan.';
    } elseif ($file['size'] > $maxFileSize) {
        $uploadMessage = 'Ukuran file terlalu besar. Maksimal 10MB.';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadMessage = 'Terjadi kesalahan saat mengunggah file.';
    } elseif (file_exists($targetPath)) {
        $uploadMessage = 'File dengan nama yang sama sudah ada. Silakan ganti nama file.';
    } else {
        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            $uploadMessage = 'File berhasil diunggah!';
            // Refresh daftar file
            $files = [];
            if ($handle = opendir($archiveDir)) {
                while (false !== ($entry = readdir($handle))) {
                    if ($entry != "." && $entry != ".." && is_file($archiveDir . $entry)) {
                        $files[] = $entry;
                    }
                }
                closedir($handle);
            }
            usort($files, function ($a, $b) use ($archiveDir) {
                return filemtime($archiveDir . $b) - filemtime($archiveDir . $a);
            });
        } else {
            $uploadMessage = 'Gagal mengunggah file.';
        }
    }
}

// Ambil daftar file
$files = [];
if ($handle = opendir($archiveDir)) {
    while (false !== ($entry = readdir($handle))) {
        if ($entry != "." && $entry != ".." && is_file($archiveDir . $entry)) {
            $files[] = $entry;
        }
    }
    closedir($handle);
}

// Urutkan file berdasarkan tanggal modifikasi (terbaru dulu)
usort($files, function ($a, $b) use ($archiveDir) {
    return filemtime($archiveDir . $b) - filemtime($archiveDir . $a);
});
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Arsip Dokumen</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="container">
        <header>
            <h1>Dashboard Arsip Dokumen</h1>
            <p>Akses semua dokumen dan arsip yang tersedia</p>
        </header>

        <!-- Upload Form -->
        <div class="upload-section">
            <h2>Unggah Dokumen Baru</h2>
            <form action="" method="post" enctype="multipart/form-data">
                <input type="file" name="document" id="document" required>
                <button type="submit" class="btn-upload">Unggah</button>
            </form>
            <?php if (!empty($uploadMessage)): ?>
                <p class="upload-message"><?php echo $uploadMessage; ?></p>
            <?php endif; ?>
        </div>

        <main>
            <?php if (empty($files)): ?>
                <div class="no-files">
                    <p>Belum ada dokumen yang diunggah.</p>
                    <p>Silakan unggah file menggunakan form di atas atau letakkan file di folder <strong>archives/</strong></p>
                </div>
            <?php else: ?>
                <div class="file-grid">
                    <?php foreach ($files as $file): ?>
                        <?php
                        $filePath = $archiveDir . $file;
                        $fileSize = formatFileSize(filesize($filePath));
                        $fileDate = date("d M Y H:i", filemtime($filePath));
                        $extension = getFileExtension($file);
                        $icon = getFileIcon($extension);
                        ?>
                        <div class="file-card">
                            <div class="file-icon"><?php echo $icon; ?></div>
                            <div class="file-info">
                                <h3><?php echo htmlspecialchars($file); ?></h3>
                                <p>Ukuran: <?php echo $fileSize; ?></p>
                                <p>Diubah: <?php echo $fileDate; ?></p>
                            </div>
                            <div class="file-actions">
                                <a href="<?php echo htmlspecialchars($filePath); ?>" download class="btn-download">Unduh</a>
                                <a href="<?php echo htmlspecialchars($filePath); ?>" target="_blank" class="btn-view">Lihat</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>

        <footer>
            <p>&copy; <?php echo date("Y"); ?> Dashboard Arsip Dokumen. Dibuat dengan PHP.</p>
        </footer>
    </div>
</body>

</html>