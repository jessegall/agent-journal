<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessRound;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\MovesCommandsToBackground;

#[EngineTest(ProcessRound::class)]
final class ProcessRoundTest extends AgentContainerTestCase
{
    use MovesCommandsToBackground;

    #[WritesRecords('more processes than one round looks at, which would take minutes to start')]
    public function test_every_process_is_seen_within_two_rounds_and_then_it_starts_over(): void
    {
        $first = $this->moveCommandToBackground($this->containerRun());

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
     * Signs in an agent that works in its container, and gives the id of its run.
     */
    private function containerRun(): string
    {
        $this->workingAgent();

        return DriverRun::query()->issuedToken('run-token')->firstOrFail()->id;
    }
}
