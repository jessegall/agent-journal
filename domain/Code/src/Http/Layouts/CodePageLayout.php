<?php

declare(strict_types=1);

namespace Domain\Code\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Data\TextWordsOfferData;
use App\Http\Menus\Data\MenuData;
use App\Http\Pages\PageObject;
use App\Http\Screens\Contracts\Screen;
use App\Http\Support\TextWordsOfferReader;
use Domain\Code\Contracts\CodeRequest;
use Domain\Code\Data\CodeAnswerData;
use Domain\Code\Data\CodeChatPlaceData;
use Domain\Code\Data\CodePlaceData;
use Domain\Code\Data\CodeProjectData;
use Domain\Code\Data\CodeReadLimitsData;
use Domain\Code\Data\CodeWordsData;
use Domain\Code\Events\CodeCommentEvent;
use Domain\Code\Http\Menus\CodeTabMenu;
use Domain\Code\Jobs\ReadProjectFiles;
use Domain\Code\Jobs\SearchProjectFiles;
use Domain\Code\Models\CodeComment;
use Domain\Code\Support\CodeTalkReader;
use Domain\Code\Support\EditorChatReader;
use Domain\Code\Support\KeptAnswers;
use Domain\Code\Support\ProjectSearches;
use Domain\Core\Inboxes\Contracts\MessageContentEvent;
use Domain\Core\Inboxes\Contracts\MessageCountEvent;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectFileReader;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Models\Project;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Collection;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The editor of a project on the whole screen, without the journal's sidebar. The page itself reads no file: the editor
 * asks for each folder and file, a job reads them, and each comes in a broadcast.
 */
#[TypeScript]
abstract class CodePageLayout extends PageObject implements Screen
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Hidden, FromContainer(Dispatcher::class)]
    public Dispatcher $jobs;

    #[Hidden, FromContainer(KeptAnswers::class)]
    public KeptAnswers $kept;

    #[Hidden, FromContainer(ProjectSearches::class)]
    public ProjectSearches $searches;

    #[Hidden, FromContainer(ProjectFileReader::class)]
    public ProjectFileReader $files;

    #[Hidden, FromContainer(EditorChatReader::class)]
    public EditorChatReader $chats;

    #[Hidden, FromContainer(TextWordsOfferReader::class)]
    public TextWordsOfferReader $offers;

    #[Hidden, FromContainer(CodeTalkReader::class)]
    public CodeTalkReader $talks;

    /**
     * The name of the page, for the browser's tab.
     */
    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->title());
    }

    /**
     * The shell leaves the whole screen to the page.
     */
    #[Computed]
    public ClosureLazy|bool $isFullScreen {
        get => Lazy::closure(static fn (): bool => true);
    }

    /**
     * Where the editor is open, with the way out.
     */
    #[Computed]
    public ClosureLazy|CodePlaceData $place {
        get => Lazy::closure(fn (): CodePlaceData => $this->place());
    }

    /**
     * How much one request for folders and files may ask.
     */
    #[Computed]
    public ClosureLazy|CodeReadLimitsData $readLimits {
        get => Lazy::closure(static fn (): CodeReadLimitsData => CodeReadLimitsData::from([
            'mostFolders' => CodeRequest::MOST_FOLDERS,
            'mostFiles' => CodeRequest::MOST_FILES,
        ]));
    }

    /**
     * The menu of an open file's tab.
     */
    #[Computed]
    public ClosureLazy|MenuData $tabMenu {
        get => Lazy::closure(static fn (): MenuData => CodeTabMenu::everyChoice());
    }

    /**
     * The project whose files are shown; none for a chat without one.
     *
     * @var ClosureLazy|Option<CodeProjectData>
     */
    #[Computed]
    public ClosureLazy|Option $project {
        get => DataResolver::lazyReadOf($this->readProject(...));
    }

    /**
     * The chat that goes with the editor; none without a project or without chats.
     *
     * @var ClosureLazy|Option<CodeChatPlaceData>
     */
    #[Computed]
    public ClosureLazy|Option $chatPlace {
        get => DataResolver::lazyReadOf($this->readChatPlace(...));
    }

    /**
     * What other domains offer for chosen lines, such as a task.
     *
     * @var ClosureLazy|list<TextWordsOfferData>
     */
    #[Computed]
    #[DataCollectionOf(TextWordsOfferData::class)]
    public ClosureLazy|array $wordsOffers {
        get => Lazy::closure($this->readWordsOffers(...));
    }

    /**
     * The comments not dealt with on the open file, each followed by its answers; read again as an answer comes.
     *
     * @var LiveProp|list<CodeWordsData>
     */
    #[Computed]
    #[DataCollectionOf(CodeWordsData::class)]
    public LiveProp|array $comments {
        get => DataResolver::liveReadWithLateEvents($this->readComments(...), $this->commentSignals(...));
    }

    /**
     * Whether the folders and files the editor asks for are being read; asking for this value has them read.
     */
    #[Computed]
    public OptionalProp|bool $isReading {
        get => new OptionalProp($this->startReading(...));
    }

    /**
     * Whether the files are being searched by name; asking for this value starts the search, or gives it up.
     */
    #[Computed]
    public OptionalProp|bool $isSearching {
        get => new OptionalProp($this->startSearching(...));
    }

    /**
     * Whether the journal has the program that reads files; read again when it arrives, so an open editor reads again.
     */
    #[Computed]
    public LiveProp|bool $hasProgram {
        get => DataResolver::liveReadWithLateSignals($this->files->hasProgram(...), $this->files->programSignals(...));
    }

    /**
     * The folders and files that were read and were too big for a broadcast.
     *
     * @var OptionalProp|list<CodeAnswerData>
     */
    #[Computed]
    #[DataCollectionOf(CodeAnswerData::class)]
    public OptionalProp|array $answers {
        get => new OptionalProp($this->keptAnswers(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function component(): string
    {
        return 'code/Editor';
    }

    /**
     * The editor has a bar of its own.
     */
    #[Override]
    final protected function showsTopBar(): bool
    {
        return false;
    }

    /**
     * What the address of the page says.
     */
    abstract protected function codeRequest(): CodeRequest;

    /**
     * Where the editor is open.
     */
    abstract protected function place(): CodePlaceData;

    /**
     * The project as the editor shows it.
     *
     * @return Option<CodeProjectData>
     */
    private function readProject(): Option
    {
        $request = $this->codeRequest();

        return $request->project()->flatMap(static fn (ProjectContract $project): Option => $request
            ->filesPlace()
            ->map(static fn (FilesPlace $place): CodeProjectData => CodeProjectData::at($project, $place)));
    }

    /**
     * Where the editor sends what is written about the code.
     *
     * @return Option<CodeChatPlaceData>
     */
    private function readChatPlace(): Option
    {
        $request = $this->codeRequest();

        return $request->project()->flatMap(fn (ProjectContract $project): Option => $this->chats
            ->placeIn($project->id, $request->openedFromChat()));
    }

    /**
     * The offers on the lines of the project's files; none without a project.
     *
     * @return list<TextWordsOfferData>
     */
    private function readWordsOffers(): array
    {
        foreach ($this->codeRequest()->project() as $project) {
            return $this->offers->offersOn(RecordReference::to(Project::class, $project->id));
        }

        return [];
    }

    /**
     * The talks about the open file; none without a project or a file.
     *
     * @return list<CodeWordsData>
     */
    private function readComments(): array
    {
        return $this->talks->talksOf($this->openComments());
    }

    /**
     * The events after which the comments are read again: their own, and the messages of the chats they went to.
     *
     * @return list<string>
     */
    private function commentSignals(): array
    {
        $signals = [];

        foreach ($this->codeRequest()->project() as $project) {
            $place = RecordReference::to(Project::class, $project->id);
            $signals = DataResolver::broadcastNamesAt([CodeCommentEvent::class], [$place]);
        }

        $chats = $this->openComments()->pluck('inbox_id')->unique()->values();
        $places = $chats->map(RecordReference::to(Inbox::class, ?))->values()->all();
        $groups = [MessageContentEvent::class, MessageCountEvent::class];

        return [...$signals, ...DataResolver::broadcastNamesAt($groups, $places)];
    }

    /**
     * The comments on the open file, read once for the request.
     *
     * @return Collection<int, CodeComment>
     */
    private function openComments(): Collection
    {
        return once(function (): Collection {
            $request = $this->codeRequest();

            foreach ($request->project() as $project) {
                foreach ($request->openPath() as $path) {
                    return $this->talks->commentsOn($project->id, $path);
                }
            }

            return collect();
        });
    }

    /**
     * Has a job read what is asked for; nothing without a project or a question.
     */
    private function startReading(): bool
    {
        $questions = $this->codeRequest()->questions();

        if ($questions === []) {
            return false;
        }

        foreach ($this->codeRequest()->filesPlace() as $place) {
            $viewerId = $this->current->actor()->actorId();
            $fetchesAgain = $this->codeRequest()->fetchesProgramAgain();

            $readName = $this->codeRequest()->readName();

            $this->jobs->dispatch(new ReadProjectFiles($place, $viewerId, $questions, $fetchesAgain, $readName));

            return true;
        }

        return false;
    }

    /**
     * Has a job search what is typed, or drops the search that was given up; nothing without a project.
     */
    private function startSearching(): bool
    {
        $request = $this->codeRequest();

        foreach ($request->filesPlace() as $place) {
            $viewerId = $this->current->actor()->actorId();

            if ($request->givesUpSearch()) {
                $this->searches->cancel($viewerId, $place);

                return false;
            }

            foreach ($request->search() as $sought) {
                $this->searches->begin($viewerId, $place, $sought);

                $this->jobs->dispatch(new SearchProjectFiles($place, $viewerId, $sought->handle));

                return true;
            }
        }

        return false;
    }

    /**
     * The answers that are kept for what is asked for.
     *
     * @return list<array<string, mixed>>
     */
    private function keptAnswers(): array
    {
        foreach ($this->codeRequest()->filesPlace() as $place) {
            $request = $this->codeRequest();

            return $this->kept->answersTo($place, $request->keptQuestions(), $request->readName());
        }

        return [];
    }
}
