<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Events\ScriptCreated;
use Domain\Scripts\Exceptions\ScriptRefused;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Nodes\SendNode;
use Domain\Scripts\Runs\CompiledScriptCache;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;

#[CommandTest(CreateScriptCommand::class)]
final class CreateScriptTest extends EngineTestCase
{
    use SeedsProfiles;

    /**
     * The stop source.
     */
    private const string STOP_SOURCE = "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n";

    public function test_a_script_that_reads_is_saved(): void
    {
        $this->recordEvents();

        $source = "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  IF hook.prompt IS \"review\"\n    SEND \"Read the diff.\"\n  END\nEND\n";

        $this->actor();

        $script = $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::from([
            'name' => 'Review',
            'source' => $source,
        ])));

        $this->assertSame('Review', $script->name);

        $this->assertDatabaseHas('script_revisions', [
            'script_id' => $script->id,
            'number' => 1,
            'source' => $source,
        ]);

        $this->assertRaised(ScriptCreated::class);
    }

    public function test_the_saved_version_holds_the_script_compiled(): void
    {
        $source = "GLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"Read the diff.\"\nEND\n";

        $this->actor();

        $script = $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::from([
            'name' => 'Review',
            'source' => $source,
        ])));

        $compiled = Script::query()->findOrFail($script->id)->firstRevision()->get()->compiled->get();

        $this->assertSame('Journal.Agents.Hooks.PromptSubmitted', $compiled->blocks[0]->trigger);
        $this->assertInstanceOf(SendNode::class, $compiled->blocks[0]->children[0]);
    }

    public function test_a_shared_store_of_another_type_than_a_saved_script_gives_it_is_refused(): void
    {
        $this->actor();

        $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::from([
            'name' => 'Counting',
            'source' => self::sharedStoreScript('0'),
        ])));

        $this->assertThrows(
            fn () => $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::from([
                'name' => 'Labelling',
                'source' => self::sharedStoreScript('"none"'),
            ]))),
            ScriptRefused::class,
        );

        $this->assertDatabaseCount('scripts', 1);
    }

    public function test_a_script_that_does_not_read_is_refused_with_its_line(): void
    {
        $data = CreateScriptData::from([
            'name' => 'Broken',
            'source' => "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"Read the diff.\"\n",
        ]);

        $this->actor();

        $command = new CreateScriptCommand(None::create(), $data);

        $this->assertThrows(fn () => $this->dispatch($command), ValidationException::class);
        $this->assertDatabaseCount('scripts', 0);
        $this->assertDatabaseCount('script_revisions', 0);
    }

    public function test_a_script_naming_what_the_journal_does_not_have_is_refused(): void
    {
        $authenticatedActorId = $this->actor()->getKey();

        $unknownData = CreateScriptData::from([
            'name' => 'Dirty',
            'source' => "ON Journal.Agents.Hooks.StopRequested AS hook\n  REQUIRE NOT workspace.dirty\nEND\n",
        ]);

        $runData = CreateScriptData::from([
            'name' => 'Run',
            'source' => "ON Journal.Agents.Hooks.StopRequested AS hook\n  RUN tests\nEND\n",
        ]);

        $this->assertThrows(fn () => $this->dispatch(new CreateScriptCommand(None::create(), $unknownData)), ValidationException::class);
        $this->assertThrows(fn () => $this->dispatch(new CreateScriptCommand(None::create(), $runData)), ValidationException::class);
    }

    public function test_a_blank_name_is_refused(): void
    {
        $this->actor();

        $command = new CreateScriptCommand(None::create(), CreateScriptData::from([
            'name' => '  ',
            'source' => "ON Journal.Agents.Hooks.StopRequested AS hook\nEND\n",
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), ValidationException::class);
    }

    /**
     * A script with the shared store reviews, starting at the value.
     */
    private static function sharedStoreScript(string $start): string
    {
        return "GLOBAL STORE reviews = {$start}\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n";
    }

    public function test_a_script_of_a_profile_stays_out_of_the_list_and_keeps_its_record(): void
    {
        $this->actor();

        $binding = $this->bindingOf($this->profile()->id);

        $data = CreateScriptData::from([
            'name' => 'Profile',
            'source' => self::STOP_SOURCE,
        ]);

        $script = $this->dispatch(new CreateScriptCommand(new Some($binding->toText()), $data));

        $this->assertDatabaseHas('scripts', [
            'id' => $script->id,
            'binding_type' => $binding->type,
            'binding_id' => $binding->id,
        ]);

        $blocks = $this->domain(CompiledScriptCache::class)->blocksOf('Journal.Agents.Hooks.StopRequested');

        $this->assertEquals([new Some($binding->toText())], array_column($blocks, 'binding'));

        $this->get(route('scripts.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 0)
            ->etc());
    }

    public function test_a_script_of_a_profile_somebody_else_created_is_made_too(): void
    {
        $this->actor();

        $binding = $this->bindingOf($this->profile()->id);

        $this->actor();

        $data = CreateScriptData::from([
            'name' => 'Shared',
            'source' => self::STOP_SOURCE,
        ]);

        $this->dispatch(new CreateScriptCommand(new Some($binding->toText()), $data));

        $this->assertDatabaseHas('scripts', [
            'name' => 'Shared',
            'binding_id' => $binding->id,
        ]);
    }

    public function test_a_script_of_a_record_no_domain_registers_is_refused(): void
    {
        $this->actor();

        $data = CreateScriptData::from([
            'name' => 'Nowhere',
            'source' => self::STOP_SOURCE,
        ]);

        $command = new CreateScriptCommand(new Some('planet:01ARZ3NDEKTSV4RRFFQ69G5FAV'), $data);

        $this->assertThrows(fn () => $this->dispatch($command), ScriptRefused::class);
        $this->assertDatabaseCount('scripts', 0);
    }

    /**
     * The profile as the record a script belongs to.
     */
    private function bindingOf(string $profileId): RecordReference
    {
        return RecordReference::to(Profile::class, $profileId);
    }
}
