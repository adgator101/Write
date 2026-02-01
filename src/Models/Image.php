<?php

namespace Aaditya\Cms\Models;

use Aaditya\Cms\Exceptions\ValidationException;

class Image
{
    private $uploadDir;
    private $publicUrlPath;
    private $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    private $maxSize = 5 * 1024 * 1024; // 5MB

    public function __construct()
    {
        // Define upload directory
        // Assuming the application structure: public/uploads
        $this->uploadDir = dirname(__DIR__, 2) . '/public/uploads/';
        $this->publicUrlPath = '/uploads/';

        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }

    /**
     * Handle file upload
     * 
     * @param array $file The $_FILES['input_name'] array
     * @return string The public URL path of the uploaded file
     * @throws ValidationException
     */
    public function upload(array $file): string
    {
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            switch ($file['error']) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    throw new ValidationException('File is too large.');
                case UPLOAD_ERR_PARTIAL:
                    throw new ValidationException('File was only partially uploaded.');
                case UPLOAD_ERR_NO_FILE:
                    throw new ValidationException('No file was uploaded.');
                case UPLOAD_ERR_NO_TMP_DIR:
                    throw new ValidationException('Missing a temporary folder.');
                case UPLOAD_ERR_CANT_WRITE:
                    throw new ValidationException('Failed to write file to disk.');
                case UPLOAD_ERR_EXTENSION:
                    throw new ValidationException('File upload stopped by extension.');
                default:
                    throw new ValidationException('Unknown upload error.');
            }
        }

        // Validate file size
        if ($file['size'] > $this->maxSize) {
            throw new ValidationException('File size exceeds the limit of 5MB.');
        }

        // Validate file type
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if (!in_array($mimeType, $this->allowedTypes)) {
            throw new ValidationException('Invalid file type. Allowed types: JPEG, PNG, GIF, WebP.');
        }

        // Generate a unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        if (!$extension) {
            // Try to deduce extension from mime type if missing
            $extensions = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp'
            ];
            $extension = $extensions[$mimeType] ?? 'bin';
        }
        
        $filename = uniqid('img_', true) . '.' . $extension;
        $destination = $this->uploadDir . $filename;

        // Move the uploaded file
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new ValidationException('Failed to move uploaded file.');
        }

        return $this->publicUrlPath . $filename;
    }
}
