<?php
header("Content-Type: application/json");
require_once "../config.php";
require_once "../helpers/response.php";

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // 1. GET by ID
        if (isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            $q = "SELECT m.id, m.nama, m.nim, j.nama_jurusan AS jurusan 
                  FROM mahasiswa m 
                  LEFT JOIN jurusan j ON m.jurusan_id = j.id 
                  WHERE m.id = ?";
            $stmt = mysqli_prepare($koneksi, $q);
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $r = mysqli_stmt_get_result($stmt);
            
            if(!$r) {
                sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
            }
            
            $data = mysqli_fetch_assoc($r);
            if(!$data) {
                sendResponse(false, "mahasiswa tidak ditemukan", null, 404);
            }
            sendResponse(true, "berhasil", [$data], 200);
        }
        // 2. GET Search
        elseif (isset($_GET['search'])) {
            $search = "%" . $_GET['search'] . "%";
            $q = "SELECT m.id, m.nama, m.nim, j.nama_jurusan AS jurusan 
                  FROM mahasiswa m 
                  LEFT JOIN jurusan j ON m.jurusan_id = j.id 
                  WHERE m.nama LIKE ? OR m.nim LIKE ? 
                  ORDER BY m.id DESC";
            $stmt = mysqli_prepare($koneksi, $q);
            mysqli_stmt_bind_param($stmt, 'ss', $search, $search);
            mysqli_stmt_execute($stmt);
            $r = mysqli_stmt_get_result($stmt);
            
            if(!$r) {
                sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
            }
            
            $data = [];
            while ($row = mysqli_fetch_assoc($r)) {
                $data[] = $row;
            }
            sendResponse(true, "berhasil", $data, 200);
        }
        // 3. GET All (fallback)
        else {
            $q = "SELECT m.id, m.nama, m.nim, j.nama_jurusan AS jurusan 
                  FROM mahasiswa m 
                  LEFT JOIN jurusan j ON m.jurusan_id = j.id 
                  ORDER BY m.id DESC";
            $r = mysqli_query($koneksi, $q);
            
            if(!$r) {
                sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
            }
            
            $data = [];
            while ($row = mysqli_fetch_assoc($r)) {
                $data[] = $row;
            }
            sendResponse(true, "berhasil", $data, 200);
        }
        break;
    
    case 'POST':
    // ini untuk post (tambah data)
    $input = json_decode(file_get_contents("php://input"), true);
    // validasi kelengkapan
    if (!$input || !isset($input['nama']) || !isset($input['nim']) || !isset($input['jurusan_id'])) {
        sendResponse(false, "field nama, nim, jurusan_id tidak boleh kosong", null, 400);
    }

    $nama = $input['nama'];
    $nim = $input['nim'];
    $jurusan_id =(int)$input['jurusan_id'];

    // cek jurusan, apakah ada jurusan dengan id yang dikirimkan.
    $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $jurusan_id);
    mysqli_stmt_execute($stmt);
    $r_jurusan = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($r_jurusan) == 0) {
        sendResponse(false, "jurusan id tidak ditemukan", null, 404);
    }

    // cek duplikasi nim
    $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE nim = ?");
    mysqli_stmt_bind_param($stmt, "s", $nim);
    mysqli_stmt_execute($stmt);
    $r_nim = mysqli_stmt_get_result($stmt);

    if(mysqli_num_rows($r_nim) > 0) {
        sendResponse(false, "nim sudah terdaftar", null, 409);
    }

    // simpan data
    $q = "INSERT INTO mahasiswa (nama, nim, jurusan_id, created_at) VALUES (?, ?, ?, CURDATE())";
    $stmt = mysqli_prepare($koneksi, $q);
    mysqli_stmt_bind_param($stmt, "ssi", $nama, $nim, $jurusan_id);

    // jika berhasil menyimpan data
    if (mysqli_stmt_execute($stmt)) {
        sendResponse(true, "data tersimpan", ['id' => mysqli_insert_id($koneksi)], 201);
    } else {
        sendResponse(false,"query gagal: " . mysqli_error($koneksi),null,500);
    }

    break;
    case 'PUT':
    // ini untuk put (update data)
    // cek apakah ada id user yang akan kita ubah
    if (!isset($_GET['id'])) {
        sendResponse(false, "id wajib di isi di url", null, 400);
    }

    $input = json_decode(file_get_contents("php://input"), true);
    // validasi kelengkapan
    if (!$input || !isset($input['nama']) || !isset($input['nim']) || !isset($input['jurusan_id'])) {
        sendResponse(false, "field nama, nim, jurusan_id tidak boleh kosong", null, 400);
    }

    $id = (int) $_GET[''];
    $nama = $input['nama'];
    $nim = $input['nim'];
    $jurusan_id = (int) $input['jurusan_id'];

    // cek apakah ada mahasiswa dengan id tersebut
    $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
        sendResponse(false, "mahasiswa tidak ditemukan", null, 404);
    }

    // cek jurusan
    $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $jurusan_id);
    mysqli_stmt_execute($stmt);
    $r_jurusan = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($r_jurusan) == 0) {
        sendResponse(false, "jurusan id tidak ditemukan", null, 404);
    }

    // cek duplikasi nim
    $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE nim = ? AND id != ?");
    mysqli_stmt_bind_param($stmt, "si", $nim, $id);
    mysqli_stmt_execute($stmt);
    $r_nim = mysqli_stmt_get_result($stmt);
    if (mysqli_num_rows($r_nim) > 0) {
        sendResponse(false, "nim sudah terdaftar", null, 409);
    }

    // update data
    $q = "UPDATE mahasiswa SET nama = ?, nim = ?, jurusan_id = ? WHERE id = ?";
    $stmt = mysqli_prepare($koneksi, $q);
    mysqli_stmt_bind_param($stmt, "ssii", $nama, $nim, $jurusan_id, $id);

    // cek apakah berhasil
    if (mysqli_stmt_execute($stmt)) {
        sendResponse(true, "data berhasil diperbaharui", ["id" => $id], 200);
    } else {
        sendResponse(
            false,
            "query gagal: " . mysqli_error($koneksi),
            null,
            500
        );
    }

    break;
    case 'DELETE':
        // ini untuk delete (delete data by id)
        if (!isset($_GET['id'])) {
            sendResponse(false, "id wajib di isi di url", null, 400);
        }
        $id = (int) $_GET['id'];

        // cek keberadaan mahasiswa ada apa enggak yang mau dihapus?
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM mahasiswa WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
            sendResponse(false, "mahasiswa tidak ditemukan", null, 404);
        }
    default:
        sendResponse(false, "method not allowed", null, 405);
}