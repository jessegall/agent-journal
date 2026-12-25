<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\ReaderChoiceData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an account is in the chats of its user: in new ones, and in each that uses it.
 */
#[TypeScript]
final class AccountChatsData extends JournalData
{
    /**
     * @param  string  $newChats  what it is in a chat that starts from now on
     * @param  list<ReaderChoiceData>  $choices  what its user can make of that; none for anyone else
     * @param  list<AccountChatLineData>  $lines
     * @param  int  $count  how many chats use it
     * @param  list<AccountRequestLineData>  $requests  what waits for an answer of its user
     * @param  list<AccountGrantLineData>  $grants  what others reach with it
     * @param  Option<AccountUpdatesData>  $updates  whether updates of the journal use it; none while its user has nothing to choose
     * @param  Option<string>  $notice  that its service is off for the whole journal; none while it is on
     */
    public function __construct(
        public readonly string $newChats,
        #[DataCollectionOf(ReaderChoiceData::class)]
        public readonly array $choices,
        #[DataCollectionOf(AccountChatLineData::class)]
        public readonly array $lines,
        public readonly int $count,
        #[DataCollectionOf(AccountRequestLineData::class)]
        public readonly array $requests,
        #[DataCollectionOf(AccountGrantLineData::class)]
        public readonly array $grants,
        public readonly Option $updates,
        public readonly Option $notice,
    ) {}
}
