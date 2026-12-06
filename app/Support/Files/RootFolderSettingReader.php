<?php

declare(strict_types=1);

namespace App\Support\Files;

use App\Support\Files\Enums\RootFolder;
use Illuminate\Contracts\Config\Repository;

/**
 * The folder on the host each root folder's setting names, read when the root folder is used; none when the setting is empty.
 */
final readonly class RootFolderSettingReader
{
    public function __construct(private Repository $config) {}

    public function configuredRoot(RootFolder $folder): string|null
    {
        $configured = $this->config->get($folder->rootSetting());

        if (! is_string($configured) || $configured === '') {
            return null;
        }

        return $configured;
    }
}
