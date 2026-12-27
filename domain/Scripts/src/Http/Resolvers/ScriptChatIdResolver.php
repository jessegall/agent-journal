<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Profiles\ProfilesDomain;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the chat beside a script the address names, and finds none when the chat is not about that script.
 *
 * @implements PageResolver<string>
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class ScriptChatIdResolver implements PageResolver
{
    public function __construct(
        private ScriptRequest $scripts,
        private ChatRequest $chatRequest,
        private LinkReader $links,
    ) {}

    /**
     * The id of the chat about the script.
     */
    #[Override]
    public function resolve(): string
    {
        $script = RecordReference::of($this->scripts->record());
        $chatId = $this->chatRequest->recordId();
        $chat = RecordReference::to(Inbox::class, $chatId);

        if (! $this->links->isLinked($script, $chat)) {
            throw new NotFoundHttpException();
        }

        return $chatId;
    }
}
