<?php

declare(strict_types=1);

namespace App\Http\Layouts\Setups;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Setups\Dto\SetupPosition;
use App\Engine\Setups\SetupRegistry;
use App\Http\Pages\Contracts\RedirectingPage;
use App\Http\Pages\PageObject;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Data\SetupHeaderData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Pages\Setups\Data\SetupStepLayoutData;
use App\Http\Requests\Setup\SetupStepRequest;
use App\Http\Screens\Contracts\Screen;
use App\Http\Support\SingleWayRedirection;
use Override;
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
abstract class SetupStepPageLayout extends PageObject implements RedirectingPage, Screen
{
    #[Hidden, FromContainer(SetupStepRequest::class)]
    public SetupStepRequest $request;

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
     * The only way on when the step has no button of its own and one card with an address; going back, the way back.
     *
     * @return Option<string>
     */
    #[Override]
    public function redirection(): Option
    {
        $isBackVisit = $this->request->isBackVisit();
        $redirection = new SingleWayRedirection($this->options(), $isBackVisit, $this->primary(), $this->back());

        return $redirection->address();
    }

    /**
     * The step's heading.
     */
    #[Override]
    abstract public function title(): string;

    /**
     * The line under the step's heading; none for a step its heading says enough about.
     *
     * @return Option<string>|string
     */
    abstract protected function line(): Option|string;

    /**
     * The name in the bar above the step.
     */
    protected function headerTitle(): string
    {
        return __('core.setups.step.header_title');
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
        return $this->position()
            ->map(static fn (SetupPosition $position): string => $position->nextHref())
            ->getOrElse(route('home'));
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
     * Whether the step ends the setup and shows the success mark above its heading.
     */
    protected function isFinished(): bool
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

    /**
     * Where the step stands in its setup; none for a step outside the stages, such as a greeting.
     *
     * @return Option<SetupPosition>
     */
    final protected function position(): Option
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

        return SetupHeaderData::from([
            'title' => $this->headerTitle(),
            'stage' => $stage,
            'stageCount' => $stageCount->getOrElse(0),
            'skip' => $this->skip($position),
        ]);
    }

    /**
     * The button that skips the setup the step belongs to; left out where it cannot be skipped.
     *
     * @param  Option<SetupPosition>  $position
     * @return SetupActionData|Optional
     */
    private function skip(Option $position = new None()): SetupActionData|Optional
    {
        foreach ($position as $found) {
            if ($found->setup->isOptional) {
                return SetupActionData::skip($found->setup);
            }
        }

        return Optional::create();
    }

    /**
     * The button that goes back; left out where there is no way back.
     */
    private function backButton(): SetupActionData|Optional
    {
        foreach ($this->back() as $href) {
            return SetupActionData::back($href);
        }

        return Optional::create();
    }

    /**
     * The step's title, line, cards and buttons.
     */
    private function buildLayout(): SetupStepLayoutData
    {
        $primary = $this->primary()->getOrElse(Optional::create());

        return SetupStepLayoutData::ofStep(
            $this->title(),
            $this->shownLine(),
            $this->backButton(),
            $primary,
            $this->options(),
            $this->isCentred(),
            $this->isWide(),
            $this->isFinished(),
        );
    }

    /**
     * The line of the step; a step may give it as a text.
     *
     * @return Option<string>
     */
    private function shownLine(): Option
    {
        $line = $this->line();

        if (is_string($line)) {
            return new Some($line);
        }

        return $line;
    }

    /**
     * A step has a header of its own with the way back.
     */
    #[Override]
    final protected function showsTopBar(): bool
    {
        return false;
    }
}
