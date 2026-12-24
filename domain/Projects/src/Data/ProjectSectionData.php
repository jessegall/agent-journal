<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Closure;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A section of a project's page: its title with how many it holds, the action or the switch in its head, a line that says
 * what it is about, and its rows.
 */
#[TypeScript]
final class ProjectSectionData extends JournalData
{
    /**
     * @param  string  $title
     * @param  int|Optional  $count
     * @param  PageActionData|Optional  $action
     * @param  ProjectSwitchData|Optional  $switch
     * @param  string|Optional  $text
     * @param  list<ProjectRowData>  $rows
     */
    public function __construct(
        public readonly string $title,
        public readonly int|Optional $count = new Optional(),
        public readonly PageActionData|Optional $action = new Optional(),
        public readonly ProjectSwitchData|Optional $switch = new Optional(),
        public readonly string|Optional $text = new Optional(),
        #[DataCollectionOf(ProjectRowData::class)]
        public readonly array $rows = [],
    ) {}

    /**
     * The section with only the actions that are offered; a switch nobody may turn is left out.
     *
     * @param  Closure(PageActionData): bool  $isOffered
     * @return self
     */
    public function offering(Closure $isOffered): self
    {
        return clone ($this, [
            'action' => $this->offeredAction($isOffered),
            'switch' => $this->offeredSwitch($isOffered),
            'rows' => ProjectRowData::offeredOf($this->rows, $isOffered),
        ]);
    }

    /**
     * The section with only the items something can be done with; none when no item is left.
     */
    public function withUsableItems(): self|Optional
    {
        $usable = array_filter($this->rows, static fn (ProjectRowData $item): bool => $item->actions !== []);

        if ($usable === []) {
            return Optional::create();
        }

        return clone ($this, ['rows' => array_values($usable)]);
    }

    /**
     * The action in the head, when it is offered.
     *
     * @param  Closure(PageActionData): bool  $isOffered
     * @return PageActionData|Optional
     */
    private function offeredAction(Closure $isOffered): PageActionData|Optional
    {
        if ($this->action instanceof Optional || $isOffered($this->action)) {
            return $this->action;
        }

        return Optional::create();
    }

    /**
     * The switch in the head, when turning it is offered.
     *
     * @param  Closure(PageActionData): bool  $isOffered
     * @return ProjectSwitchData|Optional
     */
    private function offeredSwitch(Closure $isOffered): ProjectSwitchData|Optional
    {
        if ($this->switch instanceof Optional || $isOffered($this->switch->action)) {
            return $this->switch;
        }

        return Optional::create();
    }
}
