<?php
/**
 * FORM UPDATE EBOOK VIEW - BRAINERY INTEGRATED STUDY APP (DOSEN WORKSPACE)
 * 
 * Fitur:
 * - Session Authentication & Role Authorization (require_dosen).
 * - Menarik data detil E-Book berdasarkan id URL parameter.
 * - Memperbarui field input: judul_buku, mata_kuliah, dan deskripsi.
 * - Melakukan penggantian file PDF secara opsional (jika ada file baru yang diunggah).
 * - Menghapus file PDF lama pada server jika file diganti demi hemat penyimpanan.
 */

require_once "config.php";
require_once "auth_check.php";

// 1. Validasi Autentikasi & Hak Akses Dosen
require_dosen();

$error_msg = "";
$success_msg = "";

$user_name = $_SESSION['user_name'];

// Ambil ID e-book yang akan diedit dari URL $_GET
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header("Location: manage_ebook.php?status=error");
    exit();
}

// 2. Ambil data asli dari database & Pastikan milik dosen yang login
$dosen_id = (int)($_SESSION['id'] ?? $_SESSION['user_id']);
$id_safe = mysqli_real_escape_string($conn, $id);
$query_select = "SELECT * FROM ebooks WHERE id = $id_safe AND (dosen_id = $dosen_id OR dosen_id IS NULL)";
$result_select = mysqli_query($conn, $query_select);

if (!$result_select || mysqli_num_rows($result_select) === 0) {
    header("Location: manage_ebook.php?status=error");
    exit();
}

$ebook = mysqli_fetch_assoc($result_select);

// 3. Menangani pengiriman form pembaruan (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $judul_buku  = mysqli_real_escape_string($conn, trim($_POST['judul_buku'] ?? ''));
    $mata_kuliah = mysqli_real_escape_string($conn, trim($_POST['mata_kuliah'] ?? ''));
    $deskripsi   = mysqli_real_escape_string($conn, trim($_POST['deskripsi'] ?? ''));
    
    // Default memakai file PDF lama
    $file_pdf_path = $ebook['file_pdf'];
    $is_file_changed = false;
    $file_to_delete = "";

    // Validasi isian teks
    if (empty($judul_buku) || empty($mata_kuliah)) {
        $error_msg = "Judul Buku dan Mata Kuliah wajib diisi!";
    } else {
        // Cek jika dosen mengunggah file baru
        if (isset($_FILES['file_pdf']) && $_FILES['file_pdf']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['file_pdf']['tmp_name'];
            $name_original = basename($_FILES['file_pdf']['name']);
            $ext = strtolower(pathinfo($name_original, PATHINFO_EXTENSION));
            
            if ($ext === 'pdf') {
                $new_name = time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "", $name_original);
                $relative_filepath = "uploads/ebooks/" . $new_name;
                $destination = __DIR__ . "/" . $relative_filepath;
                
                if (move_uploaded_file($file_tmp, $destination)) {
                    // Tandai file lama untuk dihapus nanti jika update SQL sukses
                    $file_to_delete = __DIR__ . "/../" . $ebook['file_pdf'];
                    $file_pdf_path = $relative_filepath;
                    $is_file_changed = true;
                } else {
                    $error_msg = "Gagal mengunggah file PDF baru ke direktori server.";
                }
            } else {
                $error_msg = "Hanya file berformat PDF (.pdf) yang diperbolehkan!";
            }
        }

        // Jalankan perintah Update jika tidak ada error dari tahap sebelumnya (dosen_id dipertahankan / tidak diubah)
        if (empty($error_msg)) {
            $query_update = "UPDATE ebooks SET 
                             judul_ebook = '$judul_buku', 
                             mata_kuliah = '$mata_kuliah', 
                             deskripsi = '$deskripsi', 
                             file_pdf = '$file_pdf_path' 
                             WHERE id = $id_safe AND (dosen_id = $dosen_id OR dosen_id IS NULL)";
                             
            if (mysqli_query($conn, $query_update)) {
                // Jika file berhasil diubah, hapus file PDF yang lama agar efisien
                if ($is_file_changed && !empty($ebook['file_pdf'])) {
                    $old_file = __DIR__ . "/" . $ebook['file_pdf'];
                    if (file_exists($old_file) && is_file($old_file)) {
                        @unlink($old_file);
                    }
                }
                
                $success_msg = "Informasi E-Book berhasil diperbarui! Mengalihkan...";
                header("refresh:2;url=manage_ebook.php?status=edit_sukses");
            } else {
                // Jika query update SQL gagal, tapi file baru telanjur diupload, hapus file baru tersebut
                if ($is_file_changed) {
                    @unlink(__DIR__ . "/" . $relative_filepath);
                }
                $error_msg = "Gagal memperbarui informasi e-book di database: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit E-Book - Dosen Workspace</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8f9ff;
        }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
    </style>
</head>
<body class="bg-[#f8f9ff] text-slate-800">

    <!-- Layout Sidebar Kiri -->
    <aside class="fixed left-0 top-0 h-full w-64 border-r border-slate-100 bg-white shadow-[40px_0_40px_rgba(37,99,235,0.03)] z-50 flex flex-col py-6">
        <?php include "sidebar.php"; ?>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="ml-64 flex flex-col min-h-screen">

        <!-- Header Navigation Bar -->
        <header class="fixed top-0 right-0 h-16 px-8 flex justify-between items-center bg-white/80 backdrop-blur-md border-b border-slate-100 z-40 w-[calc(100%-16rem)]">
            <div class="flex items-center gap-2">
                <a class="flex items-center gap-2 text-slate-500 hover:text-[#004ac6] font-bold text-xs" href="manage_ebook.php">
                    <span class="material-symbols-outlined text-sm font-black">arrow_back</span>
                    <span>Kembali ke Manajemen E-Book</span>
                </a>
            </div>
            
            <div class="flex items-center gap-4">
                <span class="text-xs bg-[#004ac6]/10 text-[#004ac6] px-3 py-1.5 rounded-full font-extrabold capitalize">
                    Workspace: Dosen
                </span>
            </div>
        </header>

        <!-- Main Form Container -->
        <main class="pt-24 px-8 pb-12 flex-1 max-w-3xl w-full mx-auto">
            
            <div class="space-y-6">
                <div>
                    <h2 class="text-3xl font-black text-slate-900 tracking-tight leading-tight">Ubah Informasi E-Book</h2>
                    <p class="text-sm text-slate-500 font-medium mt-1">Gunakan formulir ini untuk mengubah detail informasi e-book atau mengganti file dokumen PDF terkait.</p>
                </div>

                <!-- Alert box hasil pembaruan -->
                <?php if ($error_msg !== ""): ?>
                    <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg shadow-sm">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-red-500">error</span>
                            <p class="text-sm text-red-700 font-bold"><?= htmlspecialchars($error_msg) ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($success_msg !== ""): ?>
                    <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-r-lg shadow-sm">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                            <p class="text-sm text-emerald-800 font-bold"><?= htmlspecialchars($success_msg) ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Form Card -->
                <form class="bg-white p-8 rounded-2xl border border-slate-100 shadow-[0_15px_30px_rgba(0,0,0,0.015)] space-y-6" 
                      method="POST" 
                      action="edit_ebook.php?id=<?= $id ?>" 
                      enctype="multipart/form-data">
                    
                    <!-- 1. Judul Buku -->
                    <div class="space-y-2 bg-transparent">
                        <label class="text-xs font-bold text-slate-700 tracking-wider uppercase block" for="judul_buku">Judul Buku</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-slate-400 text-xl">menu_book</span>
                            <input class="w-full pl-12 pr-4 py-3 bg-slate-50 border border-slate-200 focus:border-[#004ac6] rounded-xl font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-100 transition-all text-sm" 
                                   id="judul_buku" 
                                   name="judul_buku" 
                                   placeholder="Contoh: Pemrograman Sisi Server dengan PHP Native" 
                                   type="text" 
                                   required 
                                   value="<?= htmlspecialchars(isset($_POST['judul_buku']) ? $_POST['judul_buku'] : $ebook['judul_ebook']) ?>">
                        </div>
                    </div>

                    <!-- 2. Mata Kuliah -->
                    <div class="space-y-2 bg-transparent">
                        <label class="text-xs font-bold text-slate-700 tracking-wider uppercase block" for="mata_kuliah">Mata Kuliah</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-slate-400 text-xl">school</span>
                            <input class="w-full pl-12 pr-4 py-3 bg-slate-50 border border-slate-200 focus:border-[#004ac6] rounded-xl font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-100 transition-all text-sm" 
                                   id="mata_kuliah" 
                                   name="mata_kuliah" 
                                   placeholder="Contoh: Web Programming" 
                                   type="text" 
                                   required 
                                   value="<?= htmlspecialchars(isset($_POST['mata_kuliah']) ? $_POST['mata_kuliah'] : $ebook['mata_kuliah']) ?>">
                        </div>
                    </div>

                    <!-- 3. Deskripsi Singkat -->
                    <div class="space-y-2 bg-transparent">
                        <label class="text-xs font-bold text-slate-700 tracking-wider uppercase block" for="deskripsi">Deskripsi Singkat</label>
                        <textarea class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-[#004ac6] rounded-xl font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-100 transition-all text-sm min-h-[120px]" 
                                  id="deskripsi" 
                                  name="deskripsi" 
                                  placeholder="Tuliskan ulasan singkat mengenai bahasan ebook..."><?= htmlspecialchars(isset($_POST['deskripsi']) ? $_POST['deskripsi'] : $ebook['deskripsi']) ?></textarea>
                    </div>

                    <!-- Current file pointer information badge -->
                    <div class="bg-blue-50/50 p-4 border border-blue-50 rounded-xl flex items-center justify-between text-xs text-blue-800 font-semibold">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-base">picture_as_pdf</span>
                            <span>File PDF saat ini:</span>
                        </div>
                        <a href="<?= htmlspecialchars($ebook['file_pdf']) ?>" target="_blank" class="text-blue-600 hover:underline hover:text-blue-800">
                            <?= htmlspecialchars(basename($ebook['file_pdf'])) ?>
                        </a>
                    </div>

                    <!-- 4. PDF File Upload (Opsional) -->
                    <div class="space-y-2 bg-transparent">
                        <label class="text-xs font-bold text-slate-700 tracking-wider uppercase block">Ganti File PDF E-Book (Opsional / Biarkan Kosong Jika Tidak Diganti)</label>
                        <div class="border-2 border-dashed border-slate-200 hover:border-[#004ac6] transition-all rounded-2xl p-6 bg-slate-50/50 hover:bg-blue-50/10 flex flex-col items-center justify-center text-center cursor-pointer relative group">
                            <!-- Hidden input -->
                            <input class="absolute inset-0 opacity-0 cursor-pointer w-full h-full" 
                                   id="file_pdf" 
                                   name="file_pdf" 
                                   type="file" 
                                   accept=".pdf" 
                                   onchange="handleFilenameDisplay(this)">
                            
                            <span id="upload-icon" class="material-symbols-outlined text-4xl text-slate-355 group-hover:text-[#004ac6] transition-all mb-2">upload_file</span>
                            <p id="upload-label" class="text-xs text-slate-500 font-semibold group-hover:text-[#004ac6] transition-all">Seret file baru ke sini atau klik untuk mengganti PDF</p>
                            <p class="text-[10px] text-slate-400 font-medium mt-1">Biarkan kosong jika tetap ingin menggunakan dokumen e-book lama Anda</p>
                        </div>
                    </div>

                    <!-- Submit / Button Action -->
                    <div class="pt-4 flex gap-4 bg-transparent">
                        <button type="submit" 
                                class="flex-1 py-3.5 bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-sm rounded-xl shadow-md shadow-blue-600/15 transition-all select-none flex items-center justify-center gap-2 active:scale-[0.98] cursor-pointer">
                            <span class="material-symbols-outlined text-lg">save</span>
                            <span>Simpan Perubahan</span>
                        </button>
                        <a href="manage_ebook.php" 
                           class="px-6 py-3.5 bg-slate-100 hover:bg-slate-200 text-slate-600 font-extrabold text-sm rounded-xl transition-all flex items-center justify-center font-semibold text-center select-none">
                            <span>Batal</span>
                        </a>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <!-- Client-side Javascript helper -->
    <script>
        function handleFilenameDisplay(input) {
            const label = document.getElementById('upload-label');
            const icon = document.getElementById('upload-icon');
            if (input.files && input.files[0]) {
                const file = input.files[0];
                label.innerHTML = "File baru terpilih: <span class='text-blue-600 font-extrabold'>" + file.name + "</span> (" + (file.size / (1024 * 1024)).toFixed(2) + " MB)";
                icon.innerHTML = "check_circle";
                icon.className = "material-symbols-outlined text-4xl text-emerald-500 mb-2";
            }
        }
    </script>
</body>
</html>