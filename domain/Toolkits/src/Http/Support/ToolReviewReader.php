<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Toolkits\Catalogue\CatalogueEntrySource;
use Domain\Toolkits\Catalogue\EntryReviewer;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Data\CreateToolkitEntryData;
use Domain\Toolkits\Data\NewToolData;
use Domain\Toolkits\Data\ToolCommandReviewData;
use Domain\Toolkits\Data\ToolReviewData;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Http\Requests\ToolReviewRequest;
use Domain\Toolkits\Models\ToolkitEntry;

/**
 * Reviews a new tool as it is filled in now, in the words its save refuses it with.
 */
final readonly class ToolReviewReader
{
    public function __construct(
        private ToolReviewRequest $request,
        private ToolkitDrafter $drafter,
        private EntryReviewer $reviewer,
        private CatalogueEntrySource $catalogue,
    ) {}

    /**
     * What is wrong with the tool, and the line that says what it gives or what to do first.
     */
    public function review(): ToolReviewData
    {
        $nameProblem = $this->nameProblem();
        $commands = $this->commandReviews();
        $isMarked = $nameProblem->isDefined() || array_any($commands, self::isMarked(...));
        $missing = $this->missingField();

        $problem = Option::when(! $isMarked && $missing->isEmpty(), $this->problemOfWhole(...))
            ->flatMap(static fn (Option $found): Option => $found);

        return ToolReviewData::from([
            'requested' => $this->request->draft(),
            'nameProblem' => $nameProblem,
            'commands' => $commands,
            'line' => $missing->getOrCall(fn (): string => $this->lineOf($isMarked, $problem)),
            'hasErrors' => $isMarked || $problem->isDefined(),
            'isReady' => ! $isMarked && $missing->isEmpty() && $problem->isEmpty(),
        ]);
    }

    /**
     * That another tool has the name; none while no tool does.
     *
     * @return Option<string>
     */
    private function nameProblem(): Option
    {
        $names = ToolkitEntry::query()->available()->forType(EntryType::Tool)->pluck('name')->all();
        $taken = array_map(mb_strtolower(...), $names);

        return $this->request->toolName()
            ->filter(static fn (string $name): bool => in_array(mb_strtolower($name), $taken, true))
            ->map(static fn (string $name): string => __('toolkits.tool_review.name_taken', ['name' => $name]));
    }

    /**
     * Each command with why the tool cannot give it.
     *
     * @return list<ToolCommandReviewData>
     */
    private function commandReviews(): array
    {
        $names = $this->request->commandNames();
        $owners = $this->catalogue->programOwners($names);
        $steps = ToolkitEntry::query()->available()->forType(EntryType::Step)->get()->values()->all();
        $baseCommands = CatalogueEntrySource::commandsOfBase($steps);
        $reviews = [];
        $seen = [];

        foreach ($names as $name) {
            $problem = match (true) {
                isset($owners[$name]) => new Some(ToolkitRefused::programTaken($name, $owners[$name])->getMessage()),
                in_array($name, $baseCommands, true) => new Some(__('toolkits.tool_review.in_base', ['name' => $name])),
                in_array($name, $seen, true) => new Some(__('toolkits.tool_review.twice', ['name' => $name])),
                default => new None(),
            };

            $reviews[] = ToolCommandReviewData::from([
                'name' => $name,
                'problem' => $problem,
            ]);

            $seen = array_filter([...$seen, $name], filled(...));
        }

        return $reviews;
    }

    /**
     * Whether something is wrong with the command.
     */
    private static function isMarked(ToolCommandReviewData $command): bool
    {
        return $command->problem->isDefined();
    }

    /**
     * What to fill in first; none once everything is.
     *
     * @return Option<string>
     */
    private function missingField(): Option
    {
        $names = $this->request->commandNames();

        return match (true) {
            $this->request->step()->isEmpty() => new Some(__('toolkits.tool_review.choose_step')),
            $this->request->toolName()->isEmpty() => new Some(__('toolkits.tool_review.name_needed')),
            $names === [], ! array_all($names, filled(...)) => new Some(__('toolkits.tool_review.command_needed')),
            default => new None(),
        };
    }

    /**
     * Why the save would refuse the tool as a whole, which has every value it needs; none when it would not.
     *
     * @return Option<string>
     */
    private function problemOfWhole(): Option
    {
        $tool = NewToolData::from([
            'step' => $this->request->step()->get(),
            'commands' => $this->request->commands(),
            'arguments' => $this->request->arguments(),
        ]);

        try {
            $creation = CreateToolkitEntryData::new($this->request->toolName()->get(), [], $tool);

            $this->reviewer->creation($this->drafter->creationOf($creation));
        } catch (ToolkitRefused $refused) {
            return new Some($refused->getMessage());
        }

        return new None();
    }

    /**
     * The line of a tool that is filled in: what to repair, or the commands it gives.
     *
     * @param  bool  $isMarked
     * @param  Option<string>  $problem
     * @return string
     */
    private function lineOf(bool $isMarked, Option $problem = new None()): string
    {
        if ($isMarked) {
            return __('toolkits.tool_review.fix');
        }

        $commands = implode(', ', $this->request->commandNames());

        return $problem->getOrElse(__('toolkits.tool_review.gives', ['commands' => $commands]));
    }
}
