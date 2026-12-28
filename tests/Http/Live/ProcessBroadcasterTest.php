<?php

declare(strict_types=1);

namespace Tests\Http\Live;

use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\UsedMemoryData;
use App\Http\Data\ProcessAdditionData;
use App\Http\Live\ProcessBroadcaster;
use App\Http\Live\ProcessFollowers;
use App\Http\Live\ProcessShown;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProcessBroadcaster::class)]
final class ProcessBroadcasterTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsBackgroundProcesses;

    private string $printed = "[ 12%] first\n[ 45%] second\n";

    private int $readings = 0;

    public function test_what_a_process_prints_reaches_two_users_with_one_reading_and_only_as_an_addition(): void
    {
        $processId = $this->printingProcess();
        $followers = $this->app->make(ProcessFollowers::class);

        $followers->follow('ada', [$processId], [$processId]);
        $followers->follow('ben', [$processId], []);
        $this->round();

        $this->assertSame(1, $this->readings);
        $this->assertSame(['ada' => rtrim($this->printed), 'ben' => 'nothing'], $this->sentTexts());

        $this->round();

        $this->assertSame([], $this->sentTexts(), 'Nothing is sent of a process that did nothing.');

        $this->printed .= "linking\n";
        $this->round();

        $this->assertSame(['ada' => "\nlinking"], $this->sentTexts());

        $this->printed .= "[ 80%] third\n";
        $this->round();

        $this->assertSame(['ada' => "\n[ 80%] third", 'ben' => 'nothing'], $this->sentTexts());
    }

    public function test_a_process_nobody_has_open_is_not_read(): void
    {
        $processId = $this->printingProcess();

        $this->round();
        $this->app->make(ProcessFollowers::class)->follow('ada', [$processId], []);
        $this->travel(ProcessFollowers::SECONDS + 1)->seconds();
        $this->round();

        $this->assertSame(0, $this->readings);
        Event::assertNotDispatched(ProcessShown::class);
    }

    /**
     * Starts a process that prints what the test says, and gives its id.
     */
    private function printingProcess(): string
    {
        $processId = $this->backgroundProcessOf($this->agentActor(), 'chat', 'judge', 'make');
        $memory = UsedMemoryData::from(['bytes' => 1200 * 1024 ** 2, 'isIncomplete' => false]);
        $launcher = $this->mock(ProcessLauncher::class)->shouldIgnoreMissing();

        $launcher->shouldReceive('usedMemoryOf')->andReturn(new Some($memory));

        $launcher->shouldReceive('outputOf')->andReturnUsing(function (): Some {
            $this->readings++;

            return new Some($this->printed);
        });

        return $processId;
    }

    private function round(): void
    {
        Event::fake([ProcessShown::class]);

        $this->app->make(ProcessBroadcaster::class)();
    }

    /**
     * What the last round sent of the output, by the user who got it.
     *
     * @return array<string, string>
     */
    private function sentTexts(): array
    {
        return Event::dispatched(ProcessShown::class)
            ->mapWithKeys(static fn (array $sent): array => [
                $sent[0]->userId => $sent[0]->process->addition
                    ->map(static fn (ProcessAdditionData $addition): string => $addition->text)
                    ->getOrElse('nothing'),
            ])
            ->all();
    }
}
