<?php

declare(strict_types=1);

namespace App\Accounts\Routines;

use App\Accounts\Routines\Actions\Data\AdoptSignInContainer;
use App\Accounts\Routines\Actions\Data\BindSignInContainer;
use App\Accounts\Routines\Actions\Data\BuildSignInImage;
use App\Accounts\Routines\Actions\Data\CleanSignInAttempt;
use App\Accounts\Routines\Actions\Data\FindSignInContainer;
use App\Accounts\Routines\Actions\Data\PrepareSignInAttempt;
use App\Accounts\Routines\Actions\Data\RecordSignInObservation;
use App\Accounts\Routines\Actions\Data\StartSignInContainer;
use App\Accounts\Routines\Data\SignInHost;
use App\Accounts\Routines\Data\SignInInput;
use App\Accounts\Routines\Data\SignInNotice;
use App\Accounts\Routines\Data\SignInPlan;
use App\Accounts\Routines\Data\SignInProgress;
use App\Bus\Routines\Routine;
use App\Bus\Routines\RoutineType;
use App\Bus\Routines\Update;
use App\Drivers\Routines\Actions\Data\CheckMount;
use App\Drivers\Routines\Actions\Data\CreateContainer;
use App\Drivers\Routines\Data\ContainerReference;
use Generator;

final class SignInContainerRoutine extends Routine
{
    public const int VERSION = 1;

    private SignInNotice|null $notice = null;

    public static function type(): RoutineType
    {
        return new RoutineType('sign-in-container', self::VERSION);
    }

    public static function noticeType(): RoutineType
    {
        return new RoutineType('signInChanged', self::VERSION);
    }

    /**
     * @return Generator<int, mixed, mixed, SignInProgress>
     */
    public function run(SignInInput $input): Generator
    {
        $plan = yield new PrepareSignInAttempt($input);
        $container = yield from $this->prepare($plan);
        $progress = yield from $this->observe($input, $container);

        $cleanup = CleanSignInAttempt::prepared($plan, $container);

        yield $cleanup;

        return $progress;
    }

    /**
     * @return Generator<int, mixed, mixed, void>
     */
    #[Update]
    public function signInChanged(SignInNotice $notice): Generator
    {
        $this->notice = $notice;

        yield from [];
    }

    /**
     * @return Generator<int, mixed, mixed, ContainerReference>
     */
    private function prepare(SignInPlan $plan): Generator
    {
        $found = yield new FindSignInContainer($plan);

        if ($found->container !== null) {
            $container = yield new AdoptSignInContainer($plan, $found);
        } else {
            yield new BuildSignInImage($plan);
            $container = yield new CreateContainer($plan->start);
        }

        $bind = [
            'attempt' => $plan->attempt,
            'container' => $container,
        ];

        if ($this->needsContainerStart($found)) {
            yield new CheckMount($container);
            yield StartSignInContainer::from($bind);
        }

        yield BindSignInContainer::from($bind);

        return $container;
    }

    private function needsContainerStart(SignInHost $found): bool
    {
        return $found->container === null || $found->isCreated;
    }

    /**
     * @return Generator<int, mixed, mixed, SignInProgress>
     */
    private function observe(SignInInput $input, ContainerReference $container): Generator
    {
        $observe = new RecordSignInObservation($input, $container);

        do {
            $progress = yield $observe;

            if (! $progress->status->isLive()) {
                return $progress;
            }

            yield self::await(fn (): bool => $this->changed($input, $progress), 'subject-changed', $input);

            $this->notice = null;
        } while (true);
    }

    private function changed(SignInInput $input, SignInProgress $progress): bool
    {
        return $this->notice !== null && $this->notice->attemptId === $input->attemptId
            && $this->notice->digest !== $progress->digest;
    }
}
