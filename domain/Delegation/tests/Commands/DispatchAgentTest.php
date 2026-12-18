<?php

declare(strict_types=1);

namespace Domain\Delegation\Tests\Commands;

use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Projects\Enums\DispatchMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Support\Facades\Queue;
use Override;

#[CommandTest(DispatchAgentCommand::class)]
final class DispatchAgentTest extends EngineTestCase
{
    use SeedsNativeHosts;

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
            'program' => 'codex',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
            'access' => [
                'tools' => [
                    'read',
                ],
            ],
        ]);

        $data = DispatchAgentData::from(['name' => 'Ada', 'work' => 'Review the routes.']);
        $hostActor = $this->domain(ActorsApi::class)->findOrFail($host->actorId);

        $receipt = $this->asActor($hostActor, function () use ($runId, $profile, $data): DispatchedAgentData {
            $this->app->make(CurrentRun::class)->enter(DriverRun::query()->findOrFail($runId));

            return $this->dispatch(new DispatchAgentCommand($profile->id, $data));
        });

        $child = $this->domain(AgentsApi::class)->subagents(InboxSubject::of('7'), 1)->items()[0];

        $this->assertSame([$child->number, $host->number], [$receipt->agent, $receipt->parent]);

        $this->assertSame([
            DispatchMode::Direct,
            true,
            ProjectCheckoutStatus::Ready,
        ], [
            $receipt->workspaceMode,
            $receipt->readOnly,
            $receipt->checkout->status,
        ]);

        $this->assertSame([
            $checkout->project_id,
            $checkout->branch->getOrElse(null),
        ], [
            $receipt->checkout->projectId,
            $receipt->checkout->branch->getOrElse(null),
        ]);
    }
}
