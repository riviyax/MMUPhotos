<?php
require_once '../config/config.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { exit("Unauthorized"); }

// Check if ZipArchive is enabled on this server
if (!class_exists('ZipArchive')) {
    die("❌ Error: ZipArchive extension is not enabled in your PHP.ini file. Please enable it and restart Apache.");
}

if (isset($_GET['editor_id'])) {
    $editor_id = $_GET['editor_id'];
    
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$editor_id]);
    $editor = $stmt->fetch();
    $name = $editor ? preg_replace('/[^A-Za-z0-9]/', '', $editor['username']) : "editor";

    $stmt = $pdo->prepare("SELECT edited_file_name FROM images WHERE assigned_to = ? AND status = 'submitted'");
    $stmt->execute([$editor_id]);
    $files = $stmt->fetchAll();

    if ($files) {
        $zipName = "Edited_By_" . $name . "_" . date('Y-m-d_H-i') . ".zip";
        $zip = new ZipArchive();
        
        if ($zip->open($zipName, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            foreach ($files as $f) {
                $filePath = "../uploads/sorted/" . $f['edited_file_name'];
                if (!empty($f['edited_file_name']) && file_exists($filePath)) {
                    $zip->addFile($filePath, $f['edited_file_name']);
                }
            }
            $zip->close();

            if (file_exists($zipName)) {
                header('Content-Type: application/zip');
                header('Content-disposition: attachment; filename='.$zipName);
                header('Content-Length: ' . filesize($zipName));
                readfile($zipName);
                unlink($zipName); 
                exit;
            }
        }
    } else {
        die("No edited photos found for this editor to download.");
    }
}