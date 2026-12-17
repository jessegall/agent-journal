<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\RepositoryPublicationStatus;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Optional;

/**
 * How far a publication came: the repository once it is made, and why it failed when it did.
 */
final class UpdateRepositoryPublicationData extends JournalData
{
    public function __construct(
        public readonly RepositoryPublicationStatus $status,
        #[Max(200)]
        public readonly string|Optional $repository = new Optional(),
        #[Present, Max(1000)]
        public readonly string $note = '',
    ) {}

    /**
     * The repository is made and the project's files go to it next.
     */
    public static function made(string $repository): self
    {
        return self::from(['status' => RepositoryPublicationStatus::Pushing, 'repository' => $repository]);
    }

    /**
     * The project's files are in the repository.
     */
    public static function published(): self
    {
        return self::from(['status' => RepositoryPublicationStatus::Published]);
    }

    /**
     * The publication failed, with why.
     */
    public static function failed(string $note): self
    {
        return self::from(['status' => RepositoryPublicationStatus::Failed, 'note' => $note]);
    }
}
