<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\ChatStartData;
use Domain\Profiles\ProfilesDomain;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Override;

/**
 * The start of a chat about the script the address names.
 *
 * @implements PageResolver<ChatStartData>
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class ScriptChatStartDataResolver implements PageResolver
{
    public function __construct(
        private ScriptRequest $request,
        private CurrentActor $current,
        private AccountsApi $accounts,
    ) {}

    /**
     * The tab before there is a chat.
     */
    #[Override]
    public function resolve(): ChatStartData
    {
        $url = route('scripts.chat.store', $this->request->recordId());

        $usable = AccountFilters::readyFor($this->current->actor()->actorId());

        return ChatStartData::postingTo(
            $this->accounts->exists($usable),
            $url,
            title: __('scripts.chat_start.title'),
            purpose: __('scripts.chat_start.purpose'),
            placeholder: __('scripts.chat_start.placeholder'),
        );
    }
}
