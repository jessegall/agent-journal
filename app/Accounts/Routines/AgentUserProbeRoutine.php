<?php

declare(strict_types=1);

namespace App\Accounts\Routines;

use App\Accounts\Routines\Data\ProbeInput;
use App\Accounts\Routines\Data\ProbeNotice;
use App\Accounts\Routines\Data\RunningProbe;
use App\Accounts\Routines\Pipes\FinishProbe;
use App\Accounts\Routines\Pipes\PrepareProbe;
use App\Accounts\Routines\Pipes\StartProbe;
use App\Accounts\Routines\Pipes\WaitForProbe;
use App\Bus\Routines\Contracts\PipelineRoutine;
use App\Bus\Routines\PipeSequence;
use App\Bus\Routines\Routine;
use App\Bus\Routines\RoutineType;
use App\Bus\Routines\Update;
use Generator;

final class AgentUserProbeRoutine extends Routine implements PipelineRoutine
{
    public const int VERSION = 1;

    private ProbeNotice|null $notice = null;

    public static function type(): RoutineType
    {
        return new RoutineType('agent-user-probe', self::VERSION);
    }

    public static function noticeType(): RoutineType
    {
        return new RoutineType('probeExited', self::VERSION);
    }

    public static function pipes(): array
    {
        return [
            PrepareProbe::class,
            StartProbe::class,
            WaitForProbe::class,
            FinishProbe::class,
        ];
    }

    /**
     * @return Generator<int, mixed, mixed, int>
     */
    public function run(ProbeInput $input): Generator
    {
        return yield from PipeSequence::for($this)->run($input);
    }

    /**
     * @return Generator<int, mixed, mixed, void>
     */
    #[Update]
    public function probeExited(ProbeNotice $notice): Generator
    {
        $this->notice = $notice;

        yield from [];
    }

    public function hasExited(RunningProbe $running): bool
    {
        return $this->notice?->containerId === $running->container->id;
    }
}
