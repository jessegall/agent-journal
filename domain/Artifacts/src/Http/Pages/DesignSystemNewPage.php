<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Pages;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use Domain\Artifacts\Http\Requests\DesignSystemNewRequest;
use Domain\Artifacts\Support\DesignSystemChoosing;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The page a person brings a design system in on, as a zip.
 */
#[TypeScript]
#[PageRequest(DesignSystemNewRequest::class)]
#[Route('/artifacts/design-systems/new', 'artifacts.design_systems.new', ['auth'])]
final class DesignSystemNewPage extends PageObject implements Screen
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $viewer;

    #[Hidden, FromContainer(DesignSystemChoosing::class)]
    public DesignSystemChoosing $choosing;

    /**
     * Whether the viewer may make it the default of the journal at once.
     */
    #[Computed]
    public ClosureLazy|bool $canSetDefault {
        get => Lazy::closure(fn (): bool => $this->choosing->maySetJournal($this->viewer->actor()));
    }

    #[Computed]
    public ClosureLazy|string $checkHref {
        get => Lazy::closure(static fn (): string => route('artifacts.design_systems.check'));
    }

    #[Computed]
    public ClosureLazy|string $createHref {
        get => Lazy::closure(static fn (): string => route('artifacts.design_systems.create'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'artifacts/NewDesignSystem';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('artifacts.system.new');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('artifacts.domain.title'), route('artifacts.index'))];
    }

    /**
     * The page has a header of its own, which holds the path.
     */
    #[Override]
    protected function showsTopBar(): bool
    {
        return false;
    }
}
