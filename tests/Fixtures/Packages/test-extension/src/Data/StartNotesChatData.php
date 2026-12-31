<?php

declare(strict_types=1);

namespace Domain\TestExtension\Data;

use App\Engine\Data\CommandData;
use Domain\Core\Inboxes\Enums\InboxListing;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Optional;

/**
 * Where the agent of a chat about the notes works, the profile it works by, and whether it stands in the lists.
 */
final class StartNotesChatData extends CommandData
{
    public function __construct(
        #[Ulid]
        public readonly string $project,
        #[Ulid]
        public readonly string|Optional $profile = new Optional(),
        public readonly InboxListing $listing = InboxListing::Listed,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string $project,
        string|Optional $profile = new Optional(),
        InboxListing $listing = InboxListing::Listed,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
