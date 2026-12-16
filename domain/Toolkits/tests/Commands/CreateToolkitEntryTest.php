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
        $this->assertRaisedTimes(ToolkitEntryCreated::class, 2);
    }

    public function test_the_second_author_of_one_key_is_refused_and_nothing_is_written(): void
    {
        $this->seedSearch();

        $first = $this->creation('web', 'toolkit', $this->kitValue([], ['search@1']));
        $second = $this->creation('web', 'toolkit', $this->kitValue(['rg@1']));

        $this->dispatch(new CreateToolkitEntryCommand($first));

        $this->assertRefused(ToolkitRefused::keyTaken('web'), $second);
        $this->assertSame(1, DB::table('toolkit_entries')->where('key', 'web')->count());
    }

    public function test_a_change_the_author_did_not_review_is_refused(): void
    {
        $this->seedSearch();

        $creation = $this->creation('web', 'toolkit', $this->kitValue([], ['search@1']));
        $unreviewed = CreateToolkitEntryData::from([
            ...$creation->toArray(),
            'preview' => str_repeat('0', 64),
        ]);

        $this->assertRefused(ToolkitRefused::previewChanged(), $unreviewed);
    }

    public function test_an_install_step_written_by_hand_is_refused(): void
    {
        $step = CreateToolkitEntryData::from([
            'key' => 'my-files',
            'name' => 'My files',
            'definition' => [
                'type' => 'step',
                'value' => [
                    'requires' => [],
                    'platforms' => [
                        'linux/amd64',
                    ],
                    'source' => 'shipped',
                    'recipeDigest' => str_repeat('a', 64),
                    'inputs' => [],
                ],
            ],
            'preview' => '',
        ]);

        $this->assertRefused(ToolkitRefused::stepWritten(), $step);
    }

    public function test_a_kit_that_links_a_missing_entry_is_refused_and_nothing_is_written(): void
    {
        $this->seedSearch();

        $creation = CreateToolkitEntryData::from([
            'key' => 'web',
            'name' => 'Web',
            'definition' => [
                'type' => 'toolkit',
                'value' => $this->kitValue(['jq@1']),
            ],
            'preview' => '',
        ]);

        $this->assertRefused(ToolkitRefused::missing(['web@1'], 'jq@1'), $creation);
        $this->assertSame(0, DB::table('toolkit_entries')->where('key', 'web')->count());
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

        $this->fail("Creating {$data->key} was not refused.");
    }
}
