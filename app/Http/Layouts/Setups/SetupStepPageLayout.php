<?php

declare(strict_types=1);

namespace App\Http\Layouts\Setups;

use App\Engine\Setups\Dtos\SetupPosition;
use App\Engine\Setups\SetupRegistry;
use App\Http\Pages\PageObject;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Data\SetupHeaderData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Pages\Setups\Data\SetupStepLayoutData;
use Illuminate\Http\Request;
use PhpOption\None;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A step of a setup in the setup frame: the bar with its name and stage dots, the step's title and line, its option
 * cards and its buttons, each named by the step's own page. Its stage, the skip and the stages around it come from the
 * list of setups.
 */
abstract class SetupStepPageLayout extends PageObject
{
    private const string HEADER_TITLE = 'Journal setup';

    #[Hidden, FromContainer(Request::class)]
    public Request $request;

    #[Hidden, FromContainer(SetupRegistry::class)]
    public SetupRegistry $setups;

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
     * Whether the whole setup can be skipped from this step, when the setup is an optional one.
     */
    protected function canSkip(): bool
    {
        return true;
    }

    /**
     * The address Back goes to, such as the stage before; none for a step with no way back.
     *
     * @return Option<string>
     */
    protected function back(): Option
    {
        return None::create();
    }

    /**
     * The address of the stage before this one; none on the first.
     *
     * @return Option<string>
     */
    final protected function stageBefore(): Option
    {
        return $this->position()->flatMap(static fn (SetupPosition $position): Option => $position->backHref());
    }

    /**
     * The address of the stage after this one, or the setup's last page; home for a step outside a setup.
     */
    final protected function stageAfter(): string
    {
        return $this->position()->map(static fn (SetupPosition $position): string => $position->nextHref())->getOrElse(route('home'));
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
     * Where the step stands in its setup; none for a step outside the stages, such as a greeting.
     *
     * @return Option<SetupPosition>
     */
    private function position(): Option
    {
        return $this->setups->positionOf($this->request);
    }

    /**
     * The bar with the setup's name, the step's stage and the way to skip the setup.
     */
    private function buildHeader(): SetupHeaderData
    {
        $position = $this->position();
        $stage = $position->map(static fn (SetupPosition $found): int => $found->stage);
        $stageCount = $position->map(static fn (SetupPosition $found): int => $found->setup->stageCount());
        $skip = $position->filter(fn (SetupPosition $found): bool => $this->canSkip() && $found->setup->isOptional);

        return SetupHeaderData::from([
            'title' => $this->headerTitle(),
            'stage' => $stage->getOrElse(null),
            'stageCount' => $stageCount->getOrElse(0),
            'skip' => $skip->map(static fn (SetupPosition $found): SetupActionData => SetupActionData::skip($found->setup))->getOrElse(Optional::create()),
        ]);
    }

    /**
     * The step's title, line, cards and buttons.
     */
    private function buildLayout(): SetupStepLayoutData
    {
        $back = $this->back()->map(SetupActionData::back(...))->getOrElse(Optional::create());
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
