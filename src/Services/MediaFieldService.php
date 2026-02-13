<?php

declare(strict_types=1);

namespace MoonShine\MediaFields\Services;

use Illuminate\Support\Facades\Storage;

final class MediaFieldService
{
    private const VIDEO_MIME_TYPES = [
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
        'ogg' => 'video/ogg',
        'mov' => 'video/quicktime',
        'avi' => 'video/x-msvideo',
        'mkv' => 'video/x-matroska',
        'wmv' => 'video/x-ms-wmv',
    ];

    private const MODAL_SIZE_CLASSES = [
        'sm' => 'msf-modal-dialog-sm',
        'md' => 'msf-modal-dialog-md',
        'lg' => 'msf-modal-dialog-lg',
        'xl' => 'msf-modal-dialog-xl',
        '2xl' => 'msf-modal-dialog-2xl',
    ];

    public function getVideoMimeType(string $filename): string
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        return self::VIDEO_MIME_TYPES[$ext] ?? 'video/mp4';
    }

    public function getModalSizeClass(string $size): string
    {
        return self::MODAL_SIZE_CLASSES[$size] ?? 'msf-modal-dialog-md';
    }

    public function getFileSize(?string $path, string $disk = 'public'): ?string
    {
        if (!$path) {
            return null;
        }

        try {
            if (Storage::disk($disk)->exists($path)) {
                $bytes = Storage::disk($disk)->size($path);
            } elseif (file_exists(public_path($path))) {
                $bytes = filesize(public_path($path));
            } else {
                return null;
            }

            return $this->formatBytes($bytes);
        } catch (\Throwable) {
            return null;
        }
    }

    public function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        for ($i = 0; $bytes >= 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }

    public function getMimeType(?string $path): string
    {
        if (!$path) {
            return 'audio/mpeg';
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $map = [
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'ogg' => 'audio/ogg',
            'm4a' => 'audio/mp4',
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
            'mov' => 'video/quicktime',
            'avi' => 'video/x-msvideo',
        ];

        return $map[$ext] ?? 'audio/mpeg';
    }
}
