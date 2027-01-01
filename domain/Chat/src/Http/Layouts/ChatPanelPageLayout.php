<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Screens\Attributes\ParentPage;
use Domain\Chat\Http\Pages\ChatShowPage;
use Domain\Chat\Http\Requests\AgentMessagesRequest;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * A chat with one panel open beside it. Any domain adds a panel by registering its page, which extends this one, in its
 * domain class's child pages; the page sends what the panel shows as its own items.
 */
#[ParentPage(ChatShowPage::class)]
abstract class ChatPanelPageLayout extends ChatPageLayout
{
    /**
     * The message the panel should show when opened through a message link.
     *
     * @var ClosureLazy|Option<string>
     */
    #[Computed]
    #[TypeScriptType(Option::class.'<string>')]
    public ClosureLazy|Option $openedPanelMessageId {
        get => Lazy::closure($this->openedPanelMessageId(...));
    }

    /**
     * The message named by the panel address, including links with a query.
     *
     * @return Option<string>
     */
    private function openedPanelMessageId(): Option
    {
        $name = AgentMessagesRequest::OPENED_MESSAGE;

        $id = $this->chatRequest->route($name) ?? $this->chatRequest->query($name);

        if (is_string($id)) {
            return new Some($id);
        }

        return new None();
    }

    /**
     * The page itself is the open panel.
     *
     * @return Option<class-string<self>>
     */
    #[Override]
    protected function openPanelPage(): Option
    {
        return Some::create(static::class);
    }
}
