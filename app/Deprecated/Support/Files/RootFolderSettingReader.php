<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files;

use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Contracts\Config\Repository;

/**
 * The folder on the host each root folder's setting names, read when the root folder is used; none when the setting is empty.
 *
 * @deprecated
 */
final readonly class RootFolderSettingReader
{
    public function __construct(private Repository $config) {}

    public function configuredRoot(RootFolder $folder): string|null
    {
        $configured = $this->config->get($folder->rootSetting());

        if ($this->hasNoConfiguredFolder($configured)) {
            return null;
        }

        return $configured;
    }

    /** @phpstan-assert-if-false =string $configured */
    private function hasNoConfiguredFolder(mixed $configured): bool
    {
        return ! is_string($configured) || $configured === '';
    }
}
