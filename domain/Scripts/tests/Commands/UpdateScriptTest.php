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
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Events\ScriptUpdated;
use Domain\Scripts\Exceptions\ScriptRefused;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[CommandTest(UpdateScriptCommand::class)]
final class UpdateScriptTest extends EngineTestCase
{
    use SeedsProfiles;

    private const string SAMPLE_CAREFUL_REVIEW = 'Careful review';

    private const string BROKEN_SOURCE = "ON Nowhere AS event\nEND\n";

    private const string CHANGED_SOURCE = "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"Read the diff twice.\"\nEND\n";

    public function test_the_segments_given_change(): void
    {
        $script = $this->script();

        $this->recordEvents();

        $data = UpdateScriptData::new(self::SAMPLE_CAREFUL_REVIEW);

        $updated = $this->dispatch(new UpdateScriptCommand($script->id, None::create(), $data));

        $this->assertSame(self::SAMPLE_CAREFUL_REVIEW, $updated->name);
        $this->assertSame($script->source, $updated->source);
        $this->assertRaised(ScriptUpdated::class);
    }

    public function test_a_changed_source_becomes_the_next_revision(): void
    {
        $script = $this->script();
        $data = UpdateScriptData::new(source: self::CHANGED_SOURCE);

        $this->dispatch(new UpdateScriptCommand($script->id, None::create(), $data));

        $this->assertSame(self::CHANGED_SOURCE, Script::query()->findOrFail($script->id)->source);

        $this->assertDatabaseHas('script_revisions', [
            'script_id' => $script->id,
            'number' => 2,
            'source' => self::CHANGED_SOURCE,
        ]);
    }

    public function test_the_same_source_makes_no_revision(): void
    {
        $script = $this->script();
        $data = UpdateScriptData::new(source: $script->source);

        $this->dispatch(new UpdateScriptCommand($script->id, None::create(), $data));

        $this->assertDatabaseCount('script_revisions', 1);
    }

    public function test_a_source_that_gives_a_shared_store_another_type_is_refused(): void
    {
        $this->actor();

        $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Counting',
                    source: "GLOBAL STORE reviews = 0\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
                ),
            ),
        );

        $labelling = $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Labelling',
                    source: "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
                ),
            ),
        );

        $data = UpdateScriptData::new(
            source: "GLOBAL STORE reviews = \"none\"\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
        );

        $this->assertThrows(
            fn () => $this->dispatch(new UpdateScriptCommand($labelling->id, None::create(), $data)),
            ScriptRefused::class,
        );
    }

    public function test_a_source_that_does_not_read_is_refused(): void
    {
        $script = $this->script();
        $data = UpdateScriptData::new(source: "ON Nowhere AS event\nEND\n");
        $command = new UpdateScriptCommand($script->id, None::create(), $data);

        $this->assertThrows(fn () => $this->dispatch($command), ValidationException::class);
        $this->assertDatabaseCount('script_revisions', 1);
    }

    public function test_a_save_over_a_version_saved_after_the_writer_started_is_refused_and_keeps_both(): void
    {
        $script = $this->script();
        $started = $script->source;

        $firstData = UpdateScriptData::new(
            source: "ON Journal.Agents.Hooks.StopRequested AS hook\n  SEND \"theirs\"\nEND\n",
        );

        $secondData = UpdateScriptData::new(
            source: "ON Journal.Agents.Hooks.StopRequested AS hook\n  SEND \"mine\"\nEND\n",
        );

        $this->dispatch(new UpdateScriptCommand($script->id, new Some($started), $firstData));

        $this->assertThrows(
            fn () => $this->dispatch(new UpdateScriptCommand($script->id, new Some($started), $secondData)),
            ScriptRefused::class,
        );

        $this->assertDatabaseHas('scripts', [
            'id' => $script->id,
            'source' => $firstData->source,
        ]);
    }

    private function script(): ScriptResource
    {
        $source = "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"Read the diff.\"\nEND\n";

        $this->actor();

        return $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Review', source: $source)),
        );
    }

    public function test_somebody_but_the_creator_of_its_record_changes_it_too(): void
    {
        $this->actor();

        $dataData = CreateScriptData::new('Bound', "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n");

        $binding = RecordReference::to(Profile::class, $this->profile()->id);
        $script = $this->dispatch(new CreateScriptCommand(new Some($binding->toText()), $dataData));

        $this->actor();

        $changedData = UpdateScriptData::new('Renamed');

        $this->dispatch(new UpdateScriptCommand($script->id, None::create(), $changedData));

        $this->assertDatabaseHas('scripts', [
            'id' => $script->id,
            'name' => 'Renamed',
        ]);
    }

    public function test_a_rename_reads_no_competing_script(): void
    {
        $script = $this->script();
        $data = UpdateScriptData::new(self::SAMPLE_CAREFUL_REVIEW);

        $this->recordEvents();

        DB::enableQueryLog();

        $this->dispatch(new UpdateScriptCommand($script->id, None::create(), $data));

        $revisionReads = array_filter(
            DB::getQueryLog(),
            static fn (array $query): bool => str_contains($query['query'], 'script_revisions'),
        );

        $this->assertSame([], array_values($revisionReads));
    }
}
