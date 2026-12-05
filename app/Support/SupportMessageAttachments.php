<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class SupportMessageAttachments
{
    public const DIRECTORY = 'support-attachments';

    public const MAX_FILES = 3;

    public const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
        'text/plain' => 'txt',
    ];

    public static function maxTotalKilobytes(): int
    {
        $postLimit = ini_parse_quantity((string) ini_get('post_max_size'));

        return $postLimit > 0 ? min(15 * 1024, max(1, intdiv($postLimit, 1024) - 64)) : 15 * 1024;
    }

    public static function maxFileKilobytes(): int
    {
        $uploadLimit = ini_parse_quantity((string) ini_get('upload_max_filesize'));

        return min(5 * 1024, self::maxTotalKilobytes(), $uploadLimit > 0 ? intdiv($uploadLimit, 1024) : PHP_INT_MAX);
    }

    public static function hint(): string
    {
        return Number::withLocale(app()->getLocale(), fn (): string => __('store.attachment_hint', [
            'files' => Number::format(self::MAX_FILES),
            'size' => Number::fileSize(self::maxFileKilobytes() * 1024, precision: 1),
            'total' => Number::fileSize(self::maxTotalKilobytes() * 1024, precision: 1),
        ]));
    }

    /** @return list<UploadedFile> */
    public static function validated(array $files): array
    {
        $validated = Validator::make(['attachments' => $files], [
            'attachments' => ['array', 'max:'.self::MAX_FILES],
            'attachments.*' => ['required', 'file', 'mimetypes:'.implode(',', array_keys(self::TYPES)), 'max:'.self::maxFileKilobytes()],
        ], attributes: ['attachments' => __('store.attachments'), 'attachments.*' => __('store.attachments')])->validate();

        $files = array_values($validated['attachments']);
        $totalBytes = array_sum(array_map(fn (UploadedFile $file): int => (int) $file->getSize(), $files));
        if ($totalBytes > self::maxTotalKilobytes() * 1024) {
            throw ValidationException::withMessages(['attachments' => self::hint()]);
        }

        return $files;
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return list<array{name: string, path: string}>
     */
    public function store(array $files): array
    {
        $stored = [];
        $disk = Storage::disk('local');
        try {
            foreach ($files as $file) {
                $extension = self::TYPES[$file->getMimeType()];
                $name = Str::afterLast(str_replace('\\', '/', $file->getClientOriginalName()), '/');
                $basename = preg_replace('/[\p{C}]/u', '', pathinfo($name, PATHINFO_FILENAME)) ?: 'attachment';
                $path = $disk->putFileAs(self::DIRECTORY, $file, (string) Str::uuid(), 'private');
                if ($path === false) {
                    throw ValidationException::withMessages(['attachments' => __('store.attachment_failed')]);
                }

                $stored[] = [
                    'name' => mb_strcut($basename, 0, 170).'.'.$extension,
                    'path' => $path,
                ];
            }
        } catch (Throwable $exception) {
            $disk->delete(array_column($stored, 'path'));

            throw $exception;
        }

        return $stored;
    }
}
