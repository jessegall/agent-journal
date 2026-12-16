<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use App\Engine\Testing\Attributes\WritesRows;
use Domain\Toolkits\Catalog\EntryReviewer;
use Domain\Toolkits\Catalog\ToolkitDigest;
use Domain\Toolkits\Commands\CreateToolkitEntry\CreateToolkitEntryCommand;
use Domain\Toolkits\Data\CreateToolkitEntryData;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Resources\ToolkitEntryResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seeds catalogue entries for toolkit tests: kits and tools through their command with the review their author would
 * see, and install steps straight into the tables, as only the journal's own catalogue and checked releases add steps.
 */
trait SeedsToolkitEntries
{
    /**
     * Creates the Search kit: the tool rg through its install step.
     */
    protected function seedSearch(): ToolkitEntry
    {
        $this->seedStep('rg-files');

        $this->createEntry('rg', 'tool', $this->toolValue('rg-files', ['rg']));

        return $this->createEntry('search', 'toolkit', $this->kitValue(['rg@1']));
    }

    /**
     * Creates a local entry through its command, with the fingerprint of its review.
     *
     * @param  string  $key
     * @param  string  $type
     * @param  array<string, mixed>  $value
     * @return ToolkitEntry
     */
    protected function createEntry(string $key, string $type, array $value): ToolkitEntry
    {
        $data = $this->creation($key, $type, $value);

        return $this->entryOf($this->dispatch(new CreateToolkitEntryCommand($data)));
    }

    /**
     * The saved entry a command answered with.
     */
    protected function entryOf(ToolkitEntryResource $resource): ToolkitEntry
    {
        return ToolkitEntry::query()->findOrFail($resource->id);
    }

    /**
     * The creation of a local entry with the fingerprint of its review as the catalogue stands now.
     *
     * @param  string  $key
     * @param  string  $type
     * @param  array<string, mixed>  $value
     * @return CreateToolkitEntryData
     */
    protected function creation(string $key, string $type, array $value): CreateToolkitEntryData
    {
        $fields = [
            'key' => $key,
            'name' => ucfirst($key),
            'definition' => [
                'type' => $type,
                'value' => $value,
            ],
            'preview' => '',
        ];

        $review = $this->app->make(EntryReviewer::class)->creation(CreateToolkitEntryData::from($fields));

        return CreateToolkitEntryData::from([...$fields, 'preview' => $review->fingerprint]);
    }

    /**
     * Writes an install step at version 1 into the catalogue's tables.
     *
     * @param  string  $key
     * @param  string  $source
     * @param  array<string, mixed>  $inputs
     * @return void
     */
    #[WritesRows('a step of a made-up release, which only the release importer writes')]
    protected function seedStep(string $key, string $source = 'shipped', array $inputs = []): void
    {
        $inputs['exports'] = [
            'rg' => "/opt/programs/{$key}/bin/rg",
            'jq' => "/opt/programs/{$key}/bin/jq",
        ];

        $definition = [
            'type' => 'step',
            'value' => [
                'requires' => [],
                'platforms' => [
                    'linux/amd64',
                    'linux/arm64',
                ],
                'source' => $source,
                'recipeDigest' => str_repeat('a', 64),
                'inputs' => $inputs,
            ],
        ];

        $entryId = (string) Str::ulid();
        $json = json_encode($definition, JSON_THROW_ON_ERROR);

        DB::table('toolkit_entries')->insert([
            'id' => $entryId,
            'key' => $key,
            'type' => 'step',
            'origin' => 'shipped',
            'name' => $key,
            'version' => 1,
            'definition' => $json,
            'words' => $key,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('toolkit_revisions')->insert([
            'id' => (string) Str::ulid(),
            'toolkit_entry_id' => $entryId,
            'number' => 1,
            'name' => $key,
            'definition' => $json,
            'digest' => ToolkitDigest::of($definition),
            'reachable_keys' => json_encode([$key], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * The value of a tool of one step and its programs.
     *
     * @param  string  $step
     * @param  list<string>  $programs
     * @return array<string, mixed>
     */
    protected function toolValue(string $step, array $programs): array
    {
        return [
            'step' => [
                'key' => $step,
                'version' => 1,
            ],
            'programs' => array_combine($programs, $programs),
            'arguments' => [
                '--version',
            ],
            'group' => 'Search',
        ];
    }

    /**
     * The value of a kit of the pinned tools and kits.
     *
     * @param  list<string>  $tools
     * @param  list<string>  $includes
     * @return array<string, mixed>
     */
    protected function kitValue(array $tools, array $includes = []): array
    {
        return [
            'tools' => array_map($this->referenceOf(...), $tools),
            'includes' => array_map($this->referenceOf(...), $includes),
        ];
    }

    /**
     * The reference of a pin written as key@version.
     *
     * @return array{key: string, version: int}
     */
    private function referenceOf(string $pin): array
    {
        [$key, $version] = explode('@', $pin);

        return [
            'key' => $key,
            'version' => (int) $version,
        ];
    }
}
