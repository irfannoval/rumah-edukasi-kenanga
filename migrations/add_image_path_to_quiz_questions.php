<?php
/**
 * Migration: Add image_path column to quiz_questions table
 * Run this file once to update database structure
 * 
 * Usage: Include in quiz_detail.php atau jalankan via terminal
 */

// Only run if $conn not already defined (to prevent duplicate migration)
if (!isset($conn)) {
    require_once '../config/config.php';
    $db = new Database();
    $conn = $db->connect();
    $close_conn = true;
} else {
    $close_conn = false;
}

// Check if column already exists
$check = $conn->query("SHOW COLUMNS FROM quiz_questions LIKE 'image_path'");

if ($check->num_rows === 0) {
    // Add column jika belum ada
    $alter_query = "ALTER TABLE quiz_questions ADD COLUMN image_path VARCHAR(255) NULL AFTER urutan";
    
    if ($conn->query($alter_query)) {
        if (!isset($_SESSION)) session_start();
        $_SESSION['migration_message'] = "✅ Migration berhasil! Kolom image_path ditambahkan ke tabel quiz_questions";
    } else {
        if (!isset($_SESSION)) session_start();
        $_SESSION['migration_error'] = "❌ Migration gagal: " . $conn->error;
    }
} else {
    if (!isset($_SESSION)) session_start();
    $_SESSION['migration_message'] = "ℹ️ Kolom image_path sudah ada di tabel quiz_questions";
}

// Only close connection if we created it
if ($close_conn) {
    $conn->close();
}
?>
