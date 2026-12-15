<?php
// Product image rules from the brief: JPG/PNG/WebP, max 2 MB, renamed by the server.
function save_product_image(array $file): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [false, 'Please choose an image.'];
    if ($file['error'] !== UPLOAD_ERR_OK)  return [false, 'Image upload failed. Please try again.'];
    if ($file['size'] > 2 * 1024 * 1024)   return [false, 'Image must be 2 MB or smaller.'];
    if (!is_uploaded_file($file['tmp_name'])) return [false, 'Invalid upload.'];

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);     // real content, not the file name
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) return [false, 'Image must be a JPG, PNG or WebP file.'];

    $dir = __DIR__ . '/../assets/img/products/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = 'product-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];   // server-chosen name
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) return [false, 'Could not save the image.'];
    return [true, $name];
}
