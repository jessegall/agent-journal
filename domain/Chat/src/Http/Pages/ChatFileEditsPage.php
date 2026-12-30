<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Options\Some;
use App\Engine\Sessions\Events\FileChangeEvent;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Data\ChatEditedFileData;
use Domain\Chat\Data\ChatFileEditDetailsData;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Requests\ChatFileEditsRequest;
use Domain\Chat\Http\Resolvers\ChatFileEditsDataResolver;
use Inertia\Inertia;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with its File edits panel beside it.
 */
#[TypeScript]
#[PageRequest(ChatFileEditsRequest::class)]
#[PanelComponent('components/display/ChatFileEditPanel')]
#[ChildScreen('file-edits', 'chats.file-edits', 'chat.pages.file_edits.label', Icon::File, 90)]
#[EmptyNotice('chat.pages.file_edits.empty_notice.title', 'chat.pages.file_edits.empty_notice.text')]
final class ChatFileEditsPage extends ChatPanelPageLayout
{
    /**
     * The least time between two reads of the files while an agent edits one after the other.
     */
    private const int PAUSE_MILLISECOND_MINIMUM = 1000;

    #[Hidden, FromContainer(ChatFileEditsDataResolver::class)]
    public ChatFileEditsDataResolver $fileEdits;

    /**
     * The files of the project the chat's agents changed, the newest first, read again with each new edit.
     *
     * @var list<ChatEditedFileData>
     */
    #[DataCollectionOf(ChatEditedFileData::class)]
    #[DataResolver(
        ChatFileEditsDataResolver::class,
        reloadSignals: [FileChangeEvent::class],
        reloadPauseMilliseconds: new Some(self::PAUSE_MILLISECOND_MINIMUM),
    )]
    public LiveProp|array $items;

    /**
     * Changed lines for the files opened by the viewer.
     *
     * @var OptionalProp|list<ChatFileEditDetailsData>
     */
    #[Computed, DataCollectionOf(ChatFileEditDetailsData::class)]
    public OptionalProp|array $fileEditDetails {
        get => Inertia::optional($this->fileEdits->details(...));
    }
}
