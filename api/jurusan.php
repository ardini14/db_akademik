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
            $q = "SELECT id, kode_jurusan, nama_jurusan, fakultas 
                  FROM jurusan 
                  WHERE id = ?";
            $stmt = mysqli_prepare($koneksi, $q);
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $r = mysqli_stmt_get_result($stmt);

            if (!$r) {
                sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
            }

            $data = mysqli_fetch_assoc($r);
            if (!$data) {
                sendResponse(false, "jurusan tidak ditemukan", null, 404);
            }
            sendResponse(true, "berhasil", [$data], 200);
        }
        // 2. GET Search (berdasarkan kode_jurusan, nama_jurusan, atau fakultas)
        elseif (isset($_GET['search'])) {
            $search = "%" . trim((string)$_GET['search']) . "%";
            $q = "SELECT id, kode_jurusan, nama_jurusan, fakultas 
                  FROM jurusan 
                  WHERE kode_jurusan LIKE ? 
                     OR nama_jurusan LIKE ? 
                     OR fakultas LIKE ? 
                  ORDER BY id DESC";
            $stmt = mysqli_prepare($koneksi, $q);
            mysqli_stmt_bind_param($stmt, 'sss', $search, $search, $search);
            mysqli_stmt_execute($stmt);
            $r = mysqli_stmt_get_result($stmt);

            if (!$r) {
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
            $q = "SELECT id, kode_jurusan, nama_jurusan, fakultas 
                  FROM jurusan 
                  ORDER BY id DESC";
            $r = mysqli_query($koneksi, $q);

            if (!$r) {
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
        $input = json_decode(file_get_contents("php://input"), true);

        if (
            !$input ||
            !isset($input['kode_jurusan']) || trim((string)$input['kode_jurusan']) === '' ||
            !isset($input['nama_jurusan']) || trim((string)$input['nama_jurusan']) === '' ||
            !isset($input['fakultas']) || trim((string)$input['fakultas']) === ''
        ) {
            sendResponse(false, "field kode_jurusan, nama_jurusan, dan fakultas wajib diisi", null, 400);
        }

        $kode_jurusan = strtoupper(trim((string)$input['kode_jurusan']));
        $nama_jurusan = trim((string)$input['nama_jurusan']);
        $fakultas     = trim((string)$input['fakultas']);

        // Cek duplikasi kode_jurusan
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE kode_jurusan = ?");
        mysqli_stmt_bind_param($stmt, "s", $kode_jurusan);
        mysqli_stmt_execute($stmt);
        $r_kode = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($r_kode) > 0) {
            sendResponse(false, "kode jurusan sudah terdaftar", null, 409);
        }

        // Cek duplikasi nama_jurusan pada fakultas yang sama
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE nama_jurusan = ? AND fakultas = ?");
        mysqli_stmt_bind_param($stmt, "ss", $nama_jurusan, $fakultas);
        mysqli_stmt_execute($stmt);
        $r_jurusan = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($r_jurusan) > 0) {
            sendResponse(false, "nama jurusan sudah terdaftar di fakultas tersebut", null, 409);
        }

        // Simpan data
        $q = "INSERT INTO jurusan (kode_jurusan, nama_jurusan, fakultas) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($koneksi, $q);
        mysqli_stmt_bind_param($stmt, "sss", $kode_jurusan, $nama_jurusan, $fakultas);

        if (mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data tersimpan", ['id' => mysqli_insert_id($koneksi)], 201);
        } else {
            sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
        }
        break;

    case 'PUT':
        if (!isset($_GET['id']) || (int)$_GET['id'] <= 0) {
            sendResponse(false, "id wajib di isi di url", null, 400);
        }

        $input = json_decode(file_get_contents("php://input"), true);

        if (
            !$input ||
            !isset($input['kode_jurusan']) || trim((string)$input['kode_jurusan']) === '' ||
            !isset($input['nama_jurusan']) || trim((string)$input['nama_jurusan']) === '' ||
            !isset($input['fakultas']) || trim((string)$input['fakultas']) === ''
        ) {
            sendResponse(false, "field kode_jurusan, nama_jurusan, dan fakultas wajib diisi", null, 400);
        }

        $id           = (int)$_GET['id'];
        $kode_jurusan = strtoupper(trim((string)$input['kode_jurusan']));
        $nama_jurusan = trim((string)$input['nama_jurusan']);
        $fakultas     = trim((string)$input['fakultas']);

        // Cek apakah ada jurusan dengan id tersebut
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
            sendResponse(false, "jurusan tidak ditemukan", null, 404);
        }

        // Cek duplikasi kode_jurusan selain id yang sedang diupdate
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE kode_jurusan = ? AND id != ?");
        mysqli_stmt_bind_param($stmt, "si", $kode_jurusan, $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            sendResponse(false, "kode jurusan sudah terdaftar", null, 409);
        }

        // Cek duplikasi nama_jurusan pada fakultas yang sama selain id yang sedang diupdate
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE nama_jurusan = ? AND fakultas = ? AND id != ?");
        mysqli_stmt_bind_param($stmt, "ssi", $nama_jurusan, $fakultas, $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            sendResponse(false, "nama jurusan sudah terdaftar di fakultas tersebut", null, 409);
        }

        // Update data
        $q = "UPDATE jurusan 
              SET kode_jurusan = ?, nama_jurusan = ?, fakultas = ? 
              WHERE id = ?";
        $stmt = mysqli_prepare($koneksi, $q);
        mysqli_stmt_bind_param($stmt, "sssi", $kode_jurusan, $nama_jurusan, $fakultas, $id);

        if (mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data berhasil diperbaharui", ["id" => $id], 200);
        } else {
            sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
        }
        break;

    case 'DELETE':
        if (!isset($_GET['id']) || (int)$_GET['id'] <= 0) {
            sendResponse(false, "id wajib di isi di url", null, 400);
        }
        $id = (int)$_GET['id'];

        // Cek keberadaan jurusan
        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
            sendResponse(false, "jurusan tidak ditemukan", null, 404);
        }

        // Hapus data
        $stmt = mysqli_prepare($koneksi, "DELETE FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        if (mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data berhasil dihapus", ["id" => $id], 200);
        } else {
            sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
        }
        break;

    default:
        sendResponse(false, "method not allowed", null, 405);
}