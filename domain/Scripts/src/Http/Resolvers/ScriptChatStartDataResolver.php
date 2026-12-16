<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\ChatStartData;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Override;

/**
 * The start of a chat about the script the address names.
 *
 * @implements PageResolver<ChatStartData>
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ScriptChatStartDataResolver implements PageResolver
{
    public function __construct(private ScriptRequest $request) {}

    /**
     * The tab before there is a chat.
     */
    #[Override]
    public function resolve(): ChatStartData
    {
        $hasAccount = Account::query()->held()->exists();

        $notice = PageNoticeData::from([
            'icon' => Icon::Speech,
            'title' => __('scripts.chat_start.title'),
            'text' => $hasAccount ? __('scripts.chat_start.purpose') : __('scripts.chat_start.no_account'),
        ]);

        return ChatStartData::from([
            'notice' => $notice,
            'placeholder' => __('scripts.chat_start.placeholder'),
            'sendLabel' => __('scripts.chat_start.send_label'),
            'url' => route('scripts.chat.store', $this->request->recordId()),
            'hasAccount' => $hasAccount,
            'addAccountLabel' => __('scripts.chat_start.add_account_label'),
            'addAccountHref' => route('accounts.index'),
        ]);
    }
}
