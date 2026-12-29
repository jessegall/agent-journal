<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\SystemLog\Data\LoggedExceptionData;
use App\Mcp\JournalServer;
use App\Mcp\Tools\ReadSystemLogTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use LogicException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsSystemLog;

#[TestSubject(ReadSystemLogTool::class)]
final class ReadSystemLogToolTest extends EngineTestCase
{
    use SeedsSystemLog;
    use SeedsAccounts;

    public function test_an_agent_of_an_owner_reads_one_entry_with_the_calls_of_its_exception(): void
    {
        $this->actingOwner();

        $id = $this->loggedException(new LogicException('broken-answer'));

        JournalServer::tool(ReadSystemLogTool::class, ['entry' => $id])
            ->assertHasNoErrors()
            ->assertSee('broken-answer')
            ->assertSee('trace');
    }

    public function test_who_is_no_owner_and_an_entry_that_is_gone_get_the_same_refusal(): void
    {
        $this->actingOwner();

        $id = $this->loggedException(new LogicException('broken-answer'));
        $refusal = __('core.mcp.tools.read_system_log.unknown');

        JournalServer::tool(ReadSystemLogTool::class, ['entry' => 'gone'])->assertHasErrors([$refusal]);

        $this->asActor($this->newActor(), static function () use ($id, $refusal): void {
            JournalServer::tool(ReadSystemLogTool::class, ['entry' => $id])->assertHasErrors([$refusal]);
        });
    }

    public function test_only_an_owners_agent_reads_an_entry(): void
    {
        $this->actingOwner();
        $ownerAgent = $this->agentActor();
        $id = $this->loggedException(new LogicException('private-log-entry'));

        $this->asActor($ownerAgent, static function () use ($id): void {
            JournalServer::tool(ReadSystemLogTool::class, ['entry' => $id])
                ->assertHasNoErrors()
                ->assertSee('private-log-entry');
        });

        $this->actor();
        $otherAgent = $this->agentActor();
        $refusal = __('core.mcp.tools.read_system_log.unknown');

        $this->asActor($otherAgent, static function () use ($id, $refusal): void {
            JournalServer::tool(ReadSystemLogTool::class, ['entry' => $id])->assertHasErrors([$refusal]);
            JournalServer::tool(ReadSystemLogTool::class, ['entry' => 'gone'])->assertHasErrors([$refusal]);
        });
    }

    public function test_of_many_calls_those_of_the_journal_come_first_and_the_rest_is_counted(): void
    {
        $library = array_map(static fn (int $line): string => "vendor/laravel/Pipe.php:{$line} handle", range(1, 60));

        $shortened = LoggedExceptionData::from([
            'class' => LogicException::class,
            'file' => 'app/Desk.php',
            'line' => 3,
            'trace' => [...$library, 'app/Desk.php:9 Desk->open'],
        ])->shortened();

        $this->assertCount(40, $shortened->trace);
        $this->assertSame('app/Desk.php:9 Desk->open', $shortened->trace[0]);
        $this->assertSame(trans_choice('core.mcp.tools.read_system_log.more_calls', 22), $shortened->trace[39]);
    }
}
