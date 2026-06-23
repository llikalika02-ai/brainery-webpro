<?php
/**
 * BACKEND ACTION DELETE EBOOK - BRAINERY INTEGRATED STUDY APP (DOSEN WORKSPACE)
 * 
 * Fitur:
 * - Session Authentication & Role Authorization (require_dosen).
 * - Menghapus file PDF fisik dari folder uploads/ebooks/.
 * - Menghapus row data dari basis data berdasarkan ID.
 * - Redirect kembali ke manage_ebook.php disertai URL status feedback.
 */

require_once "config.php";
require_once "auth_check.php";

// 1. Validasi Autentikasi & Hak Akses Dosen
require_dosen();

// 2. Tangkap ID dari $_GET parameter
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id > 0) {
    $id_safe = mysqli_real_escape_string($conn, $id);
    $dosen_id = (int)($_SESSION['id'] ?? $_SESSION['user_id']);
    
    // Ambil path file PDF terlebih dahulu sebelum record dihapus & Pastikan milik dosen yang login
    $query_select = "SELECT file_pdf FROM ebooks WHERE id = $id_safe AND (dosen_id = $dosen_id OR dosen_id IS NULL)";
    $result_select = mysqli_query($conn, $query_select);
    
    if ($result_select && mysqli_num_rows($result_select) > 0) {
        $row = mysqli_fetch_assoc($result_select);
        $file_path = $row['file_pdf'];
        
        // Mulai transaksi penghapusan database
        $query_delete = "DELETE FROM ebooks WHERE id = $id_safe AND (dosen_id = $dosen_id OR dosen_id IS NULL)";
        
        if (mysqli_query($conn, $query_delete)) {
            // Jika berhasil terhapus dari DB, hapus file PDF dari media/storage server
            if (!empty($file_path)) {
                $full_file_path = __DIR__ . "/" . $file_path;
                if (file_exists($full_file_path) && is_file($full_file_path)) {
                    @unlink($full_file_path);
                }
            }
            // Kirim status sukses
            header("Location: manage_ebook.php?status=hapus_sukses");
            exit();
        }
    }
}

// Redirect ke manajemen ebook dengan sinyal error demi keamanan
header("Location: manage_ebook.php?status=error");
exit();
?>