<?php
/**
 * API Notes Detail - Mendukung GET (Detail Catatan), PUT (Update Catatan), DELETE (Hapus Catatan)
 * 
 * Mata Kuliah: Web Programming
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');

require_once __DIR__ . '/../config.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Membaca session login yang sudah ada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi dan validasi Autentikasi / Otorisasi (Hanya Mahasiswa)
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
    http_response_code(401);
    echo json_encode([
        'status' => 'error',
        'message' => 'Unauthorized. Silakan melakukan login terlebih dahulu.'
    ], JSON_PRETTY_PRINT);
    exit();
}

if ($_SESSION['user_role'] !== 'mahasiswa') {
    http_response_code(403);
    echo json_encode([
        'status' => 'error',
        'message' => 'Forbidden. Akses modul Notes ini hanya dibuka untuk akun Mahasiswa.'
    ], JSON_PRETTY_PRINT);
    exit();
}

$user_id = intval($_SESSION['user_id']);

// Membaca input JSON atau Query Param
$input = json_decode(file_get_contents('php://input'), true);
$id = isset($_GET['id']) ? intval($_GET['id']) : (isset($input['id']) ? intval($input['id']) : 0);

if (empty($id)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal memproses request. Parameter ID catatan diperlukan.'
    ], JSON_PRETTY_PRINT);
    exit();
}

// Verifikasi kepemilikan catatan (mencegah cyber security - ID harvesting / unauthorized cross-read)
$id_safe = mysqli_real_escape_string($conn, $id);
$check_query = "SELECT * FROM notes WHERE id = $id_safe AND user_id = $user_id";
$check_result = mysqli_query($conn, $check_query);

if (mysqli_num_rows($check_result) === 0) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'message' => 'Catatan tidak ditemukan atau Anda tidak memiliki hak akses atas catatan ini.'
    ], JSON_PRETTY_PRINT);
    exit();
}

$note_data = mysqli_fetch_assoc($check_result);

// A. METHOD GET: Ambil Detail Catatan tunggal
if ($method === 'GET') {
    echo json_encode([
        'status' => 'success',
        'message' => 'Berhasil mengambil detail catatan',
        'data' => [
            'id' => intval($note_data['id']),
            'user_id' => intval($note_data['user_id']),
            'video_id' => $note_data['video_id'] !== null ? intval($note_data['video_id']) : null,
            'ebook_id' => $note_data['ebook_id'] !== null ? intval($note_data['ebook_id']) : null,
            'judul' => $note_data['judul'],
            'isi_catatan' => $note_data['isi_catatan'],
            'created_at' => $note_data['created_at'],
            'updated_at' => $note_data['updated_at']
        ]
    ], JSON_PRETTY_PRINT);
    exit();
}

// B. METHOD PUT: Mengubah Data Catatan berdasarkan ID
if ($method === 'PUT') {
    $judul       = isset($input['judul']) ? trim($input['judul']) : $note_data['judul'];
    $isi_catatan = isset($input['isi_catatan']) ? trim($input['isi_catatan']) : $note_data['isi_catatan'];
    $video_id    = isset($input['video_id']) ? $input['video_id'] : $note_data['video_id'];
    $ebook_id    = isset($input['ebook_id']) ? $input['ebook_id'] : $note_data['ebook_id'];

    if (empty($judul) || empty($isi_catatan)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Gagal mengubah data catatan. Parameter judul and isi_catatan tidak boleh bernilai kosong.'
        ], JSON_PRETTY_PRINT);
        exit();
    }

    $judul_clean = mysqli_real_escape_string($conn, $judul);
    $isi_clean   = mysqli_real_escape_string($conn, $isi_catatan);

    $video_val = $video_id !== null ? intval($video_id) : "NULL";
    $ebook_val = $ebook_id !== null ? intval($ebook_id) : "NULL";

    $update_query = "UPDATE notes SET 
                     judul = '$judul_clean', 
                     isi_catatan = '$isi_clean',
                     video_id = $video_val,
                     ebook_id = $ebook_val
                     WHERE id = $id_safe";

    if (mysqli_query($conn, $update_query)) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Berhasil memperbarui data catatan',
            'data' => [
                'id' => intval($id),
                'user_id' => $user_id,
                'video_id' => $video_id !== null ? intval($video_id) : null,
                'ebook_id' => $ebook_id !== null ? intval($ebook_id) : null,
                'judul' => $judul,
                'isi_catatan' => $isi_catatan,
                'updated_at' => date('Y-m-d H:i:s')
            ]
        ], JSON_PRETTY_PRINT);
    } else {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Terjadi kesalahan sistem saat memperbarui data catatan.'
        ], JSON_PRETTY_PRINT);
    }
    exit();
}

// C. METHOD DELETE: Menghapus Catatan berdasarkan ID
if ($method === 'DELETE') {
    $delete_query = "DELETE FROM notes WHERE id = $id_safe";

    if (mysqli_query($conn, $delete_query)) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Berhasil menghapus catatan dari database',
            'deleted_id' => intval($id)
        ], JSON_PRETTY_PRINT);
    } else {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Terjadi kesalahan sistem saat menghapus data catatan.'
        ], JSON_PRETTY_PRINT);
    }
    exit();
}

// Jika request method tidak didukung
http_response_code(405);
echo json_encode([
    'status' => 'error',
    'message' => 'Method not allowed. Endpoint ini hanya mendukung method GET, PUT, dan DELETE.'
], JSON_PRETTY_PRINT);
exit();
?>