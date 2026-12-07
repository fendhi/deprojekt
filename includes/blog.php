<?php
declare(strict_types=1);

final class BlogCommentImageStorageException extends RuntimeException
{
}

function store_blog_comment_image(array $file): string
{
    $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError !== UPLOAD_ERR_OK) {
        throw new DomainException('Gambar gagal diunggah. Pastikan ukuran file tidak lebih dari 2 MB.');
    }

    $temporaryPath = $file['tmp_name'] ?? '';
    $fileSize = (int) ($file['size'] ?? 0);
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath) || $fileSize < 1 || $fileSize > 2 * 1024 * 1024) {
        throw new DomainException('Gambar tidak valid atau ukurannya melebihi 2 MB.');
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $fileInfo->file($temporaryPath);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];
    $imageInfo = getimagesize($temporaryPath);
    if (!is_string($mime) || !isset($extensions[$mime]) || $imageInfo === false || ($imageInfo['mime'] ?? '') !== $mime) {
        throw new DomainException('Format gambar harus JPG, PNG, GIF, atau WebP.');
    }

    $uploadDirectory = __DIR__ . '/../uploads/comments';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new BlogCommentImageStorageException('Unable to create the article comment upload directory.');
    }

    $relativePath = 'uploads/comments/' . bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($temporaryPath, __DIR__ . '/../' . $relativePath)) {
        throw new BlogCommentImageStorageException('Unable to move an uploaded article comment image.');
    }

    return $relativePath;
}

function remove_blog_comment_image(?string $relativePath): bool
{
    if ($relativePath === null || $relativePath === '') {
        return true;
    }
    if (!str_starts_with($relativePath, 'uploads/comments/')) {
        return false;
    }

    $uploadDirectory = realpath(__DIR__ . '/../uploads/comments');
    if ($uploadDirectory === false) {
        return false;
    }

    $imagePath = $uploadDirectory . DIRECTORY_SEPARATOR . basename($relativePath);
    if (!is_file($imagePath)) {
        return true;
    }

    if (!unlink($imagePath)) {
        error_log('Unable to remove an article comment image: ' . $imagePath);
        return false;
    }

    return true;
}
