<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\ReaderStateData;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\ImageBlockData;
use Domain\Toolkits\Data\ImageRepairData;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Images\ImageBlockReader;
use Domain\Toolkits\Models\ToolkitAttempt;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Support\WordJoiner;

/**
 * An image as it is now: the chosen toolkits on the base, from the top down, with everything they reach, and the
 * newest build of that choice. An image with only the base needs no build and is always ready.
 */
final class ToolkitImage extends JournalDto
{
    /**
     * @param  list<FrozenEntryData>  $stack
     * @param  EntryTree  $tree
     * @param  Option<ToolkitBuild>  $build
     */
    public function __construct(
        public readonly array $stack,
        public readonly EntryTree $tree,
        public readonly Option $build,
    ) {}

    /**
     * The image these toolkits of the tree make, with their newest build when one is given.
     *
     * @param  list<EntryReferenceData>  $chosen
     * @param  EntryTree  $tree
     * @param  Option<ToolkitBuild>  $build
     * @return self
     */
    public static function ofPins(array $chosen, EntryTree $tree, Option $build = new None()): self
    {
        $stack = [];

        foreach ($chosen as $reference) {
            foreach (Option::fromArraysValue($tree->entries, $reference->pin()) as $toolkit) {
                $stack[] = $toolkit;
            }
        }

        return new self($stack, $tree->under($stack), $build);
    }

    /**
     * The id of the image's newest build; none for an image without one.
     *
     * @return Option<string>
     */
    public function buildId(): Option
    {
        return $this->build->map(static fn (ToolkitBuild $build): string => $build->id);
    }

    /**
     * The image's toolkits as the blocks a page draws.
     *
     * @return list<ImageBlockData>
     */
    public function blocks(): array
    {
        return new ImageBlockReader()->blocksOf($this);
    }

    /**
     * Whether its build is waiting, installing or checking.
     */
    public function isBuilding(): bool
    {
        return $this->status()->isOneOf(BuildStatus::Queued, BuildStatus::Building, BuildStatus::Checking);
    }

    /**
     * The line that names the commands two toolkits both give; none when none clash.
     *
     * @return Option<string>
     */
    public function clashLine(): Option
    {
        $commands = $this->clashingCommands();

        if ($commands === []) {
            return new None();
        }

        $joined = WordJoiner::of($commands);

        return new Some(trans_choice('toolkits.image.clash', count($commands), ['commands' => $joined]));
    }

    /**
     * What can be done about a build that ended without the whole image, of the Save with the number.
     *
     * @param  int  $appliedVersion
     * @return Option<ImageRepairData>
     */
    public function repair(int $appliedVersion): Option
    {
        return $this->incompleteBuild()->map(ImageRepairData::forBuild(?, $appliedVersion));
    }

    /**
     * Every command its toolkits give, each once.
     *
     * @return list<string>
     */
    public function commands(): array
    {
        $names = [];

        foreach ($this->stack as $toolkit) {
            $names = [
                ...$names,
                ...$this->tree->commandsUnder($toolkit),
            ];
        }

        $commands = array_unique($names);

        return array_values($commands);
    }

    /**
     * Where the image is.
     */
    public function status(): BuildStatus
    {
        if ($this->stack === []) {
            return BuildStatus::Ready;
        }

        return $this->build
            ->map(static fn (ToolkitBuild $build): BuildStatus => $build->status)
            ->getOrElse(BuildStatus::Queued);
    }

    /**
     * The build that ended without the whole image, so a user may want to do something about it.
     *
     * @return Option<ToolkitBuild>
     */
    public function incompleteBuild(): Option
    {
        return $this->build->filter(static fn (ToolkitBuild $build): bool => $build->isIncomplete());
    }

    /**
     * The image's state as a badge.
     */
    public function state(): ReaderStateData
    {
        $status = $this->status();

        return ReaderStateData::from(['label' => $status->label(), 'tone' => $status->tone()]);
    }

    /**
     * The sentence its page shows above the image while it builds or after a toolkit could not be installed; none for
     * an image that is ready.
     *
     * @return Option<string>
     */
    public function statusLine(): Option
    {
        $status = $this->status();
        $toolkitName = $this->stepAtHand()->flatMap($this->toolkitOfStep(...))->map(self::nameOf(...));

        if ($status->isOneOf(BuildStatus::Queued, BuildStatus::Building, BuildStatus::Checking)) {
            return new Some($toolkitName->map(self::installingLineOf(...))->getOrElse(__('toolkits.image.building')));
        }

        if ($status->isOneOf(BuildStatus::Failed, BuildStatus::Interrupted)) {
            return new Some($toolkitName->map(self::failedLineOf(...))->getOrElse(__('toolkits.image.failed')));
        }

        return new None();
    }

    /**
     * Whether the toolkit is on the image itself, not only in another one on it.
     */
    public function holds(string $toolkitKey): bool
    {
        return array_any(
            $this->stack,
            static fn (FrozenEntryData $toolkit): bool => $toolkit->reference->key === $toolkitKey,
        );
    }

    /**
     * The names of its toolkits, from the top down.
     *
     * @return list<string>
     */
    public function toolkitNames(): array
    {
        return array_map(static fn (FrozenEntryData $toolkit): string => $toolkit->name, $this->stack);
    }

    /**
     * The names of its toolkits after each other, or that only the base is there.
     */
    public function stackLine(): string
    {
        return implode(', ', $this->toolkitNames()) ?: __('toolkits.images.bare');
    }

    /**
     * The line of the image in the Images view: what went wrong when its build failed, else its toolkits.
     */
    public function listLine(): string
    {
        $failedToolkit = $this->stepAtHand()->flatMap($this->toolkitOfStep(...))->filter($this->hasFailed(...));

        return $failedToolkit->map(self::failureLineOf(...))->getOrElse($this->stackLine());
    }

    /**
     * Whether the image's build failed.
     */
    private function hasFailed(): bool
    {
        return $this->status()->is(BuildStatus::Failed);
    }

    /**
     * The line that names the toolkit that could not be installed.
     */
    private static function failureLineOf(FrozenEntryData $toolkit): string
    {
        return __('toolkits.images.not_installed', ['name' => $toolkit->name]);
    }

    /**
     * The command names two different tools on the image both give.
     *
     * @return list<string>
     */
    public function clashingCommands(): array
    {
        return array_keys($this->tree->clashesAmong($this->stack));
    }

    /**
     * The first command of the toolkit another one on the image gives too, as another program.
     *
     * @param  FrozenEntryData  $toolkit
     * @return Option<ToolkitClash>
     */
    public function clashOf(FrozenEntryData $toolkit): Option
    {
        $ownCommands = $this->tree->commandsUnder($toolkit);
        $clashing = array_intersect($ownCommands, $this->clashingCommands());
        $toolkitCommands = array_values($clashing);

        foreach ($this->stack as $other) {
            $shared = array_intersect($toolkitCommands, $this->tree->commandsUnder($other));

            if ($shared !== [] && $other !== $toolkit) {
                $command = array_first($shared);
                $clash = ToolkitClash::from(['command' => $command, 'rivalName' => $other->name]);

                return new Some($clash);
            }
        }

        return None::create();
    }

    /**
     * The install steps of the image in the order they are installed.
     *
     * @return list<string>
     */
    public function stepKeys(): array
    {
        $keys = [];

        foreach ($this->tree->entries as $entry) {
            if ($entry->installsFiles()) {
                $keys[] = $entry->reference->key;
            }
        }

        return $keys;
    }

    /**
     * The install steps the newest attempt finished.
     *
     * @return list<string>
     */
    public function finishedSteps(): array
    {
        return $this->build
            ->flatMap(static fn (ToolkitBuild $build): Option => $build->newestAttempt())
            ->map(static fn (ToolkitAttempt $attempt): array => $attempt->steps)
            ->getOrElse([]);
    }

    /**
     * The install step the newest attempt is at, or stopped at; none once all are finished.
     *
     * @return Option<string>
     */
    public function stepAtHand(): Option
    {
        $left = array_diff($this->stepKeys(), $this->finishedSteps());

        return Option::fromValue(array_first($left));
    }

    /**
     * The first toolkit the install step belongs to.
     *
     * @param  string  $step
     * @return Option<FrozenEntryData>
     */
    public function toolkitOfStep(string $step): Option
    {
        foreach ($this->stack as $toolkit) {
            if (in_array($step, $this->tree->stepKeysUnder($toolkit), true)) {
                return new Some($toolkit);
            }
        }

        return None::create();
    }

    /**
     * The command names left out of the image, as a command of their tool did not pass its check.
     *
     * @return list<string>
     */
    public function leftOutCommands(): array
    {
        return $this->build->map(static fn (ToolkitBuild $build): array => $build->leftOutCommands())->getOrElse([]);
    }

    /**
     * The name of the toolkit.
     */
    private static function nameOf(FrozenEntryData $toolkit): string
    {
        return $toolkit->name;
    }

    /**
     * That the toolkit of the name is being installed.
     */
    private static function installingLineOf(string $name): string
    {
        return __('toolkits.image.installing', ['name' => $name]);
    }

    /**
     * That the toolkit of the name could not be installed.
     */
    private static function failedLineOf(string $name): string
    {
        return __('toolkits.image.not_installed', ['name' => $name]);
    }
}
