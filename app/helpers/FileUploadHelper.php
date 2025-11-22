// FILE: /app/helpers/FileUploadHelper.php
<?php

class FileUploadHelper
{
    private $allowedTypes = [
        'image' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
        'video' => ['video/mp4', 'video/mpeg', 'video/quicktime'],
        'document' => ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'archive' => ['application/zip', 'application/x-rar-compressed']
    ];

    private $maxSizes = [
        'image' => 5242880,      // 5MB
        'video' => 524288000,    // 500MB
        'document' => 10485760,  // 10MB
        'archive' => 52428800    // 50MB
    ];

    public function upload($file, $type, $tenantId, $subfolder = '')
    {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'Upload failed.'];
        }

        // Validate file type
        if (!$this->validateType($file['type'], $type)) {
            return ['success' => false, 'message' => 'Invalid file type.'];
        }

        // Validate file size
        if (!$this->validateSize($file['size'], $type)) {
            $maxMB = round($this->maxSizes[$type] / 1048576, 2);
            return ['success' => false, 'message' => "File too large. Maximum size: {$maxMB}MB."];
        }

        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '_' . time() . '.' . $extension;

        // Create upload directory
        $uploadDir = __DIR__ . '/../../storage/uploads/' . $tenantId . '/' . $subfolder;

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $uploadPath = $uploadDir . '/' . $filename;

        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            $relativePath = 'storage/uploads/' . $tenantId . '/' . $subfolder . '/' . $filename;

            return [
                'success' => true,
                'path' => $relativePath,
                'filename' => $filename,
                'size' => $file['size']
            ];
        }

        return ['success' => false, 'message' => 'Failed to save file.'];
    }

    private function validateType($mimeType, $type)
    {
        if (!isset($this->allowedTypes[$type])) {
            return false;
        }

        return in_array($mimeType, $this->allowedTypes[$type]);
    }

    private function validateSize($size, $type)
    {
        if (!isset($this->maxSizes[$type])) {
            return false;
        }

        return $size <= $this->maxSizes[$type];
    }

    public function delete($path)
    {
        $fullPath = __DIR__ . '/../../' . $path;

        if (file_exists($fullPath)) {
            return unlink($fullPath);
        }

        return false;
    }

    public function checkStorageQuota($tenantId, $fileSize)
    {
        require_once __DIR__ . '/../models/TenantModel.php';
        $tenantModel = new TenantModel();

        $subscription = $tenantModel->getSubscription($tenantId);
        $usage = $tenantModel->getUsage($tenantId);

        if (!$subscription) {
            return ['allowed' => false, 'message' => 'No active subscription'];
        }

        $currentUsage = $usage['storage_bytes_used'] ?? 0;
        $maxStorage = $subscription['max_storage_bytes'];

        if (($currentUsage + $fileSize) > $maxStorage) {
            $maxGB = round($maxStorage / 1073741824, 2);
            return [
                'allowed' => false,
                'message' => "Storage quota exceeded. Maximum storage: {$maxGB}GB"
            ];
        }

        return ['allowed' => true];
    }

    public function updateStorageUsage($tenantId, $fileSize)
    {
        require_once __DIR__ . '/../models/TenantModel.php';
        $tenantModel = new TenantModel();

        $usage = $tenantModel->getUsage($tenantId);
        $currentUsage = $usage['storage_bytes_used'] ?? 0;

        $tenantModel->updateUsage($tenantId, [
            'storage_bytes_used' => $currentUsage + $fileSize
        ]);
    }
}
