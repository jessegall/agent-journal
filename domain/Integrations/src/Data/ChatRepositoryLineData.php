<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Chat\ChatDomain;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of the repositories the agents of a chat reach.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatRepositoryLineData extends JournalData
{
    /**
     * @param  string  $key
     * @param  Option<string>  $owner  what stands softer before the name, such as "acme/"
     * @param  string  $name
     * @param  Option<string>  $line  the account it is reached with, when that says something
     * @param  Option<string>  $note  why it is there, or since when
     * @param  Option<PageActionData>  $remove
     * @param  Option<PageActionData>  $undo  puts it back once it was removed
     * @param  Option<PageActionData>  $ask  asks the user whose account it needs
     */
    public function __construct(
        public readonly string $key,
        public readonly Option $owner,
        public readonly string $name,
        public readonly Option $line,
        public readonly Option $note,
        public readonly Option $remove,
        public readonly Option $undo,
        public readonly Option $ask,
    ) {}
}
