<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * The new status of an import, and why it failed when it did.
 */
final class UpdateRepositoryImportData extends JournalData
{
    public function __construct(
        public readonly RepositoryImportStatus $status,
        #[Present, Max(1000)]
        public readonly string $note = '',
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
        return self::from(['status' => RepositoryImportStatus::Failed, 'note' => $note]);
    }
}
