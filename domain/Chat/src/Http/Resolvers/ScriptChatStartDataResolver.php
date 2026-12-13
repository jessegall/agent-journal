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
    private const string NO_ACCOUNT = 'Add an account first, so an agent has something to run on.';

    private const string PURPOSE = 'Say what this script must do. An agent writes it and tests it. Nothing runs until you save it.';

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
            'title' => 'Write it together',
            'text' => $hasAccount ? self::PURPOSE : self::NO_ACCOUNT,
        ]);

        return ScriptChatStartData::from([
            'notice' => $notice,
            'placeholder' => 'What must this script do?',
            'sendLabel' => 'Send',
            'url' => route('scripts.chat.store', $this->request->recordId()),
            'hasAccount' => $hasAccount,
            'addAccountLabel' => 'Add an account',
            'addAccountHref' => route('accounts.index'),
        ]);
    }
}
