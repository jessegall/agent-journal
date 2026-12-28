<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Publishing\AgentFileInstaller;
use App\Engine\Publishing\AutomaticPublishing;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Events\AgentPublicationVersionSelected;
use App\Engine\Publishing\Jobs\UpdateStartedAgent;
use App\Engine\Publishing\Models\AgentPublication;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

/**
 * An agent that stopped, whose files changed before it starts again.
 */
#[TestSubject(AgentFileInstaller::class)]
final class AgentFileInstallerTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;

    private string $root;

    private string $skillId;

    private Actor $agent;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/publishing-'.Str::random(8);

        config(['journal.publishing.root' => $this->root]);

        $this->actor();

        $skill = CreateSkillData::new(name: 'Deploy', description: 'Read before deploying.', body: 'Tag');

        $this->skillId = $this->dispatch(new CreateSkillCommand($skill))->id;
        $this->agent = $this->agentActor();

        $this->start();
    }

    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_a_stopped_agent_gets_the_changes_that_published_by_themselves_at_its_next_start(): void
    {
        $this->publishByItself();

        $before = $this->digestInUse();

        $this->dispatch(new UpdateSkillCommand($this->skillId, UpdateSkillData::new(name: 'Release')));

        $whileStopped = $this->digestInUse();

        $this->start();

        $this->assertSame($before, $whileStopped);
        $this->assertNotSame($before, $this->digestInUse());
    }

    public function test_an_agent_that_started_in_a_terminal_is_brought_up_to_date(): void
    {
        $this->publishByItself();

        $before = $this->digestInUse();

        $this->dispatch(new UpdateSkillCommand($this->skillId, UpdateSkillData::new(name: 'Release')));

        $this->app->call([new UpdateStartedAgent($this->agent->actorId()), 'handle']);

        $this->assertNotSame($before, $this->digestInUse());
    }

    public function test_a_start_without_changes_makes_no_version(): void
    {
        $this->publishByItself();
        $this->start();

        Event::fake([AgentPublicationVersionSelected::class]);

        $this->start();

        Event::assertNotDispatched(AgentPublicationVersionSelected::class);
    }

    public function test_one_delivery_reads_its_chosen_digest_before_and_after_selection(): void
    {
        Event::fake([AgentPublicationVersionSelected::class]);
        $publisher = $this->mock(FilePublisher::class)->shouldIgnoreMissing();
        $publisher->shouldReceive('folderOf')->andReturn($this->root);
        $publisher->shouldReceive('select')->once();

        $this->assertSame(3, $this->readsDuringDelivery());
    }

    public function test_a_concurrent_delivery_reuses_the_digest_it_just_read_and_selects_that_version(): void
    {
        Event::fake([AgentPublicationVersionSelected::class]);
        $publisher = $this->mock(FilePublisher::class)->shouldIgnoreMissing();
        $publisher->shouldReceive('folderOf')->andReturn($this->root);
        $newest = CreatePublicationVersionData::new([]);
        $selected = [];

        $publisher->shouldReceive('select')->twice()
            ->andReturnUsing(function (string $actorId, string $digest) use ($newest, &$selected): void {
                $selected[] = $digest;

                if (count($selected) === 1) {
                    $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, $newest));
                }
            });

        $this->assertSame(5, $this->readsDuringDelivery());
        $this->assertNotSame($selected[0], $selected[1]);
        $this->assertSame($newest->digest(), $selected[1]);
        $this->assertSame($newest->digest(), $this->digestInUse());
    }

    public function test_an_agent_that_starts_keeps_its_files_while_a_user_publishes_by_hand(): void
    {
        $before = $this->digestInUse();

        $this->dispatch(new UpdateSkillCommand($this->skillId, UpdateSkillData::new(name: 'Release')));

        $this->start();

        $this->assertSame($before, $this->digestInUse());
    }

    public function test_an_agent_that_starts_gets_no_half_sentence_of_a_text_somebody_writes_in(): void
    {
        $this->publishByItself();

        $before = $this->digestInUse();

        $written = UpdateSkillData::new(body: 'Tag the', textVersion: 1);

        $this->dispatch(new UpdateSkillCommand($this->skillId, $written));

        $this->start();

        $whileWriting = $this->digestInUse();

        $this->travel(AutomaticPublishing::WRITING_SECONDS + 1)->seconds();

        $this->start();

        $this->assertSame($before, $whileWriting);
        $this->assertNotSame($before, $this->digestInUse());
    }

    /**
     * Changes publish by themselves from now on.
     */
    private function publishByItself(): void
    {
        $this->dispatch(new UpdateSettingCommand(AutomaticPublishing::SETTING, true));
    }

    /**
     * Asks for the files the agent starts with.
     */
    private function start(): void
    {
        $this->app->make(AgentFileInstaller::class)->folderInUseOf($this->agent);
    }

    /**
     * The reads of the publication, including the command that stores the delivery.
     */
    private function readsDuringDelivery(): int
    {
        $installer = $this->app->make(AgentFileInstaller::class);
        $deliver = fn (): string => $installer->install($this->agent, 0);
        $queries = $this->queriesOn('agent_publications', $deliver);

        return count(array_filter($queries, static fn (string $sql): bool => str_starts_with($sql, 'select ')));
    }

    /**
     * The digest of the agent's version in use.
     */
    private function digestInUse(): string
    {
        return AgentPublication::query()->forActor($this->agent->actorId())->firstOrFail()->selectedDigest()->get();
    }
}
