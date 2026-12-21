<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Data\ChatFileEditDetailsData;
use Domain\Chat\Http\Layouts\ChatSubagentTabPageLayout;
use Inertia\Inertia;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * The files tab of a subagent beside its chat.
 */
#[ChildScreen('files', 'chats.subagents.files', 'chat.frontend.reader.subagent_reader.files', Icon::File, 40)]
final class ChatSubagentFilesPage extends ChatSubagentTabPageLayout
{
    /**
     * Changed lines for the subagent's files opened by the viewer.
     *
     * @var OptionalProp|list<ChatFileEditDetailsData>
     */
    #[Computed, DataCollectionOf(ChatFileEditDetailsData::class)]
    public OptionalProp|array $fileEditDetails {
        get => Inertia::optional($this->subagents->fileEditDetails(...));
    }
}
