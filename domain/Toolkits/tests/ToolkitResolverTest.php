<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Domain\Toolkits\Catalogue\ToolkitResolver;
use Domain\Toolkits\Data\EntryDefinitionData;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Tests\Support\ListedEntrySource;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolkitResolver::class)]
final class ToolkitResolverTest extends EngineTestCase
{
    public function test_a_kit_resolves_into_its_entries_with_every_step_before_what_needs_it(): void
    {
        $source = $this->searchCatalogue()
            ->kit('web@1', ['jq@1'], ['search@1'])
            ->tool('jq@1', 'jq-files@1', ['jq'])
            ->step('jq-files@1');

        $manifest = $this->resolve($source, 'web@1');

        $this->assertSame(['jq-files@1', 'jq@1', 'rg-files@1', 'rg@1', 'search@1', 'web@1'], $this->pinsOf($manifest));
        $this->assertSame(['jq-files', 'rg-files'], $manifest->stepKeys);
        $this->assertSame(4, $source->reads);
    }

    public function test_the_same_choice_always_gives_the_same_digest_whatever_order_it_is_chosen_in(): void
    {
        $source = $this->searchCatalogue()->kit('web@1', [], ['search@1']);

        $first = $this->resolve($source, 'web@1', 'search@1');
        $second = $this->resolve($source, 'search@1', 'web@1');

        $this->assertSame($first->digest, $second->digest);
        $this->assertSame(64, strlen($first->digest));
        $this->assertNotSame($first->digest, $this->resolve($source, 'search@1')->digest);
    }

    public function test_a_tool_reached_along_two_paths_is_taken_once(): void
    {
        $source = $this->searchCatalogue()->kit('web@1', ['rg@1'], ['search@1']);

        $manifest = $this->resolve($source, 'web@1');

        $this->assertSame(['rg-files@1', 'rg@1', 'search@1', 'web@1'], $this->pinsOf($manifest));
    }

    public function test_a_kit_that_includes_itself_is_refused_naming_the_loop(): void
    {
        $source = $this->searchCatalogue()->kit('web@1', [], ['base@1'])->kit('base@1', [], ['web@1']);

        $this->assertRefused($source, 'toolkit.cycle', 'web@1 > base@1 > web@1', 'web@1');
    }

    public function test_two_tools_that_offer_one_program_are_refused_naming_both(): void
    {
        $source = new ListedEntrySource()
            ->kit('data@1', ['python@1', 'python-toolkit@1'])
            ->tool('python@1', 'python-files@1', ['python', 'pip'])
            ->tool('python-toolkit@1', 'python-files@1', ['python'])
            ->step('python-files@1');

        $this->assertRefused($source, 'toolkit.program_twice', 'python-toolkit@1', 'data@1');
    }

    public function test_a_kit_one_level_over_the_limit_is_refused_naming_its_path(): void
    {
        $source = new ListedEntrySource();

        for ($level = 1; $level < 30; $level++) {
            $next = $level + 1;

            $source->kit("kit-{$level}@1", [], ["kit-{$next}@1"]);
        }

        $source->kit('kit-30@1', ['rg@1'])->tool('rg@1', 'rg-files@1', ['rg'])->step('rg-files@1');

        $this->assertCount(32, $this->resolve($source, 'kit-1@1')->entries);

        $source->step('rg-files@1', ['extra@1'])->step('extra@1');

        $this->assertRefused($source, 'toolkit.too_large', 'kit-1@1 > kit-2@1', 'kit-1@1');
    }

    public function test_two_versions_of_one_entry_are_refused(): void
    {
        $source = $this->searchCatalogue()->kit('web@1', ['rg@2'], ['search@1'])->tool('rg@2', 'rg-files@1', ['rg']);

        $this->assertRefused($source, 'toolkit.mixed_versions', 'rg', 'web@1');
    }

    public function test_a_missing_entry_and_one_of_the_wrong_type_are_refused_naming_the_link(): void
    {
        $missing = $this->searchCatalogue()->kit('web@1', ['jq@1']);
        $wrongType = $this->searchCatalogue()->kit('web@1', ['rg-files@1']);

        $this->assertRefused($missing, 'toolkit.missing', 'web@1 > jq@1', 'web@1');
        $this->assertRefused($wrongType, 'toolkit.wrong_type', 'web@1 > rg-files@1', 'web@1');
        $this->assertRefused($this->searchCatalogue(), 'toolkit.wrong_type', 'rg@1', 'rg@1');
    }

    public function test_a_tool_offering_the_command_of_any_program_the_journal_runs_is_refused(): void
    {
        foreach ($this->app->make(AccountProviderRegistry::class)->all() as $provider) {
            $name = $provider->executableName();

            $source = new ListedEntrySource()
                ->kit('box@1', ['shell@1'])
                ->tool('shell@1', 'files@1', [$name])
                ->step('files@1');

            $this->assertRefused($source, 'toolkit.program_name', $name, 'box@1');
        }
    }

    public function test_a_reserved_or_badly_named_program_is_refused(): void
    {
        $reserved = new ListedEntrySource()
            ->kit('box@1', ['shell@1'])
            ->tool('shell@1', 'files@1', ['sh'])
            ->step('files@1');

        $badName = new ListedEntrySource()
            ->kit('box@1', ['shell@1'])
            ->tool('shell@1', 'files@1', ['Run Me'])
            ->step('files@1');

        $this->assertRefused($reserved, 'toolkit.program_name', 'sh', 'box@1');
        $this->assertRefused($badName, 'toolkit.program_name', 'Run Me', 'box@1');
    }

    public function test_a_program_the_install_step_does_not_have_is_refused_naming_the_step(): void
    {
        $source = new ListedEntrySource()->kit('box@1', ['xsv@1'])->tool('xsv@1', 'files@1', ['xsv'])->step('files@1');

        $this->assertRefused($source, 'toolkit.program_missing', 'files@1', 'box@1');
    }

    public function test_steps_that_share_no_platform_are_refused(): void
    {
        $source = $this->searchCatalogue()->step('rg-files@1', [], ['linux/amd64'])
            ->kit('web@1', ['jq@1'], ['search@1'])->tool('jq@1', 'jq-files@1', ['jq'])->step('jq-files@1', [], [
                'linux/arm64',
            ]);

        $this->assertRefused($source, 'toolkit.platforms', '', 'web@1');
    }

    public function test_a_newer_version_of_a_tool_leaves_the_kits_pinned_to_the_old_one_as_they_were(): void
    {
        $source = $this->searchCatalogue()->tool('rg@2', 'rg-files@1', ['rg', 'ripgrep']);

        $manifest = $this->resolve($source, 'search@1');

        $this->assertContains('rg@1', $this->pinsOf($manifest));
        $this->assertNotContains('rg@2', $this->pinsOf($manifest));
    }

    public function test_a_definition_with_a_key_its_type_does_not_have_is_refused(): void
    {
        $definition = EntryDefinitionData::from([
            'type' => 'toolkit',
            'value' => [
                'tools' => [],
                'includes' => [],
                'path' => '/usr/bin',
            ],
        ]);

        $this->expectExceptionObject(ToolkitRefused::definitionKeys());

        $definition->typed();
    }

    public function test_a_definition_reads_back_the_same_after_a_jsonb_round_trip(): void
    {
        $entry = $this->searchCatalogue()->entries([EntryReferenceData::from([
            'key' => 'rg',
            'version' => 1,
        ])])['rg@1'];

        $stored = json_encode($entry->definition->stored(), JSON_THROW_ON_ERROR);
        $item = DB::selectOne('select ?::jsonb as definition', [$stored]);
        $reloaded = EntryDefinitionData::from(json_decode($item->definition, true, flags: JSON_THROW_ON_ERROR));

        $this->assertEquals($entry->definition->typed()->toArray(), $reloaded->typed()->toArray());
    }

    /**
     * The catalogue of the Search kit: rg through its own install step.
     */
    private function searchCatalogue(): ListedEntrySource
    {
        return new ListedEntrySource()
            ->kit('search@1', ['rg@1'])
            ->tool('rg@1', 'rg-files@1', ['rg'])
            ->step('rg-files@1');
    }

    /**
     * The manifest of the chosen pins.
     */
    private function resolve(ListedEntrySource $source, string ...$pins): ToolkitManifestData
    {
        $chosen = array_map(self::reference(...), $pins);

        return $this->app->make(ToolkitResolver::class)->resolve($chosen, $source->entries(...));
    }

    /**
     * Asserts that resolving the pins is refused with the code, and that its message names the words.
     */
    private function assertRefused(ListedEntrySource $source, string $refusal, string $words, string ...$pins): void
    {
        try {
            $this->resolve($source, ...$pins);
        } catch (ToolkitRefused $refused) {
            $this->assertSame($refusal, $refused->refusal);
            $this->assertStringContainsString($words, $refused->getMessage());

            return;
        }

        $this->fail("Resolving was not refused with {$refusal}.");
    }

    /**
     * The pins of the manifest's entries, in its order.
     *
     * @param  ToolkitManifestData  $manifest
     * @return list<string>
     */
    private function pinsOf(ToolkitManifestData $manifest): array
    {
        return array_map(static fn (FrozenEntryData $entry): string => $entry->reference->pin(), $manifest->entries);
    }

    /**
     * The reference of a pin written as key@version.
     */
    private static function reference(string $pin): EntryReferenceData
    {
        [$key, $version] = explode('@', $pin);

        return EntryReferenceData::from([
            'key' => $key,
            'version' => (int) $version,
        ]);
    }
}
