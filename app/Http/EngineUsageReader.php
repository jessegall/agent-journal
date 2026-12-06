<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Requests\Services\Dtos\EngineUsageSnapshot;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;

final readonly class EngineUsageReader
{
    private const string PATH = 'storage/installation/service-usage.json';

    public function __construct(private FileService $files) {}

    public function read(): EngineUsageSnapshot
    {
        $file = FilePath::in(RootFolder::Project, self::PATH);

        return $this->files->readWhenPresent($file)
            ->map($this->decode(...))
            ->getOrCall(EngineUsageSnapshot::none(...));
    }

    private function decode(string $bytes): EngineUsageSnapshot
    {
        return EngineUsageSnapshot::from(json_decode($bytes, true, flags: JSON_THROW_ON_ERROR));
    }
}
