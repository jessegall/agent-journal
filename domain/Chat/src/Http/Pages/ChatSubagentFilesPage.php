<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Chat\Data\ChatEditedFileData;
use Domain\Chat\Data\ChatFileEditDetailsData;
use Domain\Chat\Http\Layouts\ChatSubagentTabPageLayout;
use Domain\Chat\Http\Requests\ChatSubagentFilesRequest;
use Domain\Chat\Http\Resolvers\SubagentFilesResolver;
use Inertia\Inertia;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * The files tab of a subagent beside its chat.
 */
#[ChildScreen('files', 'chats.subagents.files', 'chat.frontend.reader.subagent_reader.files', Icon::File, 40)]
#[PageRequest(ChatSubagentFilesRequest::class)]
final class ChatSubagentFilesPage extends ChatSubagentTabPageLayout
{
    #[Hidden, FromContainer(SubagentFilesResolver::class)]
    public SubagentFilesResolver $files;

    /**
     * The files the subagent changed.
     *
     * @var LiveProp|list<ChatEditedFileData>
     */
    #[Computed, DataCollectionOf(ChatEditedFileData::class)]
    #[TypeScriptType('list<'.ChatEditedFileData::class.'>')]
    public LiveProp|array $subagentFiles {
        get => $this->liveOfSubagent($this->files->resolve(...));
    }

    /**
     * Changed lines for the subagent's files opened by the viewer.
     *
     * @var OptionalProp|list<ChatFileEditDetailsData>
     */
    #[Computed, DataCollectionOf(ChatFileEditDetailsData::class)]
    public OptionalProp|array $fileEditDetails {
        get => Inertia::optional($this->files->details(...));
    }
}
