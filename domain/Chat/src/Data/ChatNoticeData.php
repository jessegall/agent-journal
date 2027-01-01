<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Carbon\CarbonImmutable;
use Domain\Chat\Dto\ChatNotice;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The line above a chat that says what keeps its agent from going on, with what the user does about it.
 */
#[TypeScript]
final class ChatNoticeData extends JournalData
{
    /**
     * @param  string  $text
     * @param  Option<string>  $detail  what the user compares before they press, such as a code
     * @param  Option<string>  $command  what the user runs in a terminal
     * @param  Option<PageActionData>  $action  the button that solves it
     * @param  Option<PageActionData>  $refusal  the quiet button beside it that refuses it
     * @param  bool  $isBusy  whether what the button started is still on its way
     * @param  Option<string>  $blocker  why a button is not there, in its place
     * @param  Option<ChatNoticeChoiceData>  $choice  the dialog that asks the user to choose; none for the line alone
     * @param  Option<CarbonImmutable>  $since  the moment the page writes where the line says :since
     */
    public function __construct(
        public readonly string $text,
        public readonly Option $detail,
        public readonly Option $command,
        public readonly Option $action,
        public readonly Option $refusal,
        public readonly bool $isBusy,
        public readonly Option $blocker,
        public readonly Option $choice,
        #[LiteralTypeScriptType('string | null')]
        public readonly Option $since,
    ) {}

    /**
     * The line of the notice.
     */
    public static function fromChatNotice(ChatNotice $notice): self
    {
        return new self(
            $notice->text,
            $notice->detail,
            $notice->command,
            $notice->action,
            $notice->refusal,
            $notice->isBusy,
            $notice->blocker,
            $notice->choice,
            $notice->since,
        );
    }
}
