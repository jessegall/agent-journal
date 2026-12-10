<?php

declare(strict_types=1);

namespace App\Deprecated\Http;

use App\Deprecated\Http\Requests\Services\Dtos\EngineUsageSnapshot;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;

/**
 * @deprecated
 */
final readonly class EngineUsageReader
{
    private const string PATH = 'storage/installation/service-usage.json';

    public function __construct(private FileService $files) {}

    public function read(): EngineUsageSnapshot
    {
        $file = FilePath::in(RootFolder::Project, self::PATH);

        return $this->files->readWhenPresent($file)
            ->map(EngineUsageSnapshot::decode(...))
            ->getOrCall(EngineUsageSnapshot::none(...));
    }
}
