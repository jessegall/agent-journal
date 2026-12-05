<?php

declare(strict_types=1);

namespace App\Http\Layouts\Setups;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Data\SetupCursorData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Pages\Setups\Data\SetupStepLayoutData;
use App\Http\Pages\Setups\Resolvers\SetupCursorResolver;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Optional;

/**
 * A setup step's page object. A step names its title, its line and the buttons and cards it offers; the base sends
 * the run's cursor and the whole configuration of the setup step layout, which every setup step is drawn in.
 */
abstract class SetupStepPageLayout extends PageObject
{
    #[Resolver(SetupCursorResolver::class)]
    public SetupCursorData $cursor;

    #[Computed]
    public SetupStepLayoutData $layout {
        get => $this->layout ??= $this->layoutOf();
    }

    /**
     * The step's heading.
     */
    abstract protected function title(): string;

    /**
     * The line under the step's heading.
     */
    abstract protected function line(): string;

    /**
     * The button that leads back a step, none on a step that cannot go back.
     */
    protected function back(): SetupActionData|Optional
    {
        return Optional::create();
    }

    /**
     * The button that leads on, none on a step the owner moves on from in its own content.
     */
    protected function primary(): SetupActionData|Optional
    {
        return Optional::create();
    }

    /**
     * The cards of the ways on that the step offers, one choice each.
     *
     * @return list<SetupOptionData>
     */
    protected function options(): array
    {
        return [];
    }

    /**
     * Whether the step stands in the middle of the page, as a greeting or a last step does.
     */
    protected function isCentred(): bool
    {
        return false;
    }

    /**
     * Whether the step takes the wide column, for a long command.
     */
    protected function isWide(): bool
    {
        return false;
    }

    protected function tabTitle(): string
    {
        return $this->title();
    }

    private function layoutOf(): SetupStepLayoutData
    {
        return SetupStepLayoutData::from([
            'title' => $this->title(),
            'line' => $this->line(),
            'back' => $this->back(),
            'primary' => $this->primary(),
            'options' => $this->options(),
            'isCentred' => $this->isCentred(),
            'isWide' => $this->isWide(),
        ]);
    }
}
