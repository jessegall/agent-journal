<?php

declare(strict_types=1);

namespace Tests\Hooks\Counting;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\FilesystemManager;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\FilesystemOperator;
use Override;

/**
 * The disks of Laravel, which count the files they read and write.
 */
final class CountedDisks extends FilesystemManager
{
    public function __construct(Application $app, private readonly FileCounter $counter)
    {
        parent::__construct($app);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function createFlysystem(FilesystemAdapter $adapter, array $config): FilesystemOperator
    {
        $counted = new CountedDisk($adapter, $this->counter, $config['root'] ?? 'disk');

        return parent::createFlysystem($counted, $config);
    }
}
