<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Options\Option;
use App\Engine\Publishing\AgentFileInstaller;
use App\Engine\Publishing\Models\AgentPublication;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Data\DialogReferenceData;
use App\Http\Publishing\PublicationReviewDialog;
use App\Http\Publishing\PublicationReviewReader;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(PublicationReviewReader::class)]
final class PublicationReviewReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;

    private const int AGENTS = 10;

    private string $root;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/publishing-'.Str::random(8);

        config(['journal.publishing.root' => $this->root]);

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->root));
    }

    #[TimeLimit(seconds: 10, reason: 'It makes ten agents and publishes the files of each.')]
    public function test_the_work_of_reviewing_ten_agents_behind_on_the_same_skill(): void
    {
        $this->tenAgentsBehindOnOneSkill();

        $counting = $this->countingPublisher();
        $reader = $this->app->make(PublicationReviewReader::class);
        $queries = $this->questionsOf(static function () use ($reader, &$review): void {
            $review = $reader->review();
        });

        $this->assertSame([10, 0], [count($review->agents), $counting->reads]);
        $asked = array_count_values($this->tablesAskedBy(static fn () => $reader->review()));

        $this->assertSame([1, 1], [$asked['skills'], $asked['shipped_instructions']]);
    }

    #[TimeLimit(seconds: 10, reason: 'It makes ten agents and publishes the files of each.')]
    public function test_the_lines_of_a_file_are_read_only_when_it_is_opened(): void
    {
        $this->tenAgentsBehindOnOneSkill();

        $agent = AgentPublication::query()->behind()->firstOrFail();
        $dialog = DialogReferenceData::to(PublicationReviewDialog::class);
        $counting = $this->countingPublisher();

        $this->assertDialog(
            '/skills',
            $dialog,
            static fn (AssertableInertia $opened) => $opened->where(
                'dialog.openedFile.lines',
                "+ Slowly.",
            ),
            values: [
                'reviewedActorId' => $agent->actor_id,
                'reviewedFile' => 'driver_home/skills/deploy/SKILL.md',
            ],
            only: 'openedFile',
        );

        $this->assertSame(1, $counting->reads);
    }

    /**
     * Ten agents that have the first text of one skill, which changed since.
     */
    private function tenAgentsBehindOnOneSkill(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Agents');
        $skill = $this->dispatch(new CreateSkillCommand(CreateSkillData::new('Deploy', 'Read before a release.', '# Deploy')));
        $installer = $this->app->make(AgentFileInstaller::class);

        foreach (range(1, self::AGENTS) as $at) {
            $agent = $this->agentOn($accountId);

            $installer->install($agent, 0);

            $tokenHash = DriverRun::hashOf($agent->id);

            $this->dispatch(new CreateDriverRunCommand($agent->actorId, 'chat', $tokenHash, AppServerDriver::class));
        }

        $this->dispatch(new UpdateSkillCommand($skill->id, new UpdateSkillData(body: "# Deploy\n\nSlowly.")));
    }

    /**
     * The publisher of now, counting the files that are read from it.
     */
    private function countingPublisher(): FilePublisher
    {
        $counting = new class($this->app->make(FilePublisher::class)) implements FilePublisher
        {
            public int $reads = 0;

            public function __construct(private readonly FilePublisher $publisher) {}

            public function write(string $actorId, string $digest, array $files): void
            {
                $this->publisher->write($actorId, $digest, $files);
            }

            public function select(string $actorId, string $digest): void
            {
                $this->publisher->select($actorId, $digest);
            }

            public function delete(string $actorId): void
            {
                $this->publisher->delete($actorId);
            }

            public function folderOf(string $actorId): string
            {
                return $this->publisher->folderOf($actorId);
            }

            public function read(string $actorId, string $digest, string $relative): Option
            {
                $this->reads++;

                return $this->publisher->read($actorId, $digest, $relative);
            }
        };

        $this->app->instance(FilePublisher::class, $counting);
        $this->app->forgetScopedInstances();

        return $counting;
    }
}
