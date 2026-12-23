<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\JournalLinks\Models\JournalLink;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An invite as it is sent out, without anything of its code.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class JournalInviteResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $journalLinkId
     * @param  string  $label
     * @param  string  $codeDigest  names the code; it is never sent out
     * @param  Carbon  $expiresAt
     * @param  Option<string>  $withdrawnAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<JournalLinkResource>  $journalLink
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $journalLinkId,
        public readonly string $label,
        #[Hidden]
        public readonly string $codeDigest,
        public readonly Carbon $expiresAt,
        public readonly Option $withdrawnAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(JournalLink::class)]
        public readonly Option $journalLink,
    ) {}
}
