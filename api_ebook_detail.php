<?php
/**
 * API Ebook Detail - Mendukung Method GET, PUT, DELETE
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

// Membaca ID dari query param atau body
$input = json_decode(file_get_contents('php://input'), true);
$id = isset($_GET['id']) ? intval($_GET['id']) : (isset($input['id']) ? intval($input['id']) : 0);

if (empty($id)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal memproses request. Parameter ID Ebook diperlukan.'
    ], JSON_PRETTY_PRINT);
    exit();
}

$id_safe = mysqli_real_escape_string($conn, $id);
$query = "SELECT * FROM ebooks WHERE id = $id_safe";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) === 0) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'message' => 'Ebook tidak ditemukan.'
    ], JSON_PRETTY_PRINT);
    exit();
}

$ebook_data = mysqli_fetch_assoc($result);

// GET: Detail Ebook berdasarkan ID
if ($method === 'GET') {
    echo json_encode([
        'status' => 'success',
        'message' => 'Berhasil mengambil detail Ebook',
        'data' => [
            'id' => intval($ebook_data['id']),
            'judul_buku' => $ebook_data['judul_ebook'],
            'judul_ebook' => $ebook_data['judul_ebook'],
            'mata_kuliah' => $ebook_data['mata_kuliah'],
            'deskripsi' => $ebook_data['deskripsi'],
            'file_pdf' => $ebook_data['file_pdf']
        ]
    ], JSON_PRETTY_PRINT);
    exit();
}

// PUT: Mengubah data Ebook
if ($method === 'PUT') {
    // Membaca parameters
    $judul_buku  = isset($input['judul_ebook']) ? trim($input['judul_ebook']) : (isset($input['judul_buku']) ? trim($input['judul_buku']) : $ebook_data['judul_ebook']);
    $mata_kuliah = isset($input['mata_kuliah']) ? trim($input['mata_kuliah']) : $ebook_data['mata_kuliah'];
    $deskripsi   = isset($input['deskripsi']) ? trim($input['deskripsi']) : $ebook_data['deskripsi'];
    $file_pdf    = isset($input['file_pdf']) ? trim($input['file_pdf']) : $ebook_data['file_pdf'];

    if (empty($judul_buku) || empty($mata_kuliah) || empty($file_pdf)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Parameter judul_buku/judul_ebook, mata_kuliah, dan file_pdf tidak boleh kosong.'
        ], JSON_PRETTY_PRINT);
        exit();
    }

    $judul_clean  = mysqli_real_escape_string($conn, $judul_buku);
    $matkul_clean = mysqli_real_escape_string($conn, $mata_kuliah);
    $desk_clean   = mysqli_real_escape_string($conn, $deskripsi);
    $file_clean   = mysqli_real_escape_string($conn, $file_pdf);

    $update_query = "UPDATE ebooks SET 
                     judul_ebook = '$judul_clean', 
                     mata_kuliah = '$matkul_clean', 
                     deskripsi = '$desk_clean', 
                     file_pdf = '$file_clean' 
                     WHERE id = $id_safe";

    if (mysqli_query($conn, $update_query)) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Berhasil memperbarui data Ebook',
            'data' => [
                'id' => intval($id),
                'judul_buku' => $judul_buku,
                'judul_ebook' => $judul_buku,
                'mata_kuliah' => $mata_kuliah,
                'deskripsi' => $deskripsi,
                'file_pdf' => $file_pdf
            ]
        ], JSON_PRETTY_PRINT);
    } else {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Terjadi kesalahan sistem saat memperbarui data Ebook.'
        ], JSON_PRETTY_PRINT);
    }
    exit();
}

// DELETE: Menghapus Ebook berdasarkan ID
if ($method === 'DELETE') {
    $file_to_delete = $ebook_data['file_pdf'];
    
    $delete_query = "DELETE FROM ebooks WHERE id = $id_safe";

    if (mysqli_query($conn, $delete_query)) {
        // Hapus file fisik dari folder uploads jika ada
        if (!empty($file_to_delete)) {
            $filepath = __DIR__ . "/../" . $file_to_delete;
            if (file_exists($filepath) && is_file($filepath)) {
                @unlink($filepath);
            }
        }
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Berhasil menghapus Ebook dari database dan menghapus file PDF terkait.',
            'deleted_id' => intval($id)
        ], JSON_PRETTY_PRINT);
    } else {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Terjadi kesalahan sistem saat menghapus Ebook.'
        ], JSON_PRETTY_PRINT);
    }
    exit();
}

// Mode tidak didukung
http_response_code(405);
echo json_encode([
    'status' => 'error',
    'message' => 'Method not allowed. Endpoint ini hanya mendukung GET, PUT, dan DELETE.'
], JSON_PRETTY_PRINT);
exit();
?>