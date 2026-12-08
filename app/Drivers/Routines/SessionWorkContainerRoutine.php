<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Bus\Routines\Routine;
use App\Bus\Routines\RoutineType;
use App\Bus\Routines\Update;
use App\Drivers\Routines\Actions\Data\AdoptWorkContainer;
use App\Drivers\Routines\Actions\Data\BuildAgentImage;
use App\Drivers\Routines\Actions\Data\CheckMount;
use App\Drivers\Routines\Actions\Data\CreateContainer;
use App\Drivers\Routines\Actions\Data\FindWorkContainer;
use App\Drivers\Routines\Actions\Data\PlanWorkContainer;
use App\Drivers\Routines\Actions\Data\PublishWorkContainer;
use App\Drivers\Routines\Actions\Data\RemoveStoppedWorkContainer;
use App\Drivers\Routines\Actions\Data\RemoveWorkContainer;
use App\Drivers\Routines\Actions\Data\SessionEndCheck;
use App\Drivers\Routines\Actions\Data\StartContainer;
use App\Drivers\Routines\Data\SessionInput;
use App\Drivers\Routines\Data\WorkHost;
use App\Drivers\Routines\Data\WorkHostNotice;
use Generator;

final class SessionWorkContainerRoutine extends Routine
{
    public const string NAME = 'session-work-container';

    public const int VERSION = 1;

    private WorkHostNotice|null $notice = null;

    public static function type(): RoutineType
    {
        return new RoutineType(self::NAME, self::VERSION);
    }

    public static function noticeType(): RoutineType
    {
        return new RoutineType('hostChanged', self::VERSION);
    }

    /**
     * @return Generator<int, mixed, mixed, WorkHost>
     */
    public function run(SessionInput $session): Generator
    {
        $host = yield from $this->watch($session);
        yield new RemoveWorkContainer($session, $host);

        return $host;
    }

    /**
     * @return Generator<int, mixed, mixed, void>
     */
    #[Update]
    public function hostChanged(WorkHostNotice $notice): Generator
    {
        $this->notice = $notice;

        yield from [];
    }

    /**
     * @return Generator<int, mixed, mixed, WorkHost>
     */
    private function watch(SessionInput $session): Generator
    {
        do {
            $host = yield from $this->publish($session);
            yield self::await(
                fn (): bool => $this->changed($session, $host),
                'host-or-session-changed',
                $session,
            );

            $this->notice = null;

            $ended = yield new SessionEndCheck($session);
        } while (! $ended);

        return $host;
    }

    private function changed(SessionInput $session, WorkHost $host): bool
    {
        return $this->notice !== null && $this->notice->session->sessionId === $session->sessionId
            && $this->notice->generation >= $host->generation;
    }

    /**
     * @return Generator<int, mixed, mixed, WorkHost>
     */
    private function publish(SessionInput $session): Generator
    {
        $found = yield new FindWorkContainer($session);

        $request = [
            'session' => $session,
            'observed' => $found,
        ];

        if ($this->isRunningContainer($found)) {
            $host = yield AdoptWorkContainer::from($request);
        } else {
            yield RemoveStoppedWorkContainer::from($request);
            $host = yield from $this->create($session, $found->generation);
        }

        return yield new PublishWorkContainer($session, $host);
    }

    /**
     * @return Generator<int, mixed, mixed, WorkHost>
     */
    private function create(SessionInput $session, int $generation): Generator
    {
        $start = yield new PlanWorkContainer($session);
        yield new BuildAgentImage($session->sessionId);
        $container = yield new CreateContainer($start);

        $input = ['container' => $container];

        yield CheckMount::from($input);
        yield StartContainer::from($input);

        return new WorkHost($generation, $container->id, $container->createdBy);
    }

    private function isRunningContainer(mixed $found): bool
    {
        return (bool) ($found->isRunning);
    }
}
