<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Projects\Dto\ImportDestination;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The new status of an import, and why it failed when it did.
 */
final class UpdateRepositoryImportData extends CommandData
{
    /**
     * @param  RepositoryImportStatus  $status
     * @param  Option<string>  $note  why the import failed; left out while it did not
     */
    public function __construct(
        public readonly RepositoryImportStatus $status,
        #[Max(1000)]
        public readonly Option $note,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  RepositoryImportStatus  $status
     * @param  string|Option<string>|null  $note
     * @return static
     */
    public static function new(RepositoryImportStatus $status, string|Option|null $note = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The end of an import whose repository was cloned whole.
     */
    public static function cloned(): self
    {
        return self::new(RepositoryImportStatus::Cloned);
    }

    /**
     * The end of an import that failed, with why.
     */
    public static function failed(string $note): self
    {
        return self::new(RepositoryImportStatus::Failed, $note);
    }

    /**
     * The end of an import whose volume could not be made, with the reason its work gave, if any.
     */
    public static function fromImportDestination(ImportDestination $destination): self
    {
        return self::new(RepositoryImportStatus::Failed, $destination->outcome);
    }

    /**
     * The value with only its status given.
     */
    public static function fromRepositoryImportStatus(RepositoryImportStatus $status): self
    {
        return self::new(status: $status);
    }
}
