<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A tab about a record no chat is about yet: what its chat is for, and the box whose first message starts that chat, or the
 * way to an account when there is none.
 */
#[TypeScript]
final class ChatStartData extends JournalData
{
    public function __construct(
        public readonly PageNoticeData $notice,
        public readonly string $placeholder,
        public readonly string $sendLabel,
        public readonly string $url,
        public readonly bool $hasAccount,
        public readonly string $addAccountLabel,
        public readonly string $addAccountHref,
    ) {}

    /**
     * The start of a chat whose first message is posted to the address.
     */
    public static function postingTo(
        Actor $actor,
        string $url,
        string $title,
        string $purpose,
        string $placeholder,
    ): self {
        $hasAccount = Account::query()->held()->allowedFor($actor->actorId())->exists();

        $noAccount = __('chat.chat_start.no_account');
        $text = $hasAccount ? $purpose : $noAccount;

        return self::from([
            'notice' => PageNoticeData::of(Icon::Speech, $title, $text),
            'placeholder' => $placeholder,
            'sendLabel' => __('chat.chat_start.send_label'),
            'url' => $url,
            'hasAccount' => $hasAccount,
            'addAccountLabel' => __('chat.chat_start.add_account_label'),
            'addAccountHref' => route('accounts.index'),
        ]);
    }
}
