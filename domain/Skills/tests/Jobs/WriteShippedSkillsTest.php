<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\Publishing\Contracts\PublishedFileReader;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Dto\AgentFile;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Updates\Events\UpdateChanged;
use App\Models\User;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Commands\WriteShippedSkill\WriteShippedSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Exceptions\SkillRefused;
use Domain\Skills\Jobs\WriteShippedSkills;
use Domain\Skills\Models\Skill;
use Domain\Skills\Publishing\PinnedSkillReader;
use Domain\Skills\Publishing\SkillFileSource;
use Domain\Skills\Shipping\ShippedSkillWriter;
use Illuminate\Contracts\Events\Dispatcher;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(WriteShippedSkills::class)]
final class WriteShippedSkillsTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_every_agent_must_read_the_memory_skill_the_journal_ships(): void
    {
        $this->owner();
        $this->write();
        $this->write();

        $skill = Skill::query()->shippedAs('memory')->sole();

        $this->assertSame(['Memory', 'journal-memory', true], [$skill->name, $skill->folder_name, $skill->is_required]);
        $this->assertStringContainsString('memories_create', $skill->body);
    }

    public function test_the_page_of_a_skill_the_journal_ships_names_the_journal_as_its_writer(): void
    {
        $this->owner();
        $this->write();

        $skill = Skill::query()->shippedAs('memory')->sole();
        $journal = __('core.editor.journal');

        $this->get(route('skills.show', $skill->id))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('text.authorName', $journal)
            ->where('text.authorLine', $journal));

        $this->get(route('skills.history', $skill->id))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('versions.0.name', $journal));
    }

    public function test_the_large_parts_an_agent_does_not_always_use_are_skills_it_reads_when_it_does(): void
    {
        $this->owner();
        $this->write();

        $names = Skill::query()->where('is_required', false)->orderBy('name')->pluck('name')->all();

        $this->assertSame(
            ['Automations', 'Books', 'Documents', 'Integrations', 'Plans', 'Profiles', 'Subagents', 'Toolkits'],
            $names,
        );
    }

    public function test_how_the_large_parts_of_the_journal_work_is_read_at_every_start(): void
    {
        $this->owner();
        $this->write();

        $names = Skill::query()->required()->orderBy('name')->pluck('name')->all();

        $this->assertSame(['Memory', 'Messages', 'Processes', 'Search', 'Tasks', 'The journal'], $names);
    }

    public function test_an_agent_on_the_users_machine_reads_the_small_parts_as_one_skill(): void
    {
        $this->owner();
        $this->write();

        $agent = $this->terminalAgent();
        $skill = Skill::query()->shippedAs('journal')->sole();
        $skills = $this->app->make(PinnedSkillReader::class);
        $read = $skills->readingOf($agent->actorId(), $skill->asResource());

        $this->assertSame($this->app->make(InstructionComposer::class)->textFor($agent), $read->body);
        $this->assertContains($skill->id, $skills->requiredSkillIdsOf($agent->actorId()));
        $this->assertNotContains($skill->id, $skills->requiredSkillIdsOf($this->agentActor()->actorId()));
    }

    public function test_an_agent_in_a_container_gets_no_file_of_the_skill_it_has_in_its_instructions(): void
    {
        $this->owner();
        $this->write();

        $path = SkillFileSource::pathOf(Skill::query()->shippedAs('journal')->sole()->asResource())->relative;
        $memoryPath = SkillFileSource::pathOf(Skill::query()->shippedAs('memory')->sole()->asResource())->relative;

        $inContainer = $this->skillPathsOf($this->agentActor());

        $this->assertNotContains($path, $inContainer);
        $this->assertContains($memoryPath, $inContainer);
        $this->assertContains($path, $this->skillPathsOf($this->terminalAgent()));
    }

    public function test_an_agent_whose_version_has_no_memory_skill_yet_must_read_it_too(): void
    {
        $this->owner();

        $agentId = $this->agentActor()->actorId();

        $this->dispatch(new CreatePublicationVersionCommand($agentId, 0, CreatePublicationVersionData::new([])));
        $this->dispatch(new PublishAgentFilesCommand([$agentId]));
        $this->write();

        $this->assertSame(
            Skill::query()->required()->whereNot('shipped_key', 'journal')->oldest('number')->pluck('id')->all(),
            $this->app->make(PinnedSkillReader::class)->requiredSkillIdsOf($agentId),
        );
    }

    public function test_an_agent_reads_the_new_text_also_when_its_files_still_hold_the_old_one(): void
    {
        $this->owner();
        $this->ship('First.');

        $agentId = $this->agentActor()->actorId();
        $skill = Skill::query()->sole()->asResource();

        $this->dispatch(new CreatePublicationVersionCommand($agentId, 0, CreatePublicationVersionData::new([])));
        $this->dispatch(new PublishAgentFilesCommand([$agentId]));

        $published = $this->app->make(PublishedFileReader::class)
            ->read($agentId, SkillFileSource::pathForFolder($skill->folderName))
            ->get();

        $this->assertStringContainsString('First.', $published);

        $this->ship('Second.');

        $reading = $this->app->make(PinnedSkillReader::class)
            ->readingOf($agentId, Skill::query()->sole()->asResource());

        $this->assertSame('Second.', $reading->body);
    }

    public function test_the_end_of_an_update_writes_the_text_of_the_version_that_runs_now(): void
    {
        $this->owner();
        $this->ship('An older text.');

        $this->app->make(Dispatcher::class)->dispatch(new UpdateChanged());

        $body = Skill::query()->shippedAs('memory')->sole()->body;

        $this->assertStringContainsString('memories_create', $body);
    }

    public function test_nothing_is_written_before_the_journal_has_an_owner(): void
    {
        $this->write();

        $this->assertDatabaseCount('skills', 0);
    }

    public function test_a_new_text_replaces_the_old_one(): void
    {
        $this->owner();
        $this->ship('First.');
        $this->ship('Second.');

        $this->assertSame('Second.', Skill::query()->sole()->body);
    }

    public function test_a_skill_the_journal_ships_cannot_be_changed_or_made_optional(): void
    {
        $this->owner();
        $this->ship('First.');

        $skillId = Skill::query()->sole()->id;

        foreach ([UpdateSkillData::new(body: 'Mine.'), UpdateSkillData::new(isRequired: false)] as $data) {
            $this->assertThrows(fn () => $this->dispatch(new UpdateSkillCommand($skillId, $data)), SkillRefused::class);
        }

        $this->assertSame(['First.', true], [Skill::query()->sole()->body, Skill::query()->sole()->is_required]);
    }

    public function test_a_shipped_skill_lies_in_a_folder_named_with_the_journal_prefix(): void
    {
        $this->owner();
        $this->ship('First.');

        $this->assertSame('journal-trial', Skill::query()->sole()->folder_name);
    }

    public function test_a_skill_the_journal_no_longer_ships_is_taken_away(): void
    {
        $this->owner();

        $old = CreateSkillData::new(name: 'Old', description: 'Gone now.', body: 'Old.');
        $this->dispatch(new WriteShippedSkillCommand(ShippedSkillData::new('old-skill', $old)));

        $this->write();

        $this->assertSame([], Skill::query()->where('shipped_key', 'old-skill')->pluck('id')->all());
    }

    public function test_a_skill_the_journal_ships_cannot_be_deleted(): void
    {
        $this->owner();
        $this->ship('First.');

        $delete = new DeleteSkillCommand(Skill::query()->sole()->id);

        $this->assertThrows(fn () => $this->dispatch($delete), SkillRefused::class);
    }

    /**
     * Where the skill files of the actor lie.
     *
     * @return list<string>
     */
    private function skillPathsOf(Actor $actor): array
    {
        $files = $this->app->make(SkillFileSource::class)->filesFor(PublicationRequest::of($actor));

        return array_map(
            static fn (AgentFile $file): string => $file->destination()->relative,
            iterator_to_array($files, preserve_keys: false),
        );
    }

    /**
     * Signs in an owner of the journal.
     */
    private function owner(): void
    {
        User::query()->whereKey($this->actor()->actorId())->update(['is_owner' => true]);
    }

    /**
     * Writes a shipped skill with the body.
     */
    private function ship(string $body): void
    {
        $skill = CreateSkillData::new(name: 'Trial', description: 'Read first.', body: $body, isRequired: true);

        $this->dispatch(new WriteShippedSkillCommand(ShippedSkillData::new('trial', $skill)));
    }

    /**
     * Runs the job.
     */
    private function write(): void
    {
        new WriteShippedSkills()->handle($this->app->make(ShippedSkillWriter::class));
    }
}
