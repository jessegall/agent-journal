<?php

declare(strict_types=1);

namespace Domain\Code\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use App\Http\Screens\Contracts\Screen;
use Domain\Code\Contracts\CodeRequest;
use Domain\Code\Data\CodeAnswerData;
use Domain\Code\Data\CodePlaceData;
use Domain\Code\Data\CodeProjectData;
use Domain\Code\Jobs\ReadProjectFiles;
use Domain\Code\Support\KeptAnswers;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Dto\FilesPlace;
use Illuminate\Contracts\Bus\Dispatcher;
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
     * The project whose files are shown; none for a chat without one.
     *
     * @var ClosureLazy|Option<CodeProjectData>
     */
    #[Computed]
    public ClosureLazy|Option $project {
        get => DataResolver::lazyReadOf($this->readProject(...));
    }

    /**
     * Whether the folders and files the editor asks for are being read; asking for this value has them read.
     */
    #[Computed]
    public OptionalProp|bool $isReading {
        get => new OptionalProp($this->startReading(...));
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
     * Has a job read what is asked for; nothing without a project or a question.
     */
    private function startReading(): bool
    {
        $questions = $this->codeRequest()->questions();

        if ($questions === []) {
            return false;
        }

        foreach ($this->codeRequest()->filesPlace() as $place) {
            $this->jobs->dispatch(new ReadProjectFiles($place, $this->current->actor()->actorId(), $questions));

            return true;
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
            return $this->kept->answersTo($place, $this->codeRequest()->questions());
        }

        return [];
    }
}
