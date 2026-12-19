<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Projects\Dto\ImportDestination;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The new status of an import, and why it failed when it did.
 */
final class UpdateRepositoryImportData extends JournalData
{
    /**
     * @param  RepositoryImportStatus  $status
     * @param  Option<string>  $note  why the import failed; left out while it did not
     */
    public function __construct(
        public readonly RepositoryImportStatus $status,
        #[Max(1000)]
        public readonly Option $note = new None(),
    ) {}

    /**
     * The value with only its status given.
     */
    public static function fromRepositoryImportStatus(RepositoryImportStatus $status): self
    {
        return self::from(['status' => $status]);
    }

    /**
     * The end of an import whose repository was cloned whole.
     */
    public static function cloned(): self
    {
        return self::from(['status' => RepositoryImportStatus::Cloned]);
    }

    /**
     * The end of an import that failed, with why.
     */
    public static function failed(string $note): self
    {
        return self::from([
            'status' => RepositoryImportStatus::Failed,
            'note' => $note,
        ]);
    }

    /**
     * The end of an import whose volume could not be made, with the reason its work gave, if any.
     */
    public static function fromImportDestination(ImportDestination $destination): self
    {
        return self::from([
            'status' => RepositoryImportStatus::Failed,
            'note' => $destination->outcome,
        ]);
    }
}
