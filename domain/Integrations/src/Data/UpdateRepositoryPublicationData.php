<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\RepositoryPublicationStatus;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * How far a publication came: the repository once it is made, and why it failed when it did.
 */
final class UpdateRepositoryPublicationData extends CommandData
{
    /**
     * @param  RepositoryPublicationStatus  $status
     * @param  string|Optional  $repository
     * @param  Option<string>  $note  why the publication failed; left out while it did not
     */
    public function __construct(
        public readonly RepositoryPublicationStatus $status,
        #[Max(200)]
        public readonly string|Optional $repository = new Optional(),
        #[Max(1000)]
        public readonly Option $note = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  RepositoryPublicationStatus  $status
     * @param  string|Optional  $repository
     * @param  string|Option<string>|null  $note
     * @return static
     */
    public static function new(
        RepositoryPublicationStatus $status,
        string|Optional $repository = new Optional(),
        string|Option|null $note = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The repository is made and the project's files go to it next.
     */
    public static function made(string $repository): self
    {
        return self::new(RepositoryPublicationStatus::Pushing, $repository);
    }

    /**
     * The project's files are in the repository.
     */
    public static function published(): self
    {
        return self::new(RepositoryPublicationStatus::Published);
    }

    /**
     * The publication failed, with why.
     */
    public static function failed(string $note): self
    {
        return self::new(RepositoryPublicationStatus::Failed, note: $note);
    }
}
