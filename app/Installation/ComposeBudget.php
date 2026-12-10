<?php

declare(strict_types=1);

namespace App\Installation;

use App\Settings\Contracts\SettingsSource;
use App\Settings\CoreSettingCatalogue;
use App\Settings\ResourceLimitCatalogue;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;

/**
 * @deprecated
 */
final readonly class ComposeBudget
{
    private const array SERVICE_SHARES = [
        'app' => 3,
        'postgres' => 3,
        'queue' => 3,
        'web' => 1,
        'reverb' => 1,
        'dispatcher' => 1,
        'scheduler' => 1,
        'ticker' => 1,
        'share' => 1,
        'credentials' => 1,
        'redis' => 1,
    ];

    private const string PATH = 'storage/installation/resources/compose.json';

    public function __construct(
        private FileService $files,
        private SettingsSource $settings,
        private CoreSettingCatalogue $catalogue,
    ) {}

    public function write(): void
    {
        $services = $this->serviceLimits();
        $path = FilePath::in(RootFolder::Project, self::PATH);
        $configuration = json_encode(['services' => $services], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
        $this->files->write($path, $configuration."\n");
    }

    /** @return array<string, array{cpus: float, mem_limit: int}> */
    private function serviceLimits(): array
    {
        $declarations = $this->catalogue->resources;
        $cores = (float) $this->settings->decimal($declarations->journalCpu)->text;
        $memory = $this->settings->integer($declarations->journalMemory) * ResourceLimitCatalogue::BYTES_PER_GIGABYTE;
        $total = array_sum(self::SERVICE_SHARES);
        $services = [];

        foreach (self::SERVICE_SHARES as $service => $share) {
            $services[$service] = [
                'cpus' => floor($cores * $share * 1_000_000 / $total) / 1_000_000,
                'mem_limit' => intdiv($memory * $share, $total),
            ];
        }

        return $services;
    }
}
