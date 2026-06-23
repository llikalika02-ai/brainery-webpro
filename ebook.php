<?php
/**
 * EBOOK VIEW - BRAINERY INTEGRATED STUDY APP
 * 
 * Fitur:
 * - Session Authentication pelindung (check_login & require_mahasiswa).
 * - Menampilkan daftar buku digital (Ebook) di platform.
 * - Fitur pencarian kata kunci berdasarkan judul buku.
 * - Fitur penyaringan dinamis berdasarkan mata kuliah.
 * - Modal PDF Viewer elegan untuk membaca e-book di dalam aplikasi tanpa perlu didownload.
 * - Mahasiswa hanya memiliki hak Read-Only (READ).
 */

require_once "config.php";
require_once "auth_check.php";

// 1. Amankan halaman agar hanya dapat diakses oleh Mahasiswa
require_mahasiswa();

$user_name     = $_SESSION['user_name'];
$user_role     = $_SESSION['user_role'];
$user_jurusan  = $_SESSION['user_jurusan'];
$user_semester = $_SESSION['user_semester'];

// 2. Tangkap filter pencarian dari URL GET parameters
$search_val = isset($_GET['search']) ? trim($_GET['search']) : '';
$matkul_val = isset($_GET['matkul']) ? trim($_GET['matkul']) : '';

// Bangun query SQL dinamis
$where_clauses = [];

if ($search_val !== '') {
    $search_safe = mysqli_real_escape_string($conn, $search_val);
    $where_clauses[] = "judul_ebook LIKE '%$search_safe%'";
}

if ($matkul_val !== '') {
    $matkul_safe = mysqli_real_escape_string($conn, $matkul_val);
    $where_clauses[] = "mata_kuliah = '$matkul_safe'";
}

$sql_fetch = "SELECT * FROM ebooks";
if (!empty($where_clauses)) {
    $sql_fetch .= " WHERE " . implode(" AND ", $where_clauses);
}
$sql_fetch .= " ORDER BY id DESC";

$result_ebooks = mysqli_query($conn, $sql_fetch);

// Ambil semua daftar mata kuliah unik dari tabel ebooks untuk pengisian dropdown filter
$query_all_matkul = mysqli_query($conn, "SELECT DISTINCT mata_kuliah FROM ebooks ORDER BY mata_kuliah ASC");

// Helper function untuk generate cover ebook mockup otomatis dan elegan
function get_ebook_cover($title) {
    $hash = abs(crc32($title));
    $covers = [
        "https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=400&q=80", // modern book
        "https://images.unsplash.com/photo-1512820790803-83ca734da794?w=400&q=80", // library book
        "https://images.unsplash.com/photo-1516979187457-637abb4f9353?w=400&q=80", // education papers
        "https://images.unsplash.com/photo-1532012197267-da84d127e765?w=400&q=80", // pages open
        "https://images.unsplash.com/photo-1497633762265-9d179a990aa6?w=400&q=80", // colorful books
        "https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?w=400&q=80"  // notebook desks
    ];
    return $covers[$hash % count($covers)];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Book Perpustakaan Digital - Brainery</title>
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

    <!-- 1. Floating LEFT SIDEBAR -->
    <aside class="fixed left-0 top-0 h-full w-64 border-r border-slate-100 bg-white shadow-[40px_0_40px_rgba(37,99,235,0.03)] z-50 flex flex-col py-6">
        <?php include "sidebar.php"; ?>
    </aside>

    <!-- Main Section Container (Offset margin-left 64 untuk Sidebar) -->
    <div class="ml-64 flex flex-col min-h-screen">

        <!-- 2. GORGEOUS TOP HEADER BAR -->
        <header class="fixed top-0 right-0 h-16 px-8 flex justify-between items-center bg-white/80 backdrop-blur-md border-b border-slate-100 z-40 w-[calc(100%-16rem)]">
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
                        <p class="text-xs font-bold text-slate-900 leading-none"><?= htmlspecialchars($user_name) ?></p>
                        <p class="text-[10px] text-slate-400 font-bold mt-1 leading-none"><?= htmlspecialchars($user_jurusan) ?> • Smt <?= $user_semester ?></p>
                    </div>
                    <img alt="User Avatar" class="w-10 h-10 rounded-full object-cover border-2 border-[#004ac6]/10" src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100&q=80">
                </div>
            </div>
        </header>

        <!-- 3. MAIN CONTENT AREA -->
        <main class="pt-24 px-8 pb-12 flex-1 max-w-7xl w-full mx-auto space-y-6 animate-fade-in">
            
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mt-2">
                <div>
                    <h2 class="text-3xl font-black text-slate-900 tracking-tight leading-tight">E-Book Pembelajaran</h2>
                    <p class="text-sm text-slate-500 font-medium mt-1">Akses modul perkuliahan, buku referensi, dan diktat pembelajaran secara langsung dan digital.</p>
                </div>
            </div>

            <!-- 4. FILTERING & SEARCH FORM SECTION -->
            <section class="bg-white p-6 rounded-2xl border border-slate-100 shadow-[0_15px_30px_rgba(0,0,0,0.015)]">
                <form method="GET" action="ebook.php" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                    
                    <!-- Search Input (Width md:col-span-5) -->
                    <div class="md:col-span-5 space-y-2">
                        <label class="text-xs font-bold text-slate-400 uppercase tracking-widest block" for="search">Judul Buku</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-slate-400 text-xl">search</span>
                            <input class="w-full pl-11 pr-4 py-3 bg-slate-50 border border-slate-200 focus:border-[#004ac6] focus:outline-none focus:ring-2 focus:ring-blue-100 rounded-xl font-medium text-slate-800 transition-all text-sm" 
                                   id="search" 
                                   name="search" 
                                   value="<?= htmlspecialchars($search_val) ?>"
                                   placeholder="Cari judul buku digital..." 
                                   type="text">
                        </div>
                    </div>

                    <!-- Dropdown Select (Width md:col-span-4) -->
                    <div class="md:col-span-4 space-y-2">
                        <label class="text-xs font-bold text-slate-400 uppercase tracking-widest block" for="matkul">Pilih Mata Kuliah</label>
                        <div class="relative">
                            <select class="w-full px-4 py-3 bg-slate-50 border border-slate-200 focus:border-[#004ac6] focus:outline-none focus:ring-2 focus:ring-blue-100 rounded-xl font-semibold text-slate-750 transition-all text-sm appearance-none cursor-pointer" 
                                    id="matkul" 
                                    name="matkul">
                                <option value="">-- Semua Mata Kuliah --</option>
                                <?php if ($query_all_matkul): ?>
                                    <?php while ($row_mk = mysqli_fetch_assoc($query_all_matkul)): ?>
                                        <?php $selected_attr = ($matkul_val === $row_mk['mata_kuliah']) ? 'selected' : ''; ?>
                                        <option value="<?= htmlspecialchars($row_mk['mata_kuliah']) ?>" <?= $selected_attr ?>>
                                            <?= htmlspecialchars($row_mk['mata_kuliah']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </select>
                            <span class="absolute right-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-slate-400 pointer-events-none">expand_more</span>
                        </div>
                    </div>

                    <!-- Filter & Reset Buttons (Width md:col-span-3) -->
                    <div class="md:col-span-3 flex gap-2">
                        <button class="flex-1 py-3 bg-[#004ac6] hover:bg-[#003ea8] text-white font-extrabold text-sm rounded-xl transition-all flex items-center justify-center gap-2 shadow-sm cursor-pointer" type="submit">
                            <span class="material-symbols-outlined text-sm">filter_alt</span> Saring
                        </button>
                        <?php if ($search_val !== '' || $matkul_val !== ''): ?>
                            <a class="px-4 py-3 bg-slate-100 hover:bg-slate-200 text-slate-600 font-extrabold text-sm rounded-xl transition-all flex items-center justify-center" 
                               href="ebook.php">
                                <span class="material-symbols-outlined text-sm">restart_alt</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <!-- 5. LIST OF EBOOKS GRID -->
            <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php if (mysqli_num_rows($result_ebooks) > 0): ?>
                    <?php while ($ebook = mysqli_fetch_assoc($result_ebooks)): ?>
                        <div class="bg-white rounded-2xl border border-slate-100 shadow-[0_10px_25px_rgba(0,0,0,0.01)] hover:shadow-[0_20px_40px_rgba(0,42,150,0.04)] hover:border-blue-100 transition-all duration-300 flex flex-col overflow-hidden group">
                             
                            <!-- Mock Cover Ebook -->
                            <div class="relative h-44 overflow-hidden bg-slate-100 flex items-center justify-center">
                                <img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" 
                                     src="<?= get_ebook_cover($ebook['judul_ebook']) ?>" 
                                     alt="Cover Ebook">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/40 to-transparent flex items-end p-4">
                                    <span class="text-[10px] bg-blue-600/90 text-white font-black px-2 py-1 rounded-full uppercase tracking-wider backdrop-blur-sm shadow-md">
                                        <?= htmlspecialchars($ebook['mata_kuliah']) ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Detail Content -->
                            <div class="p-6 flex-1 flex flex-col justify-between">
                                <div class="space-y-2">
                                    <h3 class="text-lg font-bold text-slate-900 leading-snug group-hover:text-[#004ac6] transition-colors line-clamp-2">
                                        <?= htmlspecialchars($ebook['judul_ebook']) ?>
                                    </h3>
                                    <p class="text-xs text-slate-500 font-medium leading-relaxed line-clamp-3">
                                        <?= htmlspecialchars($ebook['deskripsi'] ? $ebook['deskripsi'] : 'Tidak ada deskripsi tambahan mengenai e-book pembelajaran ini.') ?>
                                    </p>
                                </div>

                                <div class="pt-5 border-t border-slate-50 mt-4 flex items-center justify-between">
                                    <div class="flex items-center gap-1.5 text-slate-400">
                                        <span class="material-symbols-outlined text-sm">picture_as_pdf</span>
                                        <span class="text-[10px] font-bold tracking-wider uppercase">PDF Dokumen</span>
                                    </div>
                                    
                                    <!-- Tombol Baca Ebook -->
                                    <button onclick="openPdfReader('<?= htmlspecialchars($ebook['file_pdf']) ?>', '<?= htmlspecialchars(addslashes($ebook['judul_ebook'])) ?>', <?= $ebook['id'] ?>)"
                                            class="bg-blue-50 text-blue-600 hover:bg-[#004ac6] hover:text-white transition-all font-extrabold text-xs px-4 py-2.5 rounded-xl flex items-center gap-1.5 select-none active:scale-95 duration-100 cursor-pointer">
                                        <span class="material-symbols-outlined text-sm font-semibold">menu_book</span>
                                        <span>Baca Ebook</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <!-- Empty State -->
                    <div class="col-span-full py-16 bg-white rounded-2xl border border-dashed border-slate-200 text-center flex flex-col items-center justify-center space-y-4">
                        <span class="material-symbols-outlined text-5xl text-slate-300">menu_book</span>
                        <div class="space-y-1">
                            <h4 class="text-base font-bold text-slate-700">Tidak Ada Ebook Ditemukan</h4>
                            <p class="text-xs text-slate-400 max-w-sm">Mungkin kata kunci pencarian Anda tidak cocok, atau e-book kuliah tersebut belum di-upload oleh dosen.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <!-- 6. DYNAMIC OVERLAY PDF READER MODAL -->
    <div id="pdf-modal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-md z-50 hidden flex items-center justify-center p-4">
        <!-- Inside Card Container -->
        <div class="bg-white w-full max-w-5xl h-[90vh] rounded-2xl shadow-2xl flex flex-col overflow-hidden animate-zoom-in">
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-white">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-red-50 text-red-500 rounded-xl">
                        <span class="material-symbols-outlined text-xl">picture_as_pdf</span>
                    </div>
                    <div>
                        <h4 id="pdf-title" class="font-bold text-slate-900 leading-none text-base">Membaca Ebook</h4>
                        <p class="text-[10px] text-slate-400 font-bold mt-1 uppercase tracking-wide">Brainery PDF Viewer • Client Native</p>
                    </div>
                </div>
                <!-- Close Button -->
                <button onclick="closePdfReader()" class="p-2 h-9 w-9 flex items-center justify-center rounded-xl bg-slate-100 text-slate-500 hover:bg-slate-200 active:scale-95 transition-all border-0 cursor-pointer">
                    <span class="material-symbols-outlined text-lg">close</span>
                </button>
            </div>
            
            <!-- Split Container for PDF and Notes -->
            <div class="flex-1 bg-slate-100 p-2 relative flex flex-col lg:flex-row gap-2 overflow-hidden">
                <!-- PDF Viewer (Left) -->
                <div class="flex-1 h-full min-w-0">
                    <iframe id="pdf-iframe" class="w-full h-full rounded-lg border border-slate-200 bg-white" src="" frameborder="0" type="application/pdf"></iframe>
                </div>
                
                <!-- Quick Notes Sidebar (Right) -->
                <div class="w-full lg:w-72 bg-white rounded-xl border border-slate-200 p-4 flex flex-col h-full overflow-hidden space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5 shrink-0">
                        <div class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-amber-500 font-bold">sticky_note_2</span>
                            <h4 class="font-bold text-slate-800 text-sm">Catatan Buku Ini</h4>
                        </div>
                        <span id="ebook-notes-count" class="text-[9px] bg-amber-50 text-amber-700 px-2 py-0.5 rounded-full font-extrabold capitalize">0 Catatan</span>
                    </div>
                    
                    <!-- Quick Note List Container -->
                    <div id="ebook-notes-list" class="space-y-2.5 flex-1 overflow-y-auto text-xs pr-1">
                        <p class="text-slate-400 italic text-center py-4">Memuat catatan...</p>
                    </div>
                    
                    <!-- Form Tambah Catatan Cepat -->
                    <form id="ebook-quick-note-form" onsubmit="saveEbookQuickNote(event)" class="border-t border-slate-100 pt-3 space-y-2.5 shrink-0">
                        <input type="hidden" id="quick-note-ebook-id" name="ebook_id" value="">
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Judul Catatan</label>
                            <input type="text" id="quick-note-title" required placeholder="Contoh: Ringkasan Bab I" class="w-full rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-[#004ac6] bg-slate-50/50">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Isi Catatan</label>
                            <textarea id="quick-note-content" required rows="3" placeholder="Tulis catatan penting dari e-book ini..." class="w-full rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium focus:outline-none focus:ring-1 focus:ring-[#004ac6] bg-slate-50/50 resize-none"></textarea>
                        </div>
                        <button type="submit" class="w-full py-1.5 bg-[#004ac6] hover:bg-blue-700 text-white text-xs font-extrabold rounded-lg transition-all cursor-pointer">Simpan Catatan</button>
                    </form>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-3 border-t border-slate-100 bg-slate-50 flex items-center justify-between text-xs text-slate-500">
                <div class="flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm">lock</span>
                    <span>Hak Akses: Read-Only (Mahasiswa)</span>
                </div>
                <span class="font-semibold text-[10px] tracking-wide text-slate-400">BRAINERY DIGITAL LEARNING ENGINE v2.0</span>
            </div>
        </div>
    </div>

    <!-- JavaScript Reader Logic -->
    <script>
        const pdfModal = document.getElementById('pdf-modal');
        const pdfIframe = document.getElementById('pdf-iframe');
        const pdfTitle = document.getElementById('pdf-title');
        let currentEbookId = null;

        /**
         * Open PDF modal and set src
         */
        function openPdfReader(filePath, title, ebookId) {
            if (!filePath) return;
            pdfTitle.textContent = title;
            currentEbookId = ebookId;
            document.getElementById('quick-note-ebook-id').value = ebookId;
            
            // Record reading history in the background
            if (ebookId) {
                fetch(`record_reading.php?ebook_id=${ebookId}`).catch(err => console.log(err));
                loadEbookNotes(ebookId);
            }
            
            // Set src and display the modal
            pdfIframe.src = filePath;
            pdfModal.classList.remove('hidden');
            document.body.style.overflow = 'hidden'; // Lock background scroll
        }

        /**
         * Load ebook notes via API
         */
        async function loadEbookNotes(ebookId) {
            const listContainer = document.getElementById('ebook-notes-list');
            const countBadge = document.getElementById('ebook-notes-count');
            listContainer.innerHTML = '<p class="text-slate-400 italic text-center py-4">Memuat catatan...</p>';
            
            try {
                const response = await fetch(`api/api_notes.php?ebook_id=${ebookId}`);
                const result = await response.json();
                
                if (result.status === 'success') {
                    const notes = result.data || [];
                    countBadge.textContent = `${notes.length} Catatan`;
                    
                    if (notes.length === 0) {
                        listContainer.innerHTML = '<p class="text-slate-400 italic text-center py-4">Belum ada catatan untuk buku ini.</p>';
                    } else {
                        listContainer.innerHTML = '';
                        notes.forEach(note => {
                            const date = new Date(note.created_at);
                            const formattedDate = date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
                            
                            const div = document.createElement('div');
                            div.className = 'bg-slate-50 p-2.5 rounded-lg border border-slate-100 hover:border-blue-105 transition-all text-[11px] leading-relaxed';
                            div.innerHTML = `
                                <div class="flex items-center justify-between pb-1">
                                    <span class="font-bold text-[#004ac6] truncate max-w-[120px]">${escapeHtml(note.judul)}</span>
                                    <span class="text-[9px] text-slate-400 font-bold">${formattedDate}</span>
                                </div>
                                <p class="text-slate-600 font-medium whitespace-pre-wrap break-words">${escapeHtml(note.isi_catatan)}</p>
                            `;
                            listContainer.appendChild(div);
                        });
                    }
                } else {
                    listContainer.innerHTML = '<p class="text-red-500 italic text-center py-4">Gagal memuat catatan.</p>';
                }
            } catch (err) {
                console.error(err);
                listContainer.innerHTML = '<p class="text-red-500 italic text-center py-4">Kendala jaringan.</p>';
            }
        }

        /**
         * Save dynamic quick note via API
         */
        async function saveEbookQuickNote(e) {
            e.preventDefault();
            const titleInput = document.getElementById('quick-note-title');
            const contentInput = document.getElementById('quick-note-content');
            
            const payload = {
                judul: titleInput.value,
                isi_catatan: contentInput.value,
                ebook_id: currentEbookId
            };
            
            try {
                const response = await fetch('api/api_notes.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });
                const result = await response.json();
                
                if (result.status === 'success') {
                    titleInput.value = '';
                    contentInput.value = '';
                    // Reload notes list
                    loadEbookNotes(currentEbookId);
                } else {
                    alert(result.message || 'Gagal menyimpan catatan');
                }
            } catch (err) {
                console.error(err);
                alert('Terjadi kesalahan jaringan');
            }
        }

        // Helper to escape HTML characters
        function escapeHtml(text) {
            if (!text) return '';
            return text
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        /**
         * Close PDF modal
         */
        function closePdfReader() {
            pdfIframe.src = '';
            pdfModal.classList.add('hidden');
            document.body.style.overflow = ''; // Unlock scroll
        }

        // Close on escape press
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closePdfReader();
            }
        });
    </script>
</body>
</html>