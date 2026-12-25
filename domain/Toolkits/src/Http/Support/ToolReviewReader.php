<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Toolkits\Catalog\CatalogueEntrySource;
use Domain\Toolkits\Catalog\EntryReviewer;
use Domain\Toolkits\Catalog\ToolkitDrafter;
use Domain\Toolkits\Data\CreateToolkitEntryData;
use Domain\Toolkits\Data\NewToolData;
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
        $nameError = $this->nameError();
        $commandErrors = $this->commandErrors();
        $isMarked = $nameError !== '' || array_filter($commandErrors) !== [];
        $missing = $this->missingPart();
        $problem = $this->problemOfWhole($isMarked || $missing->isDefined());

        return ToolReviewData::from([
            'requested' => $this->request->draft(),
            'nameError' => $nameError,
            'commandErrors' => $commandErrors,
            'line' => $missing->getOrCall(fn (): string => $this->lineOf($isMarked, $problem)),
            'hasErrors' => $isMarked || $problem->isDefined(),
            'isReady' => ! $isMarked && $missing->isEmpty() && $problem->isEmpty(),
        ]);
    }

    /**
     * That another tool has the name; empty while none does.
     */
    private function nameError(): string
    {
        $name = $this->request->toolName();
        $names = ToolkitEntry::query()->available()->forType(EntryType::Tool)->pluck('name')->all();
        $isTaken = in_array(mb_strtolower($name), array_map(mb_strtolower(...), $names), true);

        return $isTaken ? __('toolkits.tool_review.name_taken', ['name' => $name]) : '';
    }

    /**
     * What is wrong with each command, empty for one that is fine.
     *
     * @return list<string>
     */
    private function commandErrors(): array
    {
        $names = $this->request->commandNames();
        $owners = $this->catalogue->programOwners($names);
        $steps = ToolkitEntry::query()->available()->forType(EntryType::Step)->get()->values()->all();
        $baseCommands = CatalogueEntrySource::commandsOfBase($steps);
        $errors = [];

        foreach ($names as $position => $name) {
            $errors[] = match (true) {
                $name === '' => '',
                isset($owners[$name]) => ToolkitRefused::programTaken($name, $owners[$name])->getMessage(),
                in_array($name, $baseCommands, true) => __('toolkits.tool_review.in_base', ['name' => $name]),
                array_search($name, $names, true) !== $position => __('toolkits.tool_review.twice', ['name' => $name]),
                default => '',
            };
        }

        return $errors;
    }

    /**
     * What to fill in first; none once everything is.
     *
     * @return Option<string>
     */
    private function missingPart(): Option
    {
        $names = $this->request->commandNames();

        return match (true) {
            $this->request->step() === '' => new Some(__('toolkits.tool_review.choose_step')),
            $this->request->toolName() === '' => new Some(__('toolkits.tool_review.name_needed')),
            $names === [], in_array('', $names, true) => new Some(__('toolkits.tool_review.command_needed')),
            default => new None(),
        };
    }

    /**
     * Why the save would refuse the tool as a whole; none when it would not, and while something is marked or missing.
     *
     * @param  bool  $isUnfinished
     * @return Option<string>
     */
    private function problemOfWhole(bool $isUnfinished): Option
    {
        if ($isUnfinished) {
            return new None();
        }

        $tool = NewToolData::from([
            'step' => $this->request->step(),
            'commands' => $this->request->commands(),
            'arguments' => $this->request->arguments(),
        ]);

        try {
            $creation = CreateToolkitEntryData::new($this->request->toolName(), [], $tool);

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
    private function lineOf(bool $isMarked, Option $problem): string
    {
        if ($isMarked) {
            return __('toolkits.tool_review.fix');
        }

        $commands = implode(', ', $this->request->commandNames());

        return $problem->getOrElse(__('toolkits.tool_review.gives', ['commands' => $commands]));
    }
}
