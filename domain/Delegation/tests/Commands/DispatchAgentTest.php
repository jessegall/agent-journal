<?php

declare(strict_types=1);

namespace Domain\Delegation\Tests\Commands;

use Tests\Support\Attributes\WritesRecords;
use Illuminate\Database\UniqueConstraintViolationException;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Support\ProfileAddressExtension;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(DispatchAgentCommand::class)]
final class DispatchAgentTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsNativeHosts;
    use SeedsProfiles;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class]);
    }

    public function test_the_receipt_names_the_child_its_parent_the_inbox_and_the_shared_checkout(): void
    {
        [$host, $checkout] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');

        $profile = $this->profile([
            'driver' => 'codex',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
            'access' => ['tools' => ['read']],
        ]);

        $data = DispatchAgentData::new('Ada', 'Review the routes.');

        $receipt = $this->asActor($host, function () use ($runId, $profile, $data): DispatchedAgentData {
            $this->app->make(CurrentRun::class)->enter(DriverRun::query()->findOrFail($runId)->asResource());

            return $this->dispatch(new DispatchAgentCommand($profile->id, $data));
        });

        $child = $this->newestChildIn('7');

        $this->assertSame([$child->id, $host->id], [$receipt->agentId, $receipt->parentId]);

        $this->assertSame([WorkspaceMode::Direct, true, ProjectCheckoutStatus::Ready], [
            $receipt->workspaceMode,
            $receipt->isReadOnly,
            $receipt->checkout->get()->status,
        ]);

        $this->assertSame([$checkout->project_id, $checkout->branch->getOrElse(null)], [
            $receipt->checkout->get()->projectId,
            $receipt->checkout->get()->branch->getOrElse(null),
        ]);
    }

    public function test_a_dispatch_looks_up_the_active_run_of_the_parent_once(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');
        $profile = $this->profile(['driver' => 'codex', 'model' => 'gpt-6-luna', 'access' => ['tools' => ['write']]]);
        $command = new DispatchAgentCommand($profile->id, DispatchAgentData::new('Ada', 'Repair the routes.'));

        $queries = $this->asActor($host, function () use ($runId, $command): array {
            $this->app->make(CurrentRun::class)->enter(DriverRun::query()->findOrFail($runId)->asResource());

            return $this->queriesOn('driver_runs', fn (): DispatchedAgentData => $this->dispatch($command));
        });

        $forActiveRun = array_filter(
            $queries,
            static fn (string $sql): bool => str_contains($sql, '"is_stop_requested" = '),
        );

        $this->assertCount(1, $forActiveRun, implode("\n", $queries));
    }

    #[WritesRecords('A request that is stored between the look and the write of the same one.')]
    public function test_the_same_request_sent_twice_at_once_starts_one_agent(): void
    {
        [$host] = $this->hostWithCheckout();
        $run = DriverRun::query()->findOrFail($this->mountedRunOf($host, 'claude'))->asResource();
        $profile = $this->profile(['driver' => 'codex', 'model' => 'gpt-6-luna', 'effort' => 'low']);
        $command = new DispatchAgentCommand($profile->id, DispatchAgentData::new('Ada', 'Review the routes.'));

        $dispatch = fn (): DispatchedAgentData => $this->asActor($host, function () use ($run, $command): DispatchedAgentData {
            $this->app->make(CurrentRun::class)->enter($run);

            return $this->dispatch($command);
        });

        $first = $dispatch();
        $assignments = DB::table('agent_assignments');
        $digest = $assignments->value('request_digest');

        // The second one looks before the first is there, and writes its assignment after it.
        $assignments->update(['request_digest' => 'not there yet']);

        DB::listen(static function (QueryExecuted $query) use ($digest): void {
            if (str_starts_with($query->sql, 'insert into "messages"')) {
                DB::table('agent_assignments')->update(['request_digest' => $digest]);
            }
        });

        // The bus does a command again that the unique index refused.
        $this->assertThrows($dispatch, UniqueConstraintViolationException::class);
        DB::table('agent_assignments')->update(['request_digest' => $digest]);

        $this->assertSame($first->agentId, $dispatch()->agentId);
        $this->assertDatabaseCount('agent_assignments', 1);
        $this->assertDatabaseCount('messages', 1);
    }

    public function test_a_child_reaches_what_its_own_profile_was_given_and_nothing_of_its_parent(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');
        $server = ['address' => '203.0.113.7', 'port' => 22];
        $ssh = ['tools' => ['read'], 'canStartAgents' => true, 'addresses' => [$server]];

        $this->dispatch(new AddProfileAgentCommand($this->profile(['access' => $ssh])->id, $host->actorId()));

        $this->assertSame([], $this->annotationsOfChild($host, $runId, ['tools' => ['read']]));

        $this->assertSame(
            [ContainerStart::OPEN_ADDRESSES_ANNOTATION => '203.0.113.7:22'],
            $this->annotationsOfChild($host, $runId, $ssh),
        );
    }

    /**
     * What the container of a new child agent is allowed, which the host starts on a profile with the access.
     *
     * @param  AgentResource  $host
     * @param  string  $runId
     * @param  array<string, mixed>  $access
     * @return array<string, string>
     */
    private function annotationsOfChild(AgentResource $host, string $runId, array $access): array
    {
        $profile = $this->profile([
            'driver' => 'codex',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
            'access' => $access,
        ]);

        $data = DispatchAgentData::new('Checker', 'Check the server.');

        $this->asActor($host, function () use ($runId, $profile, $data): DispatchedAgentData {
            $this->app->make(CurrentRun::class)->enter(DriverRun::query()->findOrFail($runId)->asResource());

            return $this->dispatch(new DispatchAgentCommand($profile->id, $data));
        });

        $start = new DriverProcessOptions($this->newestChildIn('7')->actorId(), 'codex', [], '/projects/scratch');
        $container = new ContainerStart('agent-image', 'agent', ['sleep']);

        return $this->app->make(ProfileAddressExtension::class)->extend($container, $start)->annotations;
    }
}
