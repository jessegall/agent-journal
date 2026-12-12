<?php

declare(strict_types=1);

namespace App\Http\Layouts\Setups;

use App\Http\Pages\PageObject;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Data\SetupHeaderData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Pages\Setups\Data\SetupStepLayoutData;
use PhpOption\None;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A step of a setup in the setup frame: the bar with its name and stage dots, the step's title and line, its option
 * cards and its buttons, each named by the step's own page.
 */
abstract class SetupStepPageLayout extends PageObject
{
    /**
     * How many stages the first account's setup has, shown as dots in the bar.
     */
    protected const int STAGE_COUNT = 6;

    private const string HEADER_TITLE = 'Journal setup';

    /**
     * The bar above the step: the setup's name and the step's stage dot.
     */
    #[Computed]
    public ClosureLazy|SetupHeaderData $header {
        get => Lazy::closure($this->buildHeader(...));
    }

    /**
     * The step as the frame draws it.
     */
    #[Computed]
    public ClosureLazy|SetupStepLayoutData $layout {
        get => Lazy::closure($this->buildLayout(...));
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
     * The name in the bar above the step.
     */
    protected function headerTitle(): string
    {
        return self::HEADER_TITLE;
    }

    /**
     * How many stages the setup has, drawn as dots.
     */
    protected function stageCount(): int
    {
        return self::STAGE_COUNT;
    }

    /**
     * The step's place among the setup's stages, from 1; none for a step outside them, such as a greeting.
     *
     * @return Option<int>
     */
    protected function stage(): Option
    {
        return None::create();
    }

    /**
     * The button back to the step before; none on a first step.
     *
     * @return Option<SetupActionData>
     */
    protected function back(): Option
    {
        return None::create();
    }

    /**
     * The button that goes on; none for a step that only offers option cards.
     *
     * @return Option<SetupActionData>
     */
    protected function primary(): Option
    {
        return None::create();
    }

    /**
     * One card per way on.
     *
     * @return list<SetupOptionData>
     */
    protected function options(): array
    {
        return [];
    }

    /**
     * Whether the step stands centred, as a greeting or a last step does.
     */
    protected function isCentred(): bool
    {
        return false;
    }

    /**
     * Whether the step needs the wider column, for a long command.
     */
    protected function isWide(): bool
    {
        return false;
    }

    // ----------[ Internals ]----------

    /**
     * The bar with the setup's name and the step's stage.
     */
    private function buildHeader(): SetupHeaderData
    {
        $stage = $this->stage()->getOrElse(null);

        return SetupHeaderData::from([
            'title' => $this->headerTitle(),
            'stage' => $stage,
            'stageCount' => $this->stageCount(),
        ]);
    }

    /**
     * The step's title, line, cards and buttons.
     */
    private function buildLayout(): SetupStepLayoutData
    {
        $back = $this->back()->getOrElse(Optional::create());
        $primary = $this->primary()->getOrElse(Optional::create());

        return SetupStepLayoutData::from([
            'title' => $this->title(),
            'line' => $this->line(),
            'back' => $back,
            'primary' => $primary,
            'options' => $this->options(),
            'isCentred' => $this->isCentred(),
            'isWide' => $this->isWide(),
        ]);
    }
}
