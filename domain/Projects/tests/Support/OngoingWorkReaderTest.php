<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Shell\Enums\ProcessType;
use Domain\Projects\Support\OngoingWorkReader;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OngoingWorkReader::class)]
final class OngoingWorkReaderTest extends EngineTestCase
{
    use StartsProcesses;

    #[TestWith([ProcessType::Server, false])]
    #[TestWith([ProcessType::Monitor, false])]
    #[TestWith([ProcessType::Command, true])]
    public function test_a_process_after_the_turn_is_work_and_only_some_types_may_write(
        ProcessType $type,
        bool $isWriting,
    ): void {
        $actor = $this->actor();
        $run = $this->workInRun($actor, 'x');

        $this->startProcess($type);
        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertSame([$actor->actorId()], $this->reader()->workingAmong([$actor->actorId()]));
        $this->assertSame($isWriting, $this->reader()->isWriting($actor->actorId()));
    }

    public function test_an_actor_writes_while_its_turn_is_open_and_no_longer_after_it(): void
    {
        $actor = $this->actor();
        $run = $this->workInRun($actor, 'x');

        $this->assertTrue($this->reader()->isWriting($actor->actorId()));

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertFalse($this->reader()->isWriting($actor->actorId()));
        $this->assertSame([], $this->reader()->workingAmong([$actor->actorId()]));
    }

    /**
     * The reader the domain uses.
     */
    private function reader(): OngoingWorkReader
    {
        return $this->app->make(OngoingWorkReader::class);
    }
}
