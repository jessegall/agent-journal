<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Integrations\Commands\AllowIntegrationChange\AllowIntegrationChangeCommand;
use Domain\Integrations\Mcp\Tools\ReadIntegrationChangeTool;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadIntegrationChangeTool::class)]
final class ReadIntegrationChangeToolTest extends EngineTestCase
{
    use SeedsChanges;

    public function test_the_agent_reads_the_output_to_its_own_change_and_no_one_elses(): void
    {
        Http::fake(['api.weather.example/*' => Http::response(['made' => 'alert-7'])]);

        $change = $this->preparedChange();

        $this->dispatch(new AllowIntegrationChangeCommand($change->id));

        $this->asActor($this->agent, static fn () => JournalServer::tool(
            ReadIntegrationChangeTool::class,
            ['change' => $change->id],
        )
            ->assertSee('"state":"sent"')
            ->assertSee('alert-7'));

        $this->asActor($this->newActor(), static fn () => JournalServer::tool(
            ReadIntegrationChangeTool::class,
            ['change' => $change->id],
        )
            ->assertHasErrors([__('integrations.change_refused.missing')]));
    }
}
