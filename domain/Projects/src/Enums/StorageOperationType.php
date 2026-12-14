<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Jobs\CopyFilesIntoVolume;
use Domain\Projects\Jobs\DeleteProjectVolume;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Jobs\RestoreBackupIntoVolume;
use Domain\Projects\Jobs\SendFirstProjectTransfer;
use Domain\Projects\Jobs\SendProjectTransfer;
use Domain\Projects\Jobs\StorageJob;
use Domain\Projects\Jobs\UnlinkProjectFolder;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * What a piece of work on storage does.
 */
enum StorageOperationType: string
{
    use ComparesSelf;
    case PrepareVolume = 'prepare-volume';
    case PrepareCheckout = 'prepare-checkout';
    case Unlink = 'unlink';
    case Fill = 'fill';
    case MoveIntoVolume = 'move-into-volume';
    case Backup = 'backup';
    case Restore = 'restore';
    case Delete = 'delete';
    case Copy = 'copy';
    case Transfer = 'transfer';
    case FirstTransfer = 'first-transfer';

    /**
     * The job that does the work of the operation; none for one another domain does, such as filling a volume.
     *
     * @param  string  $projectId
     * @param  string  $operationId
     * @return Option<StorageJob>
     */
    public function jobFor(string $projectId, string $operationId): Option
    {
        return match ($this) {
            self::PrepareVolume => new Some(new PrepareProjectVolume($projectId, $operationId)),
            self::PrepareCheckout => new Some(new PrepareProjectCheckout($projectId, $operationId)),
            self::Unlink => new Some(new UnlinkProjectFolder($projectId, $operationId)),
            self::Fill => None::create(),
            self::MoveIntoVolume => new Some(new CopyFilesIntoVolume($projectId, $operationId)),
            self::Backup => new Some(new BackUpProjectStorage($projectId, $operationId)),
            self::Restore => new Some(new RestoreBackupIntoVolume($projectId, $operationId)),
            self::Delete => new Some(new DeleteProjectVolume($projectId, $operationId)),
            self::Copy => new Some(new CopyFilesIntoVolume($projectId, $operationId)),
            self::Transfer => new Some(new SendProjectTransfer($projectId, $operationId)),
            self::FirstTransfer => new Some(new SendFirstProjectTransfer($projectId, $operationId)),
        };
    }

    /**
     * Whether the storage goes once the work is done.
     */
    public function removesStorage(): bool
    {
        return $this === self::Unlink || $this === self::Delete;
    }
}
