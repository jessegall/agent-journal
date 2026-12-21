<?php

declare(strict_types=1);

namespace Domain\Delegation\Tests\Commands;

use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Projects\Enums\DispatchMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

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

        $child = $this->newestSubagentIn('7');

        $this->assertSame([$child->id, $host->id], [$receipt->agentId, $receipt->parentId]);

        $this->assertSame([DispatchMode::Direct, true, ProjectCheckoutStatus::Ready], [
            $receipt->workspaceMode,
            $receipt->isReadOnly,
            $receipt->checkout->get()->status,
        ]);

        $this->assertSame([$checkout->project_id, $checkout->branch->getOrElse(null)], [
            $receipt->checkout->get()->projectId,
            $receipt->checkout->get()->branch->getOrElse(null),
        ]);
    }
}
