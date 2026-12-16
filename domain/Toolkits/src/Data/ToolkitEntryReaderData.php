<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\StateTone;
use Domain\Toolkits\CatalogEntrySource;
use Domain\Toolkits\Dto\ReleaseFile;
use Domain\Toolkits\EntrySummaryReader;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Enums\StepSource;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\StepRecipeReader;
use Domain\Toolkits\ToolkitResolver;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * A catalogue entry in its reader: what it is, what it holds and what holds it, each with a link to it.
 */
final class ToolkitEntryReaderData extends RecordReaderData
{
    private const int MOST_VERSIONS = 50;

    private const string SEPARATOR = ' · ';

    private const int DIGEST_LENGTH = 12;

    /**
     * The entry's reader, with the parts of its type.
     */
    public static function fromToolkitEntry(ToolkitEntry $entry): RecordReaderData
    {
        $version = __('toolkits.reader.version', ['number' => $entry->version]);
        $reader = self::titled($entry->name)
            ->withIcon($entry->type->icon())
            ->withMeta(implode(self::SEPARATOR, [$entry->key, $version]))
            ->withSubtitle(self::aboutOf($entry))
            ->withField(__('toolkits.reader.type'), $entry->type->label());

        $described = match ($entry->type) {
            EntryType::Toolkit => self::withKit($reader, $entry),
            EntryType::Tool => self::withTool($reader, $entry),
            EntryType::Step => self::withStep($reader, $entry),
        };

        return self::withUsage($described, $entry)
            ->withCountedSection(__('toolkits.reader.versions'), self::versionLinesOf($entry));
    }

    /**
     * The reader with whether any profile has the entry on, and how many do.
     */
    private static function withUsage(RecordReaderData $reader, ToolkitEntry $entry): RecordReaderData
    {
        $profileCount = new CatalogEntrySource()->profileCounts([$entry->key])[$entry->key] ?? 0;

        if ($profileCount === 0) {
            return $reader->withState(__('toolkits.sections.disabled'), StateTone::Quiet);
        }

        $profiles = trans_choice('toolkits.profiles', $profileCount);

        return $reader->withState(__('toolkits.reader.enabled', ['profiles' => $profiles]), StateTone::Good);
    }

    /**
     * What to know about the entry before anything else: who keeps it up to date.
     */
    private static function aboutOf(ToolkitEntry $entry): string
    {
        return match ($entry->origin) {
            EntryOrigin::Shipped => __('toolkits.reader.about_shipped'),
            EntryOrigin::Local => __('toolkits.reader.about_local'),
        };
    }

    /**
     * The reader with a kit's tools, its own and those of the kits inside it, and those kits.
     */
    private static function withKit(self $reader, ToolkitEntry $kit): self
    {
        $contents = new ToolkitResolver()->closureOf($kit->frozen(), new CatalogEntrySource()->keptEntries(...));
        $tools = $contents->entriesOf(EntryType::Tool);
        $kits = $contents->entriesOf(EntryType::Toolkit);
        $toolKeys = array_map(static fn (FrozenEntryData $tool): string => $tool->reference->key, $tools);
        $addresses = self::addressesOf($toolKeys);
        $lines = [];

        foreach ($tools as $tool) {
            $line = self::toolLineOf($tool).self::kitThatAdds($tool, $kit, $kits);

            $lines[] = self::lineTo($tool->name, $line, $addresses[$tool->reference->key] ?? '');
        }

        $described = $reader
            ->withField(__('toolkits.reader.tools'), self::toolCountOf($kit, count($tools)))
            ->withCountedSection(__('toolkits.reader.tools'), $lines);
        $included = ToolkitEntry::query()->withKeys($kit->linkedKeys(EntryType::Toolkit))->orderedByName()->get();

        if ($included->isEmpty()) {
            return $described;
        }

        return $described->withCountedSection(__('toolkits.reader.includes'), self::summaryLinesOf($included));
    }

    /**
     * How many tools a kit has, and how many of them it names itself when others come from the kits inside it.
     */
    private static function toolCountOf(ToolkitEntry $kit, int $count): string
    {
        $direct = count($kit->linkedKeys(EntryType::Tool));

        if ($direct === $count) {
            return (string) $count;
        }

        return trans_choice('toolkits.reader.tools_direct', $direct, ['total' => $count]);
    }

    /**
     * The reader with a tool's programs, its check and its install step, and the kits it is in.
     */
    private static function withTool(self $reader, ToolkitEntry $tool): self
    {
        $value = $tool->definition->value;
        $programs = $tool->offeredPrograms();
        $arguments = array_map(self::quotedArgument(...), $value['arguments']);
        $check = implode(' ', [$programs[0], ...$arguments]);
        $step = ToolkitEntry::query()->withKeys($tool->linkedKeys(EntryType::Step))->get();

        return $reader
            ->withField(__('toolkits.reader.programs'), implode(', ', $programs))
            ->withField(__('toolkits.reader.check'), $check)
            ->withField(__('toolkits.reader.group'), $value['group'])
            ->withSection(__('toolkits.reader.step'), self::summaryLinesOf($step))
            ->withCountedSection(__('toolkits.reader.in_kits'), self::kitLinesOf($tool, [$tool->key]));
    }

    /**
     * An argument as a person would type it: in quotes when it holds a space.
     */
    private static function quotedArgument(string $argument): string
    {
        return str_contains($argument, ' ') ? "'{$argument}'" : $argument;
    }

    /**
     * The reader with where an install step puts its files, its recipe, and the tools and kits that use it.
     */
    private static function withStep(self $reader, ToolkitEntry $step): self
    {
        $tools = ToolkitEntry::query()->available()->onAnyStep([$step->key])->orderedByName()->get();
        $needs = implode(', ', $step->linkedKeys(EntryType::Step)) ?: __('toolkits.reader.needs_nothing');
        $toolKeys = array_map(static fn (ToolkitEntry $tool): string => $tool->key, array_values($tools->all()));

        return self::withFilesOf($reader, $step)
            ->withField(__('toolkits.reader.platforms'), implode(', ', $step->definition->value['platforms']))
            ->withField(__('toolkits.reader.needs'), $needs)
            ->withCountedSection(__('toolkits.reader.step_tools'), self::summaryLinesOf($tools))
            ->withCountedSection(__('toolkits.reader.in_kits'), self::kitLinesOf($step, $toolKeys));
    }

    /**
     * The reader with the folder of an install step and the recipe that fills it; a step whose programs the agent
     * already has says so.
     */
    private static function withFilesOf(self $reader, ToolkitEntry $step): self
    {
        $source = $step->definition->stepSource();

        if ($source->is(StepSource::Base)) {
            return $reader->withField(__('toolkits.reader.installs'), __('toolkits.summary.base'));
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
     * Which kit inside the kit brings a tool in, as the end of the tool's line; nothing for a tool of the kit itself.
     *
     * @param  FrozenEntryData  $tool
     * @param  ToolkitEntry  $kit
     * @param  list<FrozenEntryData>  $kits
     * @return string
     */
    private static function kitThatAdds(FrozenEntryData $tool, ToolkitEntry $kit, array $kits): string
    {
        $pin = $tool->reference->pin();

        if (in_array($tool->reference->key, $kit->linkedKeys(EntryType::Tool), true)) {
            return '';
        }

        $from = array_find($kits, static fn (FrozenEntryData $inner): bool => isset($inner->linkedPins()[$pin]));

        return self::SEPARATOR.__('toolkits.reader.from', ['name' => $from?->name]);
    }

    /**
     * The programs of a tool and its install step.
     */
    private static function toolLineOf(FrozenEntryData $tool): string
    {
        $programs = implode(', ', $tool->offeredPrograms());

        $step = array_key_first($tool->linkedPins());

        return implode(self::SEPARATOR, [$programs, Str::before((string) $step, '@')]);
    }

    /**
     * The entries, each a line that says what it holds and links to it.
     *
     * @param  Collection<int, ToolkitEntry>  $entries
     * @return list<ReaderLineData>
     */
    private static function summaryLinesOf(Collection $entries): array
    {
        $summaries = new EntrySummaryReader()->summariesOf(array_values($entries->all()));
        $addresses = self::addressesOf(array_keys($summaries));
        $lines = [];

        foreach ($entries as $entry) {
            $lines[] = self::lineTo($entry->name, $summaries[$entry->key], $addresses[$entry->key] ?? '');
        }

        return $lines;
    }

    /**
     * Every kit the entry is in, each a link to it; one that only has it through another kit names that kit.
     *
     * @param  ToolkitEntry  $entry
     * @param  list<string>  $toolKeys  the tools that bring the entry into a kit
     * @return list<ReaderLineData>
     */
    private static function kitLinesOf(ToolkitEntry $entry, array $toolKeys): array
    {
        $kits = ToolkitEntry::query()
            ->available()
            ->ofType(EntryType::Toolkit)
            ->reachingKey($entry->key)
            ->orderedByName()
            ->get();
        $names = $kits->pluck('name', 'key');
        $lines = [];

        foreach ($kits as $kit) {
            $isDirect = array_intersect($toolKeys, $kit->linkedKeys(EntryType::Tool)) !== [];
            $parts = [
                $kit->key,
            ];

            if (! $isDirect) {
                $between = array_intersect($kit->linkedKeys(EntryType::Toolkit), $names->keys()->all());
                $betweenNames = array_map(static fn (string $key): string => $names[$key], $between);

                $parts[] = __('toolkits.reader.through', ['name' => implode(', ', $betweenNames)]);
            }

            $line = implode(self::SEPARATOR, $parts);

            $lines[] = ReaderLineData::linkingTo($kit->name, $line, ToolkitListFilter::addressOf($kit));
        }

        return $lines;
    }

    /**
     * The newest versions of the entry, each with the day it was shipped or saved.
     *
     * @return list<ReaderLineData>
     */
    private static function versionLinesOf(ToolkitEntry $entry): array
    {
        $text = match ($entry->origin) {
            EntryOrigin::Shipped => 'toolkits.reader.version_shipped',
            EntryOrigin::Local => 'toolkits.reader.version_saved',
        };
        $versions = $entry->getNewestRevisions(self::MOST_VERSIONS);
        $lines = [];

        foreach ($versions as $revision) {
            $title = __('toolkits.reader.version_title', ['number' => $revision->number]);
            $when = __($text, ['date' => $revision->created_at?->isoFormat('D MMM YYYY')]);

            $lines[] = ReaderLineData::withLineUnder($title, $when);
        }

        return $lines;
    }

    /**
     * A line that links to its entry, or a plain one for an entry that is no longer in the catalogue.
     */
    private static function lineTo(string $name, string $line, string $address): ReaderLineData
    {
        if ($address === '') {
            return ReaderLineData::withLineUnder($name, $line);
        }

        return ReaderLineData::linkingTo($name, $line, $address);
    }

    /**
     * The address of each available entry of the keys, by key.
     *
     * @param  list<string>  $keys
     * @return array<string, string>
     */
    private static function addressesOf(array $keys): array
    {
        $addresses = [];

        foreach (ToolkitEntry::query()->available()->withKeys($keys)->get() as $entry) {
            $addresses[$entry->key] = ToolkitListFilter::addressOf($entry);
        }

        return $addresses;
    }
}
