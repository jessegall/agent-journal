<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ScriptChatStartData;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\ScriptsDomain;
use Override;

/**
 * The start of a chat about the script the address names.
 *
 * @implements PageResolver<ScriptChatStartData>
 */
#[RequiresOptionalDomain(ScriptsDomain::class)]
final readonly class ScriptChatStartDataResolver implements PageResolver
{
    public function __construct(private ScriptRequest $request) {}

    /**
     * The tab before there is a chat.
     */
    #[Override]
    public function resolve(): ScriptChatStartData
    {
        $hasAccount = Account::query()->held()->exists();

        $notice = PageNoticeData::from([
            'icon' => Icon::Speech,
            'title' => __('chat.script_start.title'),
            'text' => $hasAccount ? __('chat.script_start.purpose') : __('chat.script_start.no_account'),
        ]);

        return ScriptChatStartData::from([
            'notice' => $notice,
            'placeholder' => __('chat.script_start.placeholder'),
            'sendLabel' => __('chat.script_start.send_label'),
            'url' => route('scripts.chat.store', $this->request->recordId()),
            'hasAccount' => $hasAccount,
            'addAccountLabel' => __('chat.script_start.add_account_label'),
            'addAccountHref' => route('accounts.index'),
        ]);
    }
}
