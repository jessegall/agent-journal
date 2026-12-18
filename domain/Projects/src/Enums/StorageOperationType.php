<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Jobs\CopyFilesIntoVolume;
use Domain\Projects\Jobs\DeleteProjectVolume;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Domain\Projects\Jobs\RestoreBackupIntoVolume;
use Domain\Projects\Jobs\SendFirstProjectTransfer;
use Domain\Projects\Jobs\SendProjectTransfer;
use Domain\Projects\Jobs\StorageJob;
use Domain\Projects\Jobs\UnlinkProjectFolder;

/**
 * What a piece of work on storage does.
 */
enum StorageOperationType: string
{
    use ComparesSelf;
    case PrepareVolume = 'prepare-volume';
    case PrepareCheckout = 'prepare-checkout';
    case PrepareRepository = 'prepare-repository';
    case Unlink = 'unlink';
    case Fill = 'fill';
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
            self::PrepareRepository => new Some(new PrepareProjectRepository($projectId, $operationId)),
            self::Unlink => new Some(new UnlinkProjectFolder($projectId, $operationId)),
            self::Fill => None::create(),
            self::Backup => new Some(new BackUpProjectStorage($projectId, $operationId)),
            self::Restore => new Some(new RestoreBackupIntoVolume($projectId, $operationId)),
            self::Delete => new Some(new DeleteProjectVolume($projectId, $operationId)),
            self::Copy => new Some(new CopyFilesIntoVolume($projectId, $operationId)),
            self::Transfer => new Some(new SendProjectTransfer($projectId, $operationId)),
            self::FirstTransfer => new Some(new SendFirstProjectTransfer($projectId, $operationId)),
        };
    }

    /**
     * What the project's page says when the work failed.
     */
    public function failedLabel(): string
    {
        return match ($this) {
            self::PrepareVolume, self::PrepareCheckout, self::PrepareRepository => __('projects.storage_operation_type.failed_label.prepare'),
            self::Unlink => __('projects.storage_operation_type.failed_label.unlink'),
            self::Fill, self::Copy => __('projects.storage_operation_type.failed_label.copy'),
            self::Backup => __('projects.storage_operation_type.failed_label.backup'),
            self::Restore => __('projects.storage_operation_type.failed_label.restore'),
            self::Delete => __('projects.storage_operation_type.failed_label.delete'),
            self::Transfer, self::FirstTransfer => __('projects.storage_operation_type.failed_label.transfer'),
        };
    }

    /**
     * Whether the work brings in files from a user's machine.
     */
    public function isTransfer(): bool
    {
        return $this->isOneOf(self::Transfer, self::FirstTransfer);
    }

    /**
     * Whether the storage goes once the work is done.
     */
    public function removesStorage(): bool
    {
        return $this === self::Unlink || $this === self::Delete;
    }
}
