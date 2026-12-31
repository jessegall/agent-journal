<?php

declare(strict_types=1);

namespace Domain\Code\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatHeaderSource;
use Domain\Code\Support\ChatProjectReader;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Override;

/**
 * Adds Code to the header of a chat whose agent works in a project.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatCodeButton implements ChatHeaderSource
{
    public function __construct(private ChatProjectReader $projects) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actionIn(InboxContract $chat): Option
    {
        $href = route('code.chat', ['inbox' => $chat->id]);

        return $this->projects->projectOf($chat->id)
            ->map(static fn (): PageActionData => PageActionData::visit(__('code.menu.open'), $href)->withIcon(Icon::Code));
    }
}
