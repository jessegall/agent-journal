<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Pages;

use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use Domain\Demos\Events\DemoEvent;
use Domain\Demos\Http\Data\DemoShowData;
use Domain\Demos\Http\Requests\DemoShowRequest;
use Domain\Demos\Http\Resolvers\DemoShowReader;
use Domain\Demos\Models\Demo;
use Domain\Projects\Contracts\ProjectsApi;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The page of one demo: its state, and for who manages its project, Open, Start, Stop and Delete.
 */
#[TypeScript]
#[PageRequest(DemoShowRequest::class)]
#[Route('/demos/{slug}', 'demos.show', ['auth'])]
final class DemoShowPage extends PageObject implements Screen
{
    #[Hidden, FromContainer(DemoShowRequest::class)]
    public DemoShowRequest $request;

    #[Hidden, FromContainer(DemoShowReader::class)]
    public DemoShowReader $reader;

    #[Hidden, FromContainer(ProjectsApi::class)]
    public ProjectsApi $projects;

    /**
     * Where the demo stands, read again when its run changes.
     */
    #[Computed]
    public LiveProp|DemoShowData $demo {
        get => DataResolver::liveReadWithLateEvents($this->reader->read(...), $this->runEvents(...));
    }

    #[Computed]
    public ClosureLazy|string $name {
        get => Lazy::closure(fn (): string => $this->request->demo()->name);
    }

    #[Computed]
    public ClosureLazy|bool $canManage {
        get => Lazy::closure(fn (): bool => $this->request->manages());
    }

    #[Computed]
    public ClosureLazy|string $projectName {
        get => Lazy::closure($this->projectName(...));
    }

    #[Computed]
    public ClosureLazy|string $projectHref {
        get => Lazy::closure(fn (): string => route('projects.show', $this->request->demo()->projectId));
    }

    #[Computed]
    public ClosureLazy|string $openHref {
        get => Lazy::closure(fn (): string => route('demos.open', $this->request->demo()->slug));
    }

    #[Computed]
    public ClosureLazy|string $startHref {
        get => Lazy::closure(fn (): string => route('demos.start', $this->request->demo()->slug));
    }

    #[Computed]
    public ClosureLazy|string $stopHref {
        get => Lazy::closure(fn (): string => route('demos.stop', $this->request->demo()->slug));
    }

    #[Computed]
    public ClosureLazy|string $deleteHref {
        get => Lazy::closure(fn (): string => route('demos.delete', $this->request->demo()->slug));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'demos/Show';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->request->demo()->name;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to($this->projectName(), route('projects.show', $this->request->demo()->projectId))];
    }

    /**
     * The page has a header of its own.
     */
    #[Override]
    protected function showsTopBar(): bool
    {
        return false;
    }

    /**
     * The name of its project.
     */
    private function projectName(): string
    {
        return $this->projects->findOrFailById($this->request->demo()->projectId)->name;
    }

    /**
     * @return list<string>
     */
    private function runEvents(): array
    {
        $place = RecordReference::to(Demo::class, $this->request->demo()->demoId);

        return [DataResolver::broadcastNameAt(DemoEvent::class, $place)];
    }
}
