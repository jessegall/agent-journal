<?php

declare(strict_types=1);

namespace App\Engine\Storage\Sources;

use App\Engine\Storage\Contracts\StorageSource;
use App\Engine\Storage\Dto\StorageShare;
use App\Engine\Storage\Enums\StorageKind;
use Illuminate\Database\ConnectionInterface;
use Override;

/**
 * The database of the journal.
 */
final readonly class DatabaseStorage implements StorageSource
{
    public function __construct(private ConnectionInterface $database) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function storageShares(): array
    {
        $bytes = (int) $this->database->scalar('select pg_database_size(current_database())');

        return [StorageShare::measuredNow(StorageKind::Database, $bytes)];
    }
}
