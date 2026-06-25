<?php
// ============================================================
//  Upload API  —  /api/upload
//  POST /api/upload    — upload image (admin only)
//  Accepts: multipart/form-data  with fields:
//    file      — the image file
//    folder    — subfolder: menu | gallery | blog | chefs
// ============================================================

requireAdmin();
requireMethod('POST');

$allowed = ['menu', 'gallery', 'blog', 'chefs'];
$folder  = $_POST['folder'] ?? 'menu';

if (!in_array($folder, $allowed, true)) {
    error('Invalid folder. Allowed: ' . implode(', ', $allowed), 422);
}

$url = handleImageUpload('file', $folder);
if (!$url) {
    error('No file uploaded or upload failed.', 400);
}

// Return public URL
$baseUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http')
         . '://' . $_SERVER['HTTP_HOST']
         . '/restaurant-backend/';

ok(['url' => $baseUrl . $url], 'Image uploaded successfully.');
