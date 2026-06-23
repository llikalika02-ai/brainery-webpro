<?php
/**
 * MAHASISWA NOTES MODULE - BRAINERY INTEGRATED STUDY APP
 * 
 * Fitur:
 * - Session Authentication & Role Authorization (Hanya Mahasiswa).
 * - Menampilkan Statistik Catatan: Total Catatan.
 * - Kelola Data Catatan (CRUD) lengkap: Tambah, Edit, Hapus.
 * - Modal interaktif untuk Tambah dan Edit Catatan dengan desain premium.
 * - Client-side live search filter untuk pencarian cepat.
 * 
 * Mata Kuliah: Web Programming
 */

// Sisipkan konfigurasi database & auth guard helper
require_once "config.php";
require_once "auth_check.php";

// 1. Validasi Autentikasi Mahasiswa
require_mahasiswa();

// Ambil info data mahasiswa dari Session
$user_id       = $_SESSION['user_id'];
$user_name     = $_SESSION['user_name'];
$user_role     = $_SESSION['user_role'];
$user_jurusan  = $_SESSION['user_jurusan'];
$user_semester = $_SESSION['user_semester'];

$error_msg = '';
$success_msg = '';

// 2. Menangani Aksi GET/POST (CRUD)
// A. HAPUS CATATAN
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $note_id = intval($_GET['id']);
    
    // Validasi kepemilikan catatan
    $check_owner = mysqli_query($conn, "SELECT id FROM notes WHERE id = $note_id AND user_id = $user_id");
    if (mysqli_num_rows($check_owner) > 0) {
        $delete_query = mysqli_query($conn, "DELETE FROM notes WHERE id = $note_id");
        if ($delete_query) {
            header("Location: notes.php?status=hapus_sukses");
            exit;
        } else {
            $error_msg = "Gagal menghapus catatan!";
        }
    } else {
        $error_msg = "Akses ditolak atau catatan tidak ditemukan.";
    }
}

// B. TAMBAH CATATAN (FORM SUBMISSION)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type']) && $_POST['action_type'] == 'add') {
    $judul       = trim($_POST['judul']);
    $isi_catatan = trim($_POST['isi_catatan']);
    $video_id    = isset($_POST['video_id']) && $_POST['video_id'] !== '' ? intval($_POST['video_id']) : 'NULL';
    $ebook_id    = isset($_POST['ebook_id']) && $_POST['ebook_id'] !== '' ? intval($_POST['ebook_id']) : 'NULL';
    
    if ($judul === '' || $isi_catatan === '') {
        $error_msg = "Semua input form wajib diisi!";
    } else {
        $judul_safe = mysqli_real_escape_string($conn, $judul);
        $isi_safe   = mysqli_real_escape_string($conn, $isi_catatan);
        
        $insert_query = "INSERT INTO notes (user_id, video_id, ebook_id, judul, isi_catatan) VALUES ($user_id, $video_id, $ebook_id, '$judul_safe', '$isi_safe')";
        
        if (mysqli_query($conn, $insert_query)) {
            header("Location: notes.php?status=tambah_sukses");
            exit;
        } else {
            $error_msg = "Gagal menyimpan catatan baru!";
        }
    }
}

// C. EDIT CATATAN (FORM SUBMISSION)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type']) && $_POST['action_type'] == 'edit') {
    $note_id     = intval($_POST['note_id']);
    $judul       = trim($_POST['judul']);
    $isi_catatan = trim($_POST['isi_catatan']);
    $video_id    = isset($_POST['video_id']) && $_POST['video_id'] !== '' ? intval($_POST['video_id']) : 'NULL';
    $ebook_id    = isset($_POST['ebook_id']) && $_POST['ebook_id'] !== '' ? intval($_POST['ebook_id']) : 'NULL';
    
    // Validasi kepemilikan catatan
    $check_owner = mysqli_query($conn, "SELECT id FROM notes WHERE id = $note_id AND user_id = $user_id");
    if (mysqli_num_rows($check_owner) > 0) {
        if ($judul === '' || $isi_catatan === '') {
            $error_msg = "Semua input form wajib diisi!";
        } else {
            $judul_safe = mysqli_real_escape_string($conn, $judul);
            $isi_safe   = mysqli_real_escape_string($conn, $isi_catatan);
            
            $update_query = "UPDATE notes SET judul = '$judul_safe', isi_catatan = '$isi_safe', video_id = $video_id, ebook_id = $ebook_id WHERE id = $note_id";
            
            if (mysqli_query($conn, $update_query)) {
                header("Location: notes.php?status=edit_sukses");
                exit;
            } else {
                $error_msg = "Gagal memperbarui catatan!";
            }
        }
    } else {
        $error_msg = "Akses ditolak atau catatan tidak ditemukan.";
    }
}

// 3. Ambil data catatan & statistik
$count_notes = mysqli_query($conn, "SELECT COUNT(*) as total FROM notes WHERE user_id = $user_id");
$total_catatan = mysqli_fetch_assoc($count_notes)['total'];

$sql_notes = "SELECT n.*, v.judul_video, e.judul_ebook 
              FROM notes n 
              LEFT JOIN videos v ON n.video_id = v.id 
              LEFT JOIN ebooks e ON n.ebook_id = e.id 
              WHERE n.user_id = $user_id 
              ORDER BY n.created_at DESC";
$result_notes = mysqli_query($conn, $sql_notes);

// Query videos & ebooks for connection selectors
$q_videos_select = mysqli_query($conn, "SELECT id, judul_video FROM videos ORDER BY judul_video ASC");
$q_ebooks_select = mysqli_query($conn, "SELECT id, judul_ebook FROM ebooks ORDER BY judul_ebook ASC");
$videos_list = [];
$ebooks_list = [];
if ($q_videos_select) {
    while ($row = mysqli_fetch_assoc($q_videos_select)) {
        $videos_list[] = $row;
    }
}
if ($q_ebooks_select) {
    while ($row = mysqli_fetch_assoc($q_ebooks_select)) {
        $ebooks_list[] = $row;
    }
}

// Helper Formatter Tanggal
function format_note_date($date_str) {
    $timestamp = strtotime($date_str);
    $months = [
        'Jan' => 'Jan', 'Feb' => 'Feb', 'Mar' => 'Mar', 'Apr' => 'Apr',
        'May' => 'Mei', 'Jun' => 'Jun', 'Jul' => 'Jul', 'Aug' => 'Agu',
        'Sep' => 'Sep', 'Oct' => 'Okt', 'Nov' => 'Nov', 'Dec' => 'Des'
    ];
    $m_eng = date('M', $timestamp);
    $m_indo = $months[$m_eng] ?? $m_eng;
    return date('d', $timestamp) . ' ' . $m_indo . ' ' . date('Y H:i', $timestamp);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notes - Brainery</title>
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
<body id="notes-page-body" class="bg-[#f8f9ff] text-slate-800">

    <!-- 1. FLOATING LEFT SIDEBAR -->
    <aside id="notes-sidebar-aside" class="fixed left-0 top-0 h-full w-64 border-r border-slate-100 bg-white shadow-[40px_0_40px_rgba(37,99,235,0.03)] z-50 flex flex-col py-6">
        <?php include "sidebar.php"; ?>
    </aside>

    <!-- Main Section Container (Offset margin-left 64 untuk Sidebar) -->
    <div id="notes-main-container" class="ml-64 flex flex-col min-h-screen">

        <!-- 2. TOP HEADER BAR -->
        <header id="notes-header-bar" class="fixed top-0 right-0 h-16 px-8 flex justify-between items-center bg-white/80 backdrop-blur-md border-b border-slate-100 z-40 w-[calc(100%-16rem)]">
            <div class="flex items-center gap-2 bg-transparent">
                <span class="text-xs bg-blue-50 text-[#004ac6] px-3 py-1.5 rounded-full font-extrabold capitalize">
                    Role: <?= htmlspecialchars($user_role) ?>
                </span>
            </div>
            
            <div class="flex items-center gap-6">
                <!-- Notifications mock -->
                <button class="relative text-slate-500 hover:text-[#004ac6] transition-colors bg-transparent border-0 cursor-pointer">
                    <span class="material-symbols-outlined">notifications</span>
                    <span class="absolute top-[2px] right-[2px] w-2 h-2 bg-red-500 rounded-full border-2 border-white"></span>
                </button>
                <div class="h-8 w-[1px] bg-slate-100"></div>
                
                <!-- Info Status User -->
                <div class="flex items-center gap-3">
                    <div class="text-right">
                        <p id="usr-p-name" class="text-xs font-bold text-slate-900 leading-none"><?= htmlspecialchars($user_name) ?></p>
                        <p id="usr-p-info" class="text-[10px] text-slate-400 font-bold mt-1 leading-none"><?= htmlspecialchars($user_jurusan) ?> • Smt <?= $user_semester ?></p>
                    </div>
                    <img id="usr-img-avatar" alt="User Avatar" class="w-10 h-10 rounded-full object-cover border-2 border-[#004ac6]/10" src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100&q=80">
                </div>
            </div>
        </header>

        <!-- 3. MAIN CONTENT AREA -->
        <main id="notes-main-content" class="pt-24 px-8 pb-12 flex-1 max-w-7xl w-full mx-auto space-y-6">
            
            <!-- Alert Banner feedback -->
            <?php if (isset($_GET['status'])): ?>
                <?php if ($_GET['status'] == 'tambah_sukses'): ?>
                    <div id="alert-ins" class="bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-r-xl shadow-sm mb-4">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                            <p class="text-sm text-emerald-800 font-bold">Catatan berhasil ditambahkan ke pustaka belajar Anda!</p>
                        </div>
                    </div>
                <?php elseif ($_GET['status'] == 'edit_sukses'): ?>
                    <div id="alert-upd" class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded-r-xl shadow-sm mb-4">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[#004ac6]">edit_document</span>
                            <p class="text-sm text-blue-800 font-bold">Catatan Anda berhasil diperbarui!</p>
                        </div>
                    </div>
                <?php elseif ($_GET['status'] == 'hapus_sukses'): ?>
                    <div id="alert-del" class="bg-amber-50 border-l-4 border-amber-500 p-4 rounded-r-xl shadow-sm mb-4">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-amber-600">delete_sweep</span>
                            <p class="text-sm text-amber-800 font-bold">Catatan berhasil dihapus selamanya.</p>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($error_msg !== ''): ?>
                <div id="alert-err" class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-xl shadow-sm mb-4">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-red-600">warning</span>
                        <p class="text-sm text-red-800 font-bold"><?= htmlspecialchars($error_msg) ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Page Title Block -->
            <div id="title-wrapper-notes" class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <p id="notes-mgt-lbl" class="text-xs font-black text-[#004ac6] uppercase tracking-widest leading-none mb-1">KULIAH & BELAJAR</p>
                    <h1 id="notes-mgt-title" class="text-3xl font-black text-slate-800 tracking-tight">Catatan Saya</h1>
                </div>
                <!-- Tombol Tambah Catatan di Kanan Atas -->
                <button onclick="openAddModal()" class="flex items-center gap-2 px-5 py-3 rounded-2xl bg-[#004ac6] hover:bg-blue-700 text-white font-extrabold text-sm transition-all shadow-[0_10px_20px_rgba(37,99,235,0.15)] hover:shadow-lg cursor-pointer max-w-fit">
                    <span class="material-symbols-outlined font-black">note_add</span>
                    <span>Tambah Catatan</span>
                </button>
            </div>

            <!-- 4. STATISTIC CARDS & SEARCH FILTERS -->
            <div id="stats-search-row" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Card: Total Catatan -->
                <div id="stat-card" class="bg-white rounded-2xl border border-blue-50 p-5 flex items-center gap-5 shadow-[4px_12px_30px_rgba(37,99,235,0.02)]">
                    <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shadow-inner shrink-0">
                        <span class="material-symbols-outlined font-black text-2xl">sticky_note_2</span>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-400 uppercase tracking-widest leading-none mb-1">Total Catatan</p>
                        <p class="text-2xl font-black text-slate-800"><?= $total_catatan ?> <span class="text-sm font-bold text-slate-400">Berkas</span></p>
                    </div>
                </div>

                <!-- Input Search bar span-2 -->
                <div class="md:col-span-2 bg-white rounded-2xl border border-slate-100 px-5 py-4 flex items-center gap-3 shadow-[4px_12px_30px_rgba(37,99,235,0.01)]">
                    <span class="material-symbols-outlined text-slate-400">search</span>
                    <input id="note-search-input" oninput="filterNotes()" type="text" placeholder="Ketik kata kunci untuk mencari judul atau isi catatan kuliah Anda..." class="w-full text-sm font-medium text-slate-600 bg-transparent focus:outline-none placeholder-slate-400">
                </div>
            </div>

            <!-- NOTES LIST CONTAINER -->
            <div id="notes-cards-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 pt-4">
                <?php if (mysqli_num_rows($result_notes) == 0): ?>
                    <!-- Empty State -->
                    <div id="empty-st-wrapper" class="col-span-full bg-white rounded-2xl border border-slate-100 p-12 text-center shadow-sm">
                        <div class="w-20 h-20 rounded-full bg-slate-50 text-slate-300 flex items-center justify-center mx-auto mb-4">
                            <span class="material-symbols-outlined font-black text-4xl">drafts</span>
                        </div>
                        <h3 class="text-lg font-extrabold text-slate-700">Belum Ada Catatan</h3>
                        <p class="text-sm text-slate-400 mt-1 max-w-md mx-auto">Gunakan catatan belajar Anda untuk mengarsipkan penjelasan dosen, ringkasan bab, rumus, atau konsep penting.</p>
                        <button onclick="openAddModal()" class="mt-5 inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-[#004ac6] text-[#004ac6] hover:bg-blue-50 font-bold text-sm bg-transparent cursor-pointer transition-all">
                            <span class="material-symbols-outlined text-md font-bold">add</span>
                            <span>Mulai Catatan Pertama</span>
                        </button>
                    </div>
                <?php else: ?>
                    <?php while ($note = mysqli_fetch_assoc($result_notes)): ?>
                        <!-- Note Card -->
                        <div id="note-card-<?= $note['id'] ?>" class="note-card-item bg-white rounded-2xl border border-slate-100 p-6 flex flex-col justify-between hover:border-blue-300 hover:shadow-[0_12px_24px_rgba(148,163,184,0.08)] transition-all duration-300 min-h-[17rem] h-auto">
                            
                            <div class="space-y-2 flex-1">
                                <!-- Title -->
                                <h3 id="note-title-<?= $note['id'] ?>" class="text-lg font-extrabold text-slate-800 tracking-tight line-clamp-1 leading-snug hover:text-[#004ac6] cursor-pointer" onclick="openViewModal(`<?= htmlspecialchars(addslashes($note['judul'])) ?>`, `<?= htmlspecialchars(addslashes($note['isi_catatan'])) ?>`, '<?= format_note_date($note['created_at']) ?>', `<?= htmlspecialchars(addslashes($note['judul_video'] ?? '')) ?>`, `<?= htmlspecialchars(addslashes($note['judul_ebook'] ?? '')) ?>`)" title="Klik untuk membaca penuh">
                                    <?= htmlspecialchars($note['judul']) ?>
                                </h3>
                                
                                <!-- Badges for Linked Resources -->
                                <?php if (!empty($note['judul_video']) || !empty($note['judul_ebook'])): ?>
                                    <div class="flex flex-wrap gap-1.5 pt-1 pb-1">
                                        <?php if (!empty($note['judul_video'])): ?>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-600 text-[10px] font-extrabold border border-blue-100" title="Video: <?= htmlspecialchars($note['judul_video']) ?>">
                                                <span class="material-symbols-outlined text-[12px] font-bold">movie</span>
                                                <span class="truncate max-w-[130px]"><?= htmlspecialchars($note['judul_video']) ?></span>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($note['judul_ebook'])): ?>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-600 text-[10px] font-extrabold border border-amber-100" title="E-Book: <?= htmlspecialchars($note['judul_ebook']) ?>">
                                                <span class="material-symbols-outlined text-[12px] font-bold">menu_book</span>
                                                <span class="truncate max-w-[130px]"><?= htmlspecialchars($note['judul_ebook']) ?></span>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Excerpt / Preview text -->
                                <p id="note-excerpt-<?= $note['id'] ?>" class="note-card-body-text text-sm text-slate-500 font-medium leading-relaxed line-clamp-4 whitespace-pre-wrap break-words">
                                    <?= htmlspecialchars($note['isi_catatan']) ?>
                                </p>
                            </div>

                            <!-- Bottom Meta and Actions -->
                            <div class="pt-4 border-t border-slate-50 mt-4 flex items-center justify-between text-xs text-slate-400 font-bold">
                                <div class="flex items-center gap-1.5 transition-colors hover:text-slate-600">
                                    <span class="material-symbols-outlined text-[15px] text-slate-300 font-extrabold">calendar_today</span>
                                    <span><?= format_note_date($note['created_at']) ?></span>
                                </div>
                                
                                <!-- Edit & Delete Button wrappers -->
                                <div class="flex items-center gap-1">
                                    <!-- Edit Trigger -->
                                    <button onclick="openEditModal(<?= $note['id'] ?>, `<?= htmlspecialchars(addslashes($note['judul'])) ?>`, `<?= htmlspecialchars(addslashes($note['isi_catatan'])) ?>`, '<?= $note['video_id'] ?? '' ?>', '<?= $note['ebook_id'] ?? '' ?>')" class="p-2 text-slate-400 hover:text-[#004ac6] hover:bg-blue-50 rounded-lg transition-all" title="Ubah Catatan">
                                        <span class="material-symbols-outlined text-lg">edit</span>
                                    </button>

                                    <!-- Delete Trigger -->
                                    <button onclick="confirmDelete(<?= $note['id'] ?>)" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition-all" title="Hapus Catatan">
                                        <span class="material-symbols-outlined text-lg">delete</span>
                                    </button>
                                </div>
                            </div>

                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>

            <!-- Dashed Add Button at Very Bottom for ease of use -->
            <?php if (mysqli_num_rows($result_notes) > 0): ?>
                <button onclick="openAddModal()" class="w-full flex flex-col items-center justify-center p-6 border-2 border-dashed border-slate-200 hover:border-[#004ac6] bg-slate-50/30 hover:bg-blue-50/20 rounded-2xl transition-all duration-300 gap-2 text-slate-400 hover:text-[#004ac6] cursor-pointer">
                    <span class="material-symbols-outlined text-2xl font-black bg-white w-10 h-10 rounded-full flex items-center justify-center shadow-sm text-slate-400 group-hover:text-[#004ac6]">add</span>
                    <span class="text-sm font-bold tracking-tight">Klik untuk menambahkan catatan belajar baru...</span>
                </button>
            <?php endif; ?>
            
        </main>
    </div>

    <!-- ================== MODAL: DETAIL / BACA CATATAN ================== -->
    <div id="viewModal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center hidden opacity-0 transition-all duration-300">
        <div id="viewModalContent" class="bg-white rounded-2xl shadow-xl border border-slate-100 w-full max-w-2xl overflow-hidden transform scale-95 transition-transform duration-300 m-4 flex flex-col max-h-[85vh]">
            <!-- Header -->
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2 text-[#004ac6]">
                    <span class="material-symbols-outlined font-black text-amber-500">sticky_note_2</span>
                    <h3 id="view_note_title" class="text-lg font-black text-slate-800 line-clamp-1">Detail Catatan</h3>
                </div>
                <button onclick="closeViewModal()" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors bg-transparent border-0 cursor-pointer">
                    <span class="material-symbols-outlined text-xl font-bold">close</span>
                </button>
            </div>
            <!-- Body -->
            <div class="p-6 overflow-y-auto space-y-4 flex-1">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100 text-xs text-slate-400 font-extrabold">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[15px] text-slate-300 font-extrabold">calendar_today</span>
                        <span>Waktu pembuatan: <span id="view_note_time"></span></span>
                    </div>
                </div>
                
                <!-- Connections Badge inside view modal -->
                <div id="view_note_connections_wrapper" class="hidden flex flex-wrap gap-2 pb-3 border-b border-slate-100">
                    <span class="text-xs font-black text-slate-400 uppercase tracking-wider block w-full">Koneksi Materi:</span>
                    <div id="view_note_connections" class="flex flex-wrap gap-2"></div>
                </div>

                <div id="view_note_body" class="text-sm text-slate-600 leading-relaxed font-medium whitespace-pre-wrap break-words">
                </div>
            </div>
            <!-- Footer -->
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end">
                <button onclick="closeViewModal()" class="px-5 py-2 rounded-xl bg-[#004ac6] hover:bg-blue-700 text-white font-bold text-sm transition-all cursor-pointer">Tutup Bacaan</button>
            </div>
        </div>
    </div>


    <!-- ================== MODAL: TAMBAH CATATAN BARU ================== -->
    <div id="addModal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center hidden opacity-0 transition-all duration-300">
        <div id="addModalContent" class="bg-white rounded-2xl shadow-xl border border-slate-100 w-full max-w-lg overflow-hidden transform scale-95 transition-transform duration-300 m-4 flex flex-col">
            <!-- Modal Header -->
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2 text-[#004ac6]">
                    <span class="material-symbols-outlined font-black">draw</span>
                    <h3 class="text-lg font-black text-slate-800">Tulis Catatan Baru</h3>
                </div>
                <button onclick="closeAddModal()" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors bg-transparent border-0 cursor-pointer">
                    <span class="material-symbols-outlined text-xl font-bold">close</span>
                </button>
            </div>

            <!-- Modal Form -->
            <form action="notes.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action_type" value="add">

                <!-- Judul Catatan -->
                <div class="space-y-1">
                    <label class="block text-xs font-black text-slate-400 uppercase tracking-wider">JUDUL / TOPIK CATATAN</label>
                    <input type="text" name="judul" placeholder="Contoh: Ringkasan Kuliah Web Security, Pertemuan 5" required class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-extrabold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#004ac6]/10 focus:border-[#004ac6] bg-slate-50/50">
                </div>

                <!-- Hubungkan dengan Video / Ebook (Flexible Row) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider">HUBUNGKAN KE VIDEO MATERI</label>
                        <select name="video_id" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold text-slate-600 focus:outline-none focus:ring-2 focus:ring-[#004ac6]/10 focus:border-[#004ac6] bg-slate-50/50">
                            <option value="">-- Tanpa Hubungan --</option>
                            <?php foreach ($videos_list as $vid): ?>
                                <option value="<?= $vid['id'] ?>"><?= htmlspecialchars($vid['judul_video']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider">HUBUNGKAN KE E-BOOK SAYA</label>
                        <select name="ebook_id" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold text-slate-600 focus:outline-none focus:ring-2 focus:ring-[#004ac6]/10 focus:border-[#004ac6] bg-slate-50/50">
                            <option value="">-- Tanpa Hubungan --</option>
                            <?php foreach ($ebooks_list as $ebk): ?>
                                <option value="<?= $ebk['id'] ?>"><?= htmlspecialchars($ebk['judul_ebook']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Isi Catatan -->
                <div class="space-y-1">
                    <label class="block text-xs font-black text-slate-400 uppercase tracking-wider">ISI MATERI CATATAN</label>
                    <textarea name="isi_catatan" placeholder="Tulis rincian catatan Anda secara mendalam di sini..." required rows="6" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-600 focus:outline-none focus:ring-2 focus:ring-[#004ac6]/10 focus:border-[#004ac6] bg-slate-50/50 resize-y"></textarea>
                </div>

                <!-- Form Submit Buttons -->
                <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                    <button type="button" onclick="closeAddModal()" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-50 text-sm font-bold transition-all bg-transparent cursor-pointer">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#004ac6] hover:bg-blue-700 text-white text-sm font-extrabold hover:shadow-lg transition-all cursor-pointer">Simpan Catatan</button>
                </div>
            </form>
        </div>
    </div>


    <!-- ================== MODAL: EDIT CATATAN EXISTING ================== -->
    <div id="editModal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 flex items-center justify-center hidden opacity-0 transition-all duration-300">
        <div id="editModalContent" class="bg-white rounded-2xl shadow-xl border border-slate-100 w-full max-w-lg overflow-hidden transform scale-95 transition-transform duration-300 m-4 flex flex-col">
            <!-- Modal Header -->
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2 text-[#004ac6]">
                    <span class="material-symbols-outlined font-black">edit_note</span>
                    <h3 class="text-lg font-black text-slate-800">Ubah Catatan</h3>
                </div>
                <button onclick="closeEditModal()" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors bg-transparent border-0 cursor-pointer">
                    <span class="material-symbols-outlined text-xl font-bold">close</span>
                </button>
            </div>

            <!-- Modal Form -->
            <form action="notes.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action_type" value="edit">
                <input type="hidden" name="note_id" id="edit_note_id">

                <!-- Judul Catatan -->
                <div class="space-y-1">
                    <label class="block text-xs font-black text-slate-400 uppercase tracking-wider">JUDUL / TOPIK CATATAN</label>
                    <input type="text" name="judul" id="edit_judul" required class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-extrabold text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#004ac6]/10 focus:border-[#004ac6] bg-slate-50/50">
                </div>

                <!-- Hubungkan dengan Video / Ebook (Flexible Row) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider">HUBUNGKAN KE VIDEO MATERI</label>
                        <select name="video_id" id="edit_video_id" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold text-slate-600 focus:outline-none focus:ring-2 focus:ring-[#004ac6]/10 focus:border-[#004ac6] bg-slate-50/50">
                            <option value="">-- Tanpa Hubungan --</option>
                            <?php foreach ($videos_list as $vid): ?>
                                <option value="<?= $vid['id'] ?>"><?= htmlspecialchars($vid['judul_video']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider">HUBUNGKAN KE E-BOOK SAYA</label>
                        <select name="ebook_id" id="edit_ebook_id" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold text-slate-600 focus:outline-none focus:ring-2 focus:ring-[#004ac6]/10 focus:border-[#004ac6] bg-slate-50/50">
                            <option value="">-- Tanpa Hubungan --</option>
                            <?php foreach ($ebooks_list as $ebk): ?>
                                <option value="<?= $ebk['id'] ?>"><?= htmlspecialchars($ebk['judul_ebook']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Isi Catatan -->
                <div class="space-y-1">
                    <label class="block text-xs font-black text-slate-400 uppercase tracking-wider">ISI MATERI CATATAN</label>
                    <textarea name="isi_catatan" id="edit_isi_catatan" required rows="6" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-600 focus:outline-none focus:ring-2 focus:ring-[#004ac6]/10 focus:border-[#004ac6] bg-slate-50/50 resize-y"></textarea>
                </div>

                <!-- Form Submit Buttons -->
                <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                    <button type="button" onclick="closeEditModal()" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-50 text-sm font-bold transition-all bg-transparent cursor-pointer">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#004ac6] hover:bg-blue-700 text-white text-sm font-extrabold hover:shadow-lg transition-all cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>


    <!-- JAVASCRIPT LOGIC -->
    <script>
        // Modal State Elements
        const addModal = document.getElementById('addModal');
        const addModalContent = document.getElementById('addModalContent');
        const editModal = document.getElementById('editModal');
        const editModalContent = document.getElementById('editModalContent');
        const viewModal = document.getElementById('viewModal');
        const viewModalContent = document.getElementById('viewModalContent');

        // open add modal
        function openAddModal() {
            addModal.classList.remove('hidden');
            setTimeout(() => {
                addModal.classList.remove('opacity-0');
                addModalContent.classList.remove('scale-95');
                addModalContent.classList.add('scale-100');
            }, 50);
        }

        // close add modal
        function closeAddModal() {
            addModal.classList.add('opacity-0');
            addModalContent.classList.remove('scale-100');
            addModalContent.classList.add('scale-95');
            setTimeout(() => {
                addModal.classList.add('hidden');
            }, 300);
        }

        // open edit modal
        function openEditModal(id, judul, isi, video_id, ebook_id) {
            document.getElementById('edit_note_id').value = id;
            document.getElementById('edit_judul').value = judul;
            document.getElementById('edit_isi_catatan').value = isi;
            document.getElementById('edit_video_id').value = video_id || '';
            document.getElementById('edit_ebook_id').value = ebook_id || '';

            editModal.classList.remove('hidden');
            setTimeout(() => {
                editModal.classList.remove('opacity-0');
                editModalContent.classList.remove('scale-95');
                editModalContent.classList.add('scale-100');
            }, 50);
        }

        // close edit modal
        function closeEditModal() {
            editModal.classList.add('opacity-0');
            editModalContent.classList.remove('scale-100');
            editModalContent.classList.add('scale-95');
            setTimeout(() => {
                editModal.classList.add('hidden');
            }, 300);
        }

        // open view modal
        function openViewModal(judul, isi, waktu, video_title, ebook_title) {
            document.getElementById('view_note_title').textContent = judul;
            document.getElementById('view_note_body').textContent = isi;
            document.getElementById('view_note_time').textContent = waktu;

            const connectionsEl = document.getElementById('view_note_connections');
            const wrapperEl = document.getElementById('view_note_connections_wrapper');
            connectionsEl.innerHTML = '';
            
            if (video_title || ebook_title) {
                wrapperEl.classList.remove('hidden');
                if (video_title) {
                    connectionsEl.innerHTML += `
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-blue-50 text-blue-600 text-xs font-bold border border-blue-105">
                            <span class="material-symbols-outlined text-sm">movie</span>
                            <span>Video: ${video_title}</span>
                        </span>
                    `;
                }
                if (ebook_title) {
                    connectionsEl.innerHTML += `
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-amber-50 text-amber-600 text-xs font-bold border border-amber-105">
                            <span class="material-symbols-outlined text-sm">menu_book</span>
                            <span>E-Book: ${ebook_title}</span>
                        </span>
                    `;
                }
            } else {
                wrapperEl.classList.add('hidden');
            }

            viewModal.classList.remove('hidden');
            setTimeout(() => {
                viewModal.classList.remove('opacity-0');
                viewModalContent.classList.remove('scale-95');
                viewModalContent.classList.add('scale-100');
            }, 50);
        }

        // close view modal
        function closeViewModal() {
            viewModal.classList.add('opacity-0');
            viewModalContent.classList.remove('scale-100');
            viewModalContent.classList.add('scale-95');
            setTimeout(() => {
                viewModal.classList.add('hidden');
            }, 300);
        }

        // delete confirmation
        function confirmDelete(id) {
            if (confirm("Apakah Anda yakin ingin menghapus catatan kuliah ini selamanya?")) {
                window.location.href = `notes.php?action=delete&id=${id}`;
            }
        }

        // real-time client filter
        function filterNotes() {
            const query = document.getElementById('note-search-input').value.toLowerCase().trim();
            const cards = document.querySelectorAll('.note-card-item');

            cards.forEach(card => {
                const titleText = card.querySelector('h3').textContent.toLowerCase();
                const bodyText = card.querySelector('.note-card-body-text').textContent.toLowerCase();

                if (titleText.includes(query) || bodyText.includes(query)) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // auto-close alert feedback banners
        setTimeout(() => {
            const listAlerts = ['alert-ins', 'alert-upd', 'alert-del', 'alert-err'];
            listAlerts.forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.style.transition = 'opacity 0.6s ease';
                    el.style.opacity = '0';
                    setTimeout(() => el.remove(), 600);
                }
            });
        }, 4000);
    </script>
</body>
</html>