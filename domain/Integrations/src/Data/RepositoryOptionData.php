<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Chat\ChatDomain;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One repository, or every one of an owner, to put on the list of a chat.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class RepositoryOptionData extends JournalData
{
    /**
     * @param  string  $repository  what is sent: owner/name, or the owner alone
     * @param  string  $label
     * @param  bool  $isWholeOwner
     * @param  Option<string>  $line  since when, or what it covers
     * @param  Option<string>  $note
     * @param  Option<string>  $removeHref  takes it off the list; none for who may not, or when it is not on it
     * @param  bool  $isListed
     */
    public function __construct(
        public readonly string $repository,
        public readonly string $label,
        public readonly bool $isWholeOwner,
        public readonly Option $line,
        public readonly Option $note,
        public readonly Option $removeHref,
        public readonly bool $isListed,
    ) {}
}
