<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat that uses an account, on the page of that account.
 */
#[TypeScript]
final class AccountChatLineData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $name
     * @param  Option<string>  $line  the repositories it reaches; none when that says nothing
     * @param  string  $access  what its agents may do with the account
     * @param  Option<string>  $href  opens the chat; none for a line that stands for several
     * @param  Option<PageActionData>  $limit  what can be done with several at once
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly Option $line,
        public readonly string $access,
        public readonly Option $href,
        public readonly Option $limit = new None(),
    ) {}
}
