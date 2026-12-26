<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Chat\Data\ChatEditedFileData;
use Domain\Chat\Data\ChatFileEditDetailsData;
use Domain\Chat\Http\Layouts\StartedAgentTabPageLayout;
use Domain\Chat\Http\Requests\StartedAgentFilesRequest;
use Domain\Chat\Http\Resolvers\StartedAgentFilesResolver;
use Inertia\Inertia;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * The files tab of a child agent beside its chat.
 */
#[ChildScreen('files', 'chats.subagents.files', 'chat.frontend.reader.started_agent_reader.files', Icon::File, 40)]
#[PageRequest(StartedAgentFilesRequest::class)]
final class StartedAgentFilesPage extends StartedAgentTabPageLayout
{
    #[Hidden, FromContainer(StartedAgentFilesResolver::class)]
    public StartedAgentFilesResolver $files;

    /**
     * The files the child agent changed.
     *
     * @var LiveProp|list<ChatEditedFileData>
     */
    #[Computed, DataCollectionOf(ChatEditedFileData::class)]
    #[TypeScriptType('list<'.ChatEditedFileData::class.'>')]
    public LiveProp|array $childFiles {
        get => $this->liveOfChild($this->files->resolve(...));
    }

    /**
     * Changed lines for the child agent's files opened by the viewer.
     *
     * @var OptionalProp|list<ChatFileEditDetailsData>
     */
    #[Computed, DataCollectionOf(ChatFileEditDetailsData::class)]
    public OptionalProp|array $fileEditDetails {
        get => Inertia::optional($this->files->details(...));
    }
}
