<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Enums\StateTone;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat of the user that is shared with another journal, with how the connection is.
 */
#[TypeScript]
final class SharedChatData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  string  $journal
     * @param  string  $invitedBy
     * @param  string  $agents  what the agents of the other journal may do in it
     * @param  string  $state
     * @param  StateTone  $tone
     * @param  Option<string>  $endedAt
     * @param  Option<string>  $endsAt  when it ends for good for want of a connection
     * @param  Option<PageActionData>  $leave  none once it ended
     * @param  Option<PageActionData>  $again  invites to it anew once it ended, for the one who invited before
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $journal,
        public readonly string $invitedBy,
        public readonly string $agents,
        public readonly string $state,
        public readonly StateTone $tone,
        public readonly Option $endedAt,
        public readonly Option $endsAt,
        #[WithCastAndTransformer(OptionCast::class, PageActionData::class)]
        public readonly Option $leave,
        #[WithCastAndTransformer(OptionCast::class, PageActionData::class)]
        public readonly Option $again,
    ) {}
}
