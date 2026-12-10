<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Results;

use App\Deprecated\Bus\Contracts\Events\FactStaging;
use App\Deprecated\Bus\Contracts\ResultOrigin;
use App\Deprecated\Bus\EventUnit;
use App\Deprecated\Bus\Exceptions\EventUnitRefused;
use App\Deprecated\Bus\OutsideCommandAllowance;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\Support\ActiveEventUnitRegistry;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Generator;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use App\Deprecated\Bus\Results\ChildCommandDeclaration;
use App\Deprecated\Bus\Results\ResultFrame;
use App\Deprecated\Bus\Results\HandlerResultOrigin;
use App\Deprecated\Bus\Results\ResultWork;
use App\Deprecated\Bus\Results\HandlerResult;
use App\Deprecated\Bus\Results\AfterCommit;

/**
 * Makes the answer frames of producers: a resolved command handler named by the method that declares handle, a
 * required transaction listener, and a held callback driven inside its scope, each with the answer work of the
 * transaction attempt it runs in.
 *
 * @deprecated
 */
final readonly class ResultFrameFactory
{
    public function __construct(
        private ActiveEventUnitRegistry $units,
        private ConnectionInterface $database,
        private ChildCommandDeclaration $children,
        private OutsideCommandAllowance $outsideCommands,
        private Dispatcher $events,
        private ReflectorFactory $reflectors,
        private FactStaging $staging,
    ) {}

    public function forHandler(object $handler): ResultFrame
    {
        $declaring = $this->reflectors->make($handler)->declaringClassOf('handle');

        return $this->forOrigin(HandlerResultOrigin::forHandler("{$declaring}::handle", $this->children));
    }

    /**
     * The frame of any producer's origin, with the answer work of the attempt open now.
     */
    public function forOrigin(ResultOrigin $origin): ResultFrame
    {
        $work = $this->units->workFor($this->database)->getOrCall(fn () => ResultWork::outsideUnit($this->staging));

        return new ResultFrame($origin, $work);
    }

    /**
     * The frame of a required transaction listener inside the unit taking its fact; a listener outside an open unit
     * is refused.
     *
     * @throws EventUnitRefused
     */
    public function forRequiredListener(object $listener, string $method, EventUnit $unit): ResultFrame
    {
        $declaring = $this->reflectors->make($listener)->declaringClassOf($method);
        $origin = HandlerResultOrigin::forListener("{$declaring}::{$method}", $this->children);

        $work = $this->units->workOf($unit)->getOrThrow(EventUnitRefused::resultOutsideUnit($origin->method()));

        return new ResultFrame($origin, $work);
    }

    /**
     * Runs the callable once, inside the scope its caller holds: a generator it returns is driven at once, before the
     * scope ends, and answers its terminal; any other return stays as it is.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $work
     * @return TResult|mixed
     */
    public function driveScoped(callable $work): mixed
    {
        $returned = $work();

        if (! $this->isGenerator($returned)) {
            return $returned;
        }

        $frame = $this->forOrigin(HandlerResultOrigin::forListener('held work', $this->children));

        return HandlerResult::drive(
            $frame,
            $returned,
        );
    }

    /**
     * Gives the open attempt one fact for after its commit, for a method that produces no result itself: it takes its
     * place in the unit's ordered stream at once, as a yielded fact or an AfterCommit part does.
     */
    public function afterCommit(Event $fact): void
    {
        // Seeding that writes outside a command, as the database seeder and a test's own seeding may, has no attempt
        // to hold the fact, so it goes out at once, as its rows are kept at once.
        if ($this->canRunOutsideUnit()) {
            $this->events->dispatch($fact);

            return;
        }

        $this->driveScoped(static fn (): Generator => yield new AfterCommit($fact));
    }

    /**
     * @phpstan-assert-if-true Generator $returned
     *
     * @phpstan-assert-if-false !\Generator $returned
     */
    private function isGenerator(mixed $returned): bool
    {
        return $returned instanceof Generator;
    }

    private function canRunOutsideUnit(): bool
    {
        return $this->units->activeFor($this->database)->isEmpty() && $this->outsideCommands->isAllowed();
    }
}
