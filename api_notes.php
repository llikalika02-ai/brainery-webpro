<?php
/**
 * API Notes - Mendukung GET (Ambil Semua Catatan Mahasiswa) & POST (Tambah Catatan Baru)
 * 
 * Mata Kuliah: Web Programming
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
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

// A. METHOD GET: Ambil Seluruh Data Catatan Mahasiswa yang Sedang Login
if ($method === 'GET') {
    $ebook_filter = isset($_GET['ebook_id']) && $_GET['ebook_id'] !== '' ? intval($_GET['ebook_id']) : null;
    $video_filter = isset($_GET['video_id']) && $_GET['video_id'] !== '' ? intval($_GET['video_id']) : null;

    $query = "SELECT * FROM notes WHERE user_id = $user_id";
    if ($ebook_filter !== null) {
        $query .= " AND ebook_id = $ebook_filter";
    }
    if ($video_filter !== null) {
        $query .= " AND video_id = $video_filter";
    }
    $query .= " ORDER BY created_at DESC";
    
    $result = mysqli_query($conn, $query);
    $notes = [];
    
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $notes[] = [
                'id' => intval($row['id']),
                'user_id' => intval($row['user_id']),
                'video_id' => $row['video_id'] !== null ? intval($row['video_id']) : null,
                'ebook_id' => $row['ebook_id'] !== null ? intval($row['ebook_id']) : null,
                'judul' => $row['judul'],
                'isi_catatan' => $row['isi_catatan'],
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at']
            ];
        }
    }
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Berhasil mengambil seluruh data catatan Anda dari database',
        'data' => $notes
    ], JSON_PRETTY_PRINT);
    exit();
}

// B. METHOD POST: Menambahkan Catatan Baru ke Tabel Notes
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $judul       = isset($_POST['judul']) ? $_POST['judul'] : (isset($input['judul']) ? $input['judul'] : '');
    $isi_catatan = isset($_POST['isi_catatan']) ? $_POST['isi_catatan'] : (isset($input['isi_catatan']) ? $input['isi_catatan'] : '');
    $video_id    = isset($_POST['video_id']) ? $_POST['video_id'] : (isset($input['video_id']) ? $input['video_id'] : null);
    $ebook_id    = isset($_POST['ebook_id']) ? $_POST['ebook_id'] : (isset($input['ebook_id']) ? $input['ebook_id'] : null);

    // Validasi parameter wajib
    if (empty(trim($judul)) || empty(trim($isi_catatan))) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Gagal menambahkan catatan. Parameter wajib tidak lengkap. Harap sertakan judul and isi_catatan.'
        ], JSON_PRETTY_PRINT);
        exit();
    }

    $judul_clean = mysqli_real_escape_string($conn, trim($judul));
    $isi_clean   = mysqli_real_escape_string($conn, trim($isi_catatan));
    
    $video_val = $video_id !== null ? intval($video_id) : "NULL";
    $ebook_val = $ebook_id !== null ? intval($ebook_id) : "NULL";

    $insert_query = "INSERT INTO notes (user_id, video_id, ebook_id, judul, isi_catatan) VALUES ($user_id, $video_val, $ebook_val, '$judul_clean', '$isi_clean')";

    if (mysqli_query($conn, $insert_query)) {
        $new_id = mysqli_insert_id($conn);
        http_response_code(201);
        echo json_encode([
            'status' => 'success',
            'message' => 'Berhasil menambahkan catatan baru',
            'data' => [
                'id' => intval($new_id),
                'user_id' => $user_id,
                'video_id' => $video_id !== null ? intval($video_id) : null,
                'ebook_id' => $ebook_id !== null ? intval($ebook_id) : null,
                'judul' => $judul,
                'isi_catatan' => $isi_catatan,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]
        ], JSON_PRETTY_PRINT);
    } else {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Terjadi kendala internal server saat menyimpan catatan baru.'
        ], JSON_PRETTY_PRINT);
    }
    exit();
}

// Jika request method tidak didukung
http_response_code(405);
echo json_encode([
    'status' => 'error',
    'message' => 'Method not allowed. Endpoint ini hanya mendukung method GET dan POST.'
], JSON_PRETTY_PRINT);
exit();
?>