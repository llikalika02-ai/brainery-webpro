<?php
/**
 * API Ebook - Mendukung Method GET (Ambil Semua Ebook) & POST (Tambah Ebook Baru)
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

// GET: Ambil Semua Ebook
if ($method === 'GET') {
    $query = "SELECT * FROM ebooks ORDER BY id DESC";
    $result = mysqli_query($conn, $query);
    $ebooks = [];
    
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $ebooks[] = [
                'id' => intval($row['id']),
                'judul_buku' => $row['judul_ebook'],
                'judul_ebook' => $row['judul_ebook'],
                'mata_kuliah' => $row['mata_kuliah'],
                'deskripsi' => $row['deskripsi'],
                'file_pdf' => $row['file_pdf']
            ];
        }
    }
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Berhasil mengambil seluruh data Ebook dari database',
        'data' => $ebooks
    ], JSON_PRETTY_PRINT);
    exit();
}

// POST: Menambahkan Ebook Baru
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $judul_buku  = isset($_POST['judul_ebook']) ? $_POST['judul_ebook'] : (isset($input['judul_ebook']) ? $input['judul_ebook'] : (isset($_POST['judul_buku']) ? $_POST['judul_buku'] : (isset($input['judul_buku']) ? $input['judul_buku'] : '')));
    $mata_kuliah = isset($_POST['mata_kuliah']) ? $_POST['mata_kuliah'] : (isset($input['mata_kuliah']) ? $input['mata_kuliah'] : '');
    $deskripsi   = isset($_POST['deskripsi']) ? $_POST['deskripsi'] : (isset($input['deskripsi']) ? $input['deskripsi'] : '');
    $file_pdf    = isset($_POST['file_pdf']) ? $_POST['file_pdf'] : (isset($input['file_pdf']) ? $input['file_pdf'] : '');

    // Cek apakah ada file upload sungguhan
    if (isset($_FILES['file_pdf']) && $_FILES['file_pdf']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['file_pdf']['tmp_name'];
        $name_original = basename($_FILES['file_pdf']['name']);
        $ext = strtolower(pathinfo($name_original, PATHINFO_EXTENSION));
        
        if ($ext === 'pdf') {
            $new_name = time() . "_" . preg_replace("/[^a-zA-Z0-9._-]/", "", $name_original);
            $destination = __DIR__ . "/../uploads/ebooks/" . $new_name;
            if (move_uploaded_file($file_tmp, $destination)) {
                $file_pdf = "uploads/ebooks/" . $new_name;
            } else {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Gagal mengupload file PDF ke folder tujuan.'
                ], JSON_PRETTY_PRINT);
                exit();
            }
        } else {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Hanya file berformat PDF (.pdf) yang diperbolehkan.'
            ], JSON_PRETTY_PRINT);
            exit();
        }
    }

    // Validasi parameter wajib
    if (empty($judul_buku) || empty($mata_kuliah) || empty($file_pdf)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Gagal menambahkan Ebook. Parameter tidak lengkap. Harap sertakan judul_buku, mata_kuliah, dan file_pdf.'
        ], JSON_PRETTY_PRINT);
        exit();
    }

    $judul_clean  = mysqli_real_escape_string($conn, $judul_buku);
    $matkul_clean = mysqli_real_escape_string($conn, $mata_kuliah);
    $desk_clean   = mysqli_real_escape_string($conn, $deskripsi);
    $file_clean   = mysqli_real_escape_string($conn, $file_pdf);

    $query = "INSERT INTO ebooks (judul_ebook, mata_kuliah, deskripsi, file_pdf) 
              VALUES ('$judul_clean', '$matkul_clean', '$desk_clean', '$file_clean')";

    if (mysqli_query($conn, $query)) {
        $new_id = mysqli_insert_id($conn);
        http_response_code(201);
        echo json_encode([
            'status' => 'success',
            'message' => 'Berhasil menambahkan Ebook baru',
            'data' => [
                'id' => intval($new_id),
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
            'message' => 'Gagal menambahkan Ebook ke database: ' . mysqli_error($conn)
        ], JSON_PRETTY_PRINT);
    }
    exit();
}

// Mode tidak didukung
http_response_code(405);
echo json_encode([
    'status' => 'error',
    'message' => 'Method not allowed. Endpoint ini hanya mendukung GET dan POST.'
], JSON_PRETTY_PRINT);
exit();
?>