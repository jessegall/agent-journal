<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Toolkits\Commands\CreateToolkitEntry\CreateToolkitEntryCommand;
use Domain\Toolkits\Data\CreateToolkitEntryData;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Events\ToolkitEntryCreated;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\ToolkitsApi;
use Illuminate\Support\Facades\DB;

#[CommandTest(CreateToolkitEntryCommand::class)]
final class CreateToolkitEntryTest extends EngineTestCase
{
    use SeedsToolkitEntries;

    public function test_an_author_creates_a_local_kit_at_version_one_with_what_it_reaches(): void
    {
        $this->recordEvents();

        $search = $this->seedSearch();

        $this->assertSame(1, $search->version);
        $this->assertTrue($search->origin->is(EntryOrigin::Local));
        $this->assertTrue($search->type->is(EntryType::Toolkit));
        $this->assertSame(['rg-files', 'rg', 'search'], $search->firstRevision()->get()->reachable_keys);
        $this->assertTrue($this->domain(ToolkitsApi::class)->find($search->id)->isDefined());
        $this->assertRaised(ToolkitEntryCreated::class, fn (ToolkitEntryCreated $event): bool => $event->entryId === $search->id);
    }

    public function test_an_agent_names_what_goes_in_the_kit_and_a_second_kit_of_one_name_gets_its_toolkit_key(): void
    {
        $this->seedSearch();

        $data = CreateToolkitEntryData::from([
            'name' => 'Web',
            'contents' => ['search', 'rg@1'],
        ]);

        $first = $this->entryOf($this->dispatch(new CreateToolkitEntryCommand($data)));
        $second = $this->entryOf($this->dispatch(new CreateToolkitEntryCommand($data)));

        $this->assertSame('web', $first->key);
        $this->assertSame('web-2', $second->key);

        $this->assertEqualsCanonicalizing([
            'rg-files',
            'rg',
            'search',
            'web',
        ], $first->firstRevision()->get()->reachable_keys);
    }

    public function test_a_kit_whose_name_was_taken_since_its_author_reviewed_it_is_refused(): void
    {
        $this->seedSearch();

        $reviewed = $this->creation('web', $this->kitValue([], ['search@1']));

        $data = CreateToolkitEntryData::from([
            'name' => 'Web',
            'contents' => ['rg@1'],
        ]);

        $this->dispatch(new CreateToolkitEntryCommand($data));

        $this->assertRefused(ToolkitRefused::previewChanged(), $reviewed);
        $this->assertSame(1, DB::table('toolkit_entries')->where('name', 'Web')->count());
    }

    public function test_a_change_the_author_did_not_review_is_refused(): void
    {
        $this->seedSearch();

        $creation = $this->creation('web', $this->kitValue([], ['search@1']));

        $unreviewed = CreateToolkitEntryData::from([
            ...$creation->toArray(),
            'preview' => str_repeat('0', 64),
        ]);

        $this->assertRefused(ToolkitRefused::previewChanged(), $unreviewed);
    }

    public function test_a_name_the_catalogue_does_not_hold_is_refused_and_nothing_is_written(): void
    {
        $this->seedSearch();

        $creation = CreateToolkitEntryData::from([
            'name' => 'Web',
            'contents' => ['jq'],
        ]);

        $this->assertRefused(ToolkitRefused::missing([], 'jq'), $creation);
        $this->assertSame(0, DB::table('toolkit_entries')->where('key', 'web')->count());
    }

    public function test_an_author_creates_a_tool_from_an_install_step_with_its_commands_and_its_check(): void
    {
        $this->seedSearch();

        $data = CreateToolkitEntryData::from([
            'name' => 'ripgrep',
            'contents' => [],
            'tool' => [
                'step' => 'rg-files',
                'commands' => ['ripgrep' => 'rg'],
                'arguments' => ['--version'],
            ],
        ]);

        $tool = $this->entryOf($this->dispatch(new CreateToolkitEntryCommand($data)));

        $this->assertTrue($tool->type->is(EntryType::Tool));
        $this->assertTrue($tool->origin->is(EntryOrigin::Local));
        $this->assertSame(['ripgrep'], $tool->availablePrograms());
        $this->assertContains('rg-files', $tool->firstRevision()->get()->reachable_keys);
    }

    public function test_a_tool_whose_command_another_tool_gives_is_refused(): void
    {
        $this->seedSearch();

        $data = CreateToolkitEntryData::from([
            'name' => 'Second rg',
            'contents' => [],
            'tool' => [
                'step' => 'rg-files',
                'commands' => ['rg' => 'rg'],
                'arguments' => [],
            ],
        ]);

        $this->assertRefused(ToolkitRefused::programTaken('rg', 'rg'), $data);
        $this->assertSame(0, DB::table('toolkit_entries')->where('key', 'second-rg')->count());
    }

    /**
     * Asserts that creating the entry is refused as the refusal says.
     */
    private function assertRefused(ToolkitRefused $expected, CreateToolkitEntryData $data): void
    {
        try {
            $this->dispatch(new CreateToolkitEntryCommand($data));
        } catch (ToolkitRefused $refused) {
            $this->assertSame($expected->refusal, $refused->refusal);
            $this->assertSame($expected->getMessage(), $refused->getMessage());

            return;
        }

        $this->fail("Creating {$data->name} was not refused.");
    }
}
