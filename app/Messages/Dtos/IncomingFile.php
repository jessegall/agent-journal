<?php

declare(strict_types=1);

namespace App\Messages\Dtos;

use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Dto;

/**
 * A file a request brought, still in the machine's temporary folder: where it lies, the name its sender gave it, its
 * type and its size in bytes.
 *
 * @deprecated
 */
final class IncomingFile extends Dto
{
    public function __construct(
        public readonly string $temporaryPath,
        public readonly string $name,
        public readonly string $mimeType,
        public readonly int $size,
    ) {}

    public static function fromUploadedFile(UploadedFile $file): self
    {
        return self::from([
            'temporaryPath' => (string) $file->getRealPath(),
            'name' => $file->getClientOriginalName(),
            'mimeType' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => (int) $file->getSize(),
        ]);
    }
}
