<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\StateTone;
use Domain\Toolkits\Catalog\CatalogueEntrySource;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\ImageBlockData;
use Domain\Toolkits\Data\ImageCommandData;
use Domain\Toolkits\Dto\EntryTree;
use Domain\Toolkits\Dto\ToolkitImage;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Support\WordJoiner;
use Spatie\LaravelData\Optional;

/**
 * Reads the toolkits of an image as the blocks of its card.
 */
final readonly class ImageBlockReader
{
    /**
     * A block for each toolkit, from the top down.
     *
     * @param  ToolkitImage  $image
     * @return list<ImageBlockData>
     */
    public function blocksOf(ToolkitImage $image): array
    {
        $keys = array_map(static fn (FrozenEntryData $toolkit): string => $toolkit->reference->key, $image->stack);
        $entries = ToolkitEntry::query()->withKeys($keys)->get();
        $newestTree = new CatalogueEntrySource()->treeOf($entries->values()->all());
        $newestByKey = $entries->keyBy('key')->all();
        $blocks = [];

        foreach ($image->stack as $position => $toolkit) {
            $blocks[] = self::blockAt(
                $position,
                $image,
                $newestTree,
                Option::fromArraysValue($newestByKey, $toolkit->reference->key),
            );
        }

        return $blocks;
    }

    /**
     * The block of the toolkit at the position in the image.
     *
     * @param  int  $position
     * @param  ToolkitImage  $image
     * @param  EntryTree  $newestTree  the toolkits of the image in their newest versions
     * @param  Option<ToolkitEntry>  $newest  the toolkit's entry; none once it is gone
     * @return ImageBlockData
     */
    private static function blockAt(
        int $position,
        ToolkitImage $image,
        EntryTree $newestTree,
        Option $newest = new None(),
    ): ImageBlockData {
        $toolkit = $image->stack[$position];
        $clash = $image->clashOf($toolkit);

        $newer = $newest
            ->filter(static fn (ToolkitEntry $entry): bool => $entry->version > $toolkit->reference->version)
            ->map(static fn (ToolkitEntry $entry): FrozenEntryData => $entry->frozen());

        $newerVersion = $newer
            ->map(static fn (FrozenEntryData $entry): int => $entry->reference->version)
            ->getOrElse(Optional::create());

        $note = match (true) {
            $clash->isDefined() => new Some(__('toolkits.blocks.clash', [
                'command' => $clash->get()->command,
                'name' => $clash->get()->rivalName,
            ])),
            $newer->isDefined() => new Some(
                self::newerNoteOf($image->tree->commandsUnder($toolkit), $newer->get(), $newestTree),
            ),
            default => self::noteOf($toolkit, array_slice($image->stack, $position + 1), $image->tree),
        };

        return ImageBlockData::builder()
            ->key($toolkit->reference->key)
            ->version($toolkit->reference->version)
            ->name($toolkit->name)
            ->href($newest->map(ToolkitListFilter::addressOf(...)))
            ->commands(self::commandsOf($toolkit, $image))
            ->note($note)
            ->isClashing($clash->isDefined())
            ->mark(self::markOf($toolkit, $image)->getOrElse(Optional::create()))
            ->isBusy(self::isBusy($toolkit, $image))
            ->newerVersion($newerVersion)
            ->build();
    }

    /**
     * The toolkit's commands, each with whether the image left it out or it clashes.
     *
     * @param  FrozenEntryData  $toolkit
     * @param  ToolkitImage  $image
     * @return list<ImageCommandData>
     */
    private static function commandsOf(FrozenEntryData $toolkit, ToolkitImage $image): array
    {
        $leftOut = $image->leftOutCommands();
        $clashing = $image->clashingCommands();
        $names = $image->tree->commandsUnder($toolkit);

        return array_map(ImageCommandData::fromName(?, $leftOut, $clashing), $names);
    }

    /**
     * What the toolkit includes, and which of its commands a toolkit below it gives too; none when it does neither.
     *
     * @param  FrozenEntryData  $toolkit
     * @param  list<FrozenEntryData>  $below
     * @param  EntryTree  $tree
     * @return Option<string>
     */
    private static function noteOf(FrozenEntryData $toolkit, array $below, EntryTree $tree): Option
    {
        $included = WordJoiner::of($tree->includedIn($toolkit));
        $toolkitCommands = $tree->installedCommandsUnder($toolkit);
        $sentences = [];

        if (Option::fromValue($included)->isDefined()) {
            $sentences[] = __('toolkits.blocks.includes', ['names' => $included]);
        }

        foreach ($below as $other) {
            $shared = array_values(array_intersect($toolkitCommands, $tree->installedCommandsUnder($other)));

            $values = [
                'commands' => WordJoiner::of($shared),
                'name' => $other->name,
            ];

            if ($shared !== []) {
                $sentences[] = trans_choice('toolkits.blocks.shared', count($shared), $values);
            }
        }

        return Option::fromValue(implode(' ', $sentences));
    }

    /**
     * What the toolkit's newest version adds and takes away.
     *
     * @param  list<string>  $commands
     * @param  FrozenEntryData  $newer
     * @param  EntryTree  $tree
     * @return string
     */
    private static function newerNoteOf(array $commands, FrozenEntryData $newer, EntryTree $tree): string
    {
        $newest = $tree->commandsUnder($newer);
        $added = array_values(array_diff($newest, $commands));
        $removed = array_values(array_diff($commands, $newest));

        $values = [
            'version' => $newer->reference->version,
            'added' => WordJoiner::of($added),
            'removed' => WordJoiner::of($removed),
        ];

        return match (true) {
            $added !== [] && $removed !== [] => __('toolkits.blocks.newer_changes', $values),
            $added !== [] => __('toolkits.blocks.newer_adds', $values),
            $removed !== [] => __('toolkits.blocks.newer_removes', $values),
            default => __('toolkits.blocks.newer', $values),
        };
    }

    /**
     * Where the toolkit's installing is while the image is built, or what went wrong with it; none once all is well.
     *
     * @param  FrozenEntryData  $toolkit
     * @param  ToolkitImage  $image
     * @return Option<ReaderStateData>
     */
    private static function markOf(FrozenEntryData $toolkit, ToolkitImage $image): Option
    {
        $steps = $image->tree->stepKeysUnder($toolkit);
        $names = $image->tree->commandsUnder($toolkit);
        $leftOut = array_values(array_intersect($names, $image->leftOutCommands()));
        $isInstalled = array_diff($steps, $image->finishedSteps()) === [];
        $status = $image->status();
        $isBuilt = $status->isOneOf(BuildStatus::Building, BuildStatus::Checking);

        $leftOutLine = __('toolkits.blocks.left_out', ['commands' => WordJoiner::of($leftOut)]);

        $mark = match (true) {
            $status->is(BuildStatus::Partial) && $leftOut !== [] => ReaderStateData::of($leftOutLine, StateTone::Warn),
            $status->is(BuildStatus::Failed) && self::isAtHand($toolkit, $image) => ReaderStateData::of(
                __('toolkits.blocks.not_installed'),
                StateTone::Danger,
            ),
            self::isBusy($toolkit, $image) => ReaderStateData::of(__('toolkits.blocks.installing'), StateTone::Busy),
            $isBuilt && $isInstalled => ReaderStateData::of(__('toolkits.blocks.installed'), StateTone::Good),
            default => null,
        };

        return Option::fromValue($mark);
    }

    /**
     * Whether a worker installs the toolkit now.
     */
    private static function isBusy(FrozenEntryData $toolkit, ToolkitImage $image): bool
    {
        return $image->status()->is(BuildStatus::Building) && self::isAtHand($toolkit, $image);
    }

    /**
     * Whether the step the build is at, or stopped at, is one of the toolkit's.
     */
    private static function isAtHand(FrozenEntryData $toolkit, ToolkitImage $image): bool
    {
        return $image->stepAtHand()
            ->flatMap($image->toolkitOfStep(...))
            ->filter(
                static fn (FrozenEntryData $holder): bool => $holder->reference->namesSameEntryAs($toolkit->reference),
            )
            ->isDefined();
    }
}
