<?php

declare(strict_types=1);

namespace Tests\Skills;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Publishing\Dto\AgentFile;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Updates\Events\UpdateChanged;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Skills\Commands\WriteShippedSkill\WriteShippedSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Jobs\WriteShippedSkills;
use Domain\Skills\Models\Skill;
use Domain\Skills\Publishing\SkillFileSource;
use Illuminate\Contracts\Events\Dispatcher;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WriteShippedSkills::class)]
final class ShippedSkillsOfDomainsTest extends EngineTestCase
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
            ->where('text.authorLine', __('core.editor.built_in'))
            ->where('text.authorTime', null));

        $this->get(route('skills.history', $skill->id))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('versions.0.name', $journal));
    }

    public function test_the_large_parts_an_agent_does_not_always_use_are_skills_it_reads_when_it_does(): void
    {
        $this->owner();

        $this->write();

        $names = Skill::query()->where('is_required', false)->orderBy('name')->pluck('name')->all();

        $this->assertSame(
            [
                'Artifacts',
                'Automations',
                'Books',
                'Browser',
                'Connected machines',
                'Documents',
                'Functional design',
                'Integrations',
                'Metrics',
                'Other journals',
                'Pins',
                'Plans',
                'Profiles',
                'Reading transcripts',
                'Subagents',
                'Toolkits',
            ],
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

    public function test_the_end_of_an_update_writes_the_text_of_the_version_that_runs_now(): void
    {
        $this->owner();

        $this->ship('An older text.');

        $this->app->make(Dispatcher::class)->dispatch(new UpdateChanged());

        $body = Skill::query()->shippedAs('memory')->sole()->body;

        $this->assertStringContainsString('memories_create', $body);
    }

    /**
     * Where the skill files of the actor lie.
     *
     * @param  Actor  $actor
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
        $this->actingOwner();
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
        $this->app->call([new WriteShippedSkills(), 'handle']);
    }
}
