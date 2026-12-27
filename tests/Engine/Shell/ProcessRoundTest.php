<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessRound;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\MovesCommandsToBackground;

#[TestSubject(ProcessRound::class)]
final class ProcessRoundTest extends EngineTestCase
{
    use MovesCommandsToBackground;

    #[WritesRecords('more processes than one round looks at, which would take minutes to start')]
    public function test_every_process_is_seen_within_two_rounds_and_then_it_starts_over(): void
    {
        $first = $this->moveCommandToBackground($this->terminalRun());

        $row = [...(array) DB::table('processes')->where('id', $first->id)->first(), 'number' => null];

        $copies = array_map(static fn (int $number): array => [
            ...$row,
            'id' => Str::lower((string) Str::ulid()),
            'tool_call_id' => "call-{$number}",
        ], range(1, 200));

        DB::table('processes')->insert($copies);

        $round = $this->app->make(ProcessRound::class);
        $seen = array_map(static fn (): array => $round->next('trial', Process::query())->modelKeys(), range(1, 3));

        $this->assertCount(200, $seen[0]);
        $this->assertCount(201, array_unique([...$seen[0], ...$seen[1]]));
        $this->assertSame($seen[0], $seen[2]);
    }

    /**
     * Starts the run of a terminal chat, and gives its id.
     */
    private function terminalRun(): string
    {
        return $this->dispatch(new CreateDriverRunCommand(
            $this->actor()->actorId(),
            'chat',
            DriverRun::hashOf('terminal-token'),
            TerminalDriver::class,
            DriverRunType::Terminal,
            workingFolder: None::create(),
        ))->id;
    }
}
