<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use Domain\Toolkits\Catalog\CatalogueEntrySource;
use Domain\Toolkits\Dto\EntryTree;
use Domain\Toolkits\Dto\ReleaseFile;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Enums\StepSource;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Images\StepRecipeReader;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Support\ToolkitChoiceReader;
use Domain\Toolkits\Support\WordJoiner;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Collection;

/**
 * A toolkit, a tool or an install step as the reader beside the list shows it, built from the model: what it gives, where
 * it is used, and at the side its key, its versions and what installs it.
 */
final class ToolkitEntryReaderData extends RecordReaderData
{
    /**
     * The versions limit.
     */
    private const int VERSIONS_LIMIT = 50;

    /**
     * The digest length.
     */
    private const int DIGEST_LENGTH = 12;

    /**
     * The separator.
     */
    private const string SEPARATOR = ' · ';

    /**
     * The entry's reader, with the parts of its type.
     */
    public static function fromToolkitEntry(ToolkitEntry $entry): RecordReaderData
    {
        $tree = new CatalogueEntrySource()->treeOf([$entry]);
        $version = __('toolkits.reader.version', ['number' => $entry->version]);

        $reader = self::titled($entry->name)
            ->withIcon($entry->type->icon())
            ->withMeta(implode(self::SEPARATOR, [$entry->type->label(), $version]))
            ->withSubtitle(self::introductionOf($entry, $tree))
            ->withField(__('toolkits.reader.key'), $entry->key)
            ->withField(__('toolkits.reader.versions'), self::versionsOf($entry));

        $described = match ($entry->type) {
            EntryType::Toolkit => self::withToolkit($reader, $entry, $tree),
            EntryType::Tool => self::withTool($reader, $entry),
            EntryType::Step => self::withStep($reader, $entry),
        };

        return $described->withFoldedFacts(__('toolkits.reader.details'));
    }

    /**
     * What to know about the entry before anything else: that the base has it all already, what a tool gives, or who
     * keeps it up to date.
     */
    private static function introductionOf(ToolkitEntry $entry, EntryTree $tree): string
    {
        $isToolkit = $entry->type->is(EntryType::Toolkit);

        return match (true) {
            $entry->type->is(EntryType::Tool) => __('toolkits.reader.gives', [
                'commands' => WordJoiner::of($entry->availablePrograms()),
            ]),
            $entry->origin->is(EntryOrigin::Local) => __('toolkits.reader.about_local'),
            $isToolkit && $tree->isInBase($entry->frozen()) => __('toolkits.reader.about_base'),
            default => __('toolkits.reader.about_shipped'),
        };
    }

    /**
     * The reader with a toolkit's own tools, the toolkits in it and the images that have it.
     */
    private static function withToolkit(self $reader, ToolkitEntry $toolkit, EntryTree $tree): self
    {
        $frozen = $toolkit->frozen();
        $images = Container::getInstance()->make(ToolkitChoiceReader::class)->linesOf($toolkit->key);
        $tools = self::linesOf(self::entriesNamed($toolkit->linkedKeys(EntryType::Tool)));
        $included = self::linesOf(self::entriesNamed($toolkit->linkedKeys(EntryType::Toolkit)));

        $described = $reader->withFilledSection(__('toolkits.reader.tools'), $tools)
            ->withFilledSection(__('toolkits.reader.includes'), $included);

        if ($images !== []) {
            $held = $described->withCountedSection(__('toolkits.reader.images'), $images);

            return self::withInstaller($held, $tree->stepKeysUnder($frozen));
        }

        $noImages = $tree->isInBase($frozen) ? 'toolkits.reader.images_base' : 'toolkits.reader.images_none';

        $withoutImages = $described->withSection(__('toolkits.reader.images'), [
            ReaderLineData::from(['text' => __($noImages)]),
        ]);

        return self::withInstaller($withoutImages, $tree->stepKeysUnder($frozen));
    }

    /**
     * The reader with a counted section of the lines; the same reader when there are none.
     *
     * @param  string  $title
     * @param  list<ReaderLineData>  $lines
     * @return self
     */
    private function withFilledSection(string $title, array $lines): self
    {
        if ($lines === []) {
            return $this;
        }

        return $this->withCountedSection($title, $lines);
    }

    /**
     * The reader with the toolkits a tool is in, and what checks it.
     */
    private static function withTool(self $reader, ToolkitEntry $tool): self
    {
        $programs = $tool->availablePrograms();
        $arguments = array_map(self::quotedArgument(...), $tool->definition->value['arguments']);
        $holders = ToolkitEntry::query()->available()->reachingKey($tool->key)->forType(EntryType::Toolkit);

        $described = $reader
            ->withField(__('toolkits.reader.check'), implode(' ', [$programs[0], ...$arguments]))
            ->withCountedSection(__('toolkits.reader.in_kits'), self::linesOf($holders->orderedByName()->get()));

        return self::withInstaller($described, $tool->linkedKeys(EntryType::Step));
    }

    /**
     * An argument as a user would type it: in quotes when it holds a space.
     */
    private static function quotedArgument(string $argument): string
    {
        if (str_contains($argument, ' ')) {
            return "'{$argument}'";
        }

        return $argument;
    }

    /**
     * The reader with where an install step puts its files, its recipe, what it downloads and the tools it brings.
     */
    private static function withStep(self $reader, ToolkitEntry $step): self
    {
        $tools = ToolkitEntry::query()->available()->onAnyStep([$step->key])->orderedByName()->get();
        $needs = implode(', ', $step->linkedKeys(EntryType::Step)) ?: __('toolkits.reader.needs_nothing');

        return self::withFilesOf($reader, $step)
            ->withField(__('toolkits.reader.platforms'), implode(', ', $step->definition->value['platforms']))
            ->withField(__('toolkits.reader.needs'), $needs)
            ->withCountedSection(__('toolkits.reader.step_tools'), self::linesOf($tools));
    }

    /**
     * The reader with the folder of an install step and the recipe that fills it; a step whose programs the agent
     * already has says so.
     */
    private static function withFilesOf(self $reader, ToolkitEntry $step): self
    {
        $source = $step->definition->stepSource();

        if ($source->is(StepSource::Base)) {
            return $reader->withField(__('toolkits.reader.installs'), __('toolkits.reader.base'));
        }

        if ($source->is(StepSource::Lines)) {
            return $reader->withCopyableField(__('toolkits.reader.dockerfile'), $step->frozen()->stepLines());
        }

        $described = $reader->withCopyableField(__('toolkits.reader.folder'), "/opt/programs/{$step->key}");

        if ($source->is(StepSource::Archive)) {
            return $described;
        }

        $recipe = Container::getInstance()->make(StepRecipeReader::class)->recipeOf($step->frozen());
        $downloads = array_map(self::downloadLineOf(...), $recipe->releaseFiles);
        $dockerfile = trim($recipe->dockerfile);

        return $described
            ->withMarkdownBody("```\n{$dockerfile}\n```")
            ->withCountedSection(__('toolkits.reader.downloads'), $downloads);
    }

    /**
     * A file the recipe downloads: its name, with its platform, the site it comes from and the start of its digest.
     */
    private static function downloadLineOf(ReleaseFile $file): ReaderLineData
    {
        $name = basename($file->url);
        $site = parse_url($file->url, PHP_URL_HOST);
        $digest = substr($file->sha256, 0, self::DIGEST_LENGTH);
        $facts = implode(self::SEPARATOR, [$file->platform, $site, "sha256 {$digest}"]);

        return ReaderLineData::withLineUnder(rawurldecode($name), $facts);
    }

    /**
     * The reader with the install steps that bring the entry's programs at the side, each leading to its recipe; the base
     * when none does.
     *
     * @param  self  $reader
     * @param  list<string>  $stepKeys
     * @return self
     */
    private static function withInstaller(self $reader, array $stepKeys): self
    {
        $steps = self::linesOf(self::entriesNamed($stepKeys));

        if ($steps === []) {
            return $reader->withField(__('toolkits.reader.installed_by'), __('toolkits.reader.base'));
        }

        return $reader->withFactSection(__('toolkits.reader.installed_by'), $steps);
    }

    /**
     * The entries of the keys by name, those no longer in the catalogue included.
     *
     * @param  list<string>  $keys
     * @return Collection<int, ToolkitEntry>
     */
    private static function entriesNamed(array $keys): Collection
    {
        return ToolkitEntry::query()->withKeys($keys)->orderedByName()->get();
    }

    /**
     * The entries, each with the commands it gives and leading to its own page.
     *
     * @param  Collection<int, ToolkitEntry>  $entries
     * @return list<ReaderLineData>
     */
    private static function linesOf(Collection $entries): array
    {
        $tree = new CatalogueEntrySource()->treeOf($entries->values()->all());
        $lines = [];

        foreach ($entries as $entry) {
            $lines[] = self::lineOf($entry, implode(', ', $tree->commandsUnder($entry->frozen())));
        }

        return $lines;
    }

    /**
     * The line of one entry; it leads nowhere for an entry that is no longer in the catalogue, as that has no page.
     */
    private static function lineOf(ToolkitEntry $entry, string $commands): ReaderLineData
    {
        if ($entry->archived_at->isDefined()) {
            return ReaderLineData::withLineUnder($entry->name, $commands);
        }

        return ReaderLineData::linkingTo($entry->name, $commands, ToolkitListFilter::addressOf($entry));
    }

    /**
     * The numbers of the newest versions of the entry, the last one first.
     */
    private static function versionsOf(ToolkitEntry $entry): string
    {
        return $entry->getNewestRevisions(self::VERSIONS_LIMIT)->implode('number', ', ');
    }
}
