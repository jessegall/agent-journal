<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Layouts;

use App\Http\Pages\PageObject;
use App\Http\Screens\Contracts\Screen;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * What every page of the plugins shares: its title, and the way back above it, which the page draws in its own bar.
 */
abstract class PluginsPageLayout extends PageObject implements Screen
{
    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->title());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function showsTopBar(): bool
    {
        return false;
    }
}
