<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions;

use App\Accounts\Routines\Actions\Data\StartSignInContainer;
use App\Accounts\Routines\SignInContainerPreparation;
use App\Accounts\SignInAttemptLock;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\Contracts\DockerApi;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

final readonly class HandleStartSignInContainer
{
    public function __construct(
        private DockerApi $docker,
        private SignInAttemptLock $lock,
        private SignInContainerPreparation $preparation,
        private HandleFindSignInContainer $finder,
    ) {}

    public function run(StartSignInContainer $action): ActionResult
    {
        $this->lock->within($action->attempt->attemptId, fn () => $this->start($action));

        return ActionResult::returned(null);
    }

    private function start(StartSignInContainer $action): void
    {
        $attempt = $this->preparation->live($action->attempt);
        $found = $this->finder->inspect($action->container->id, $action->attempt);
        $current = $this->preparation->describe($attempt);

        if ($found === null || ! $found->matchesStart($current->digest())) {
            throw RoutineActionFailed::withCode('sign_in_container_changed');
        }

        if (! $found->state->isCreatedOnly()) {
            return;
        }

        try {
            $this->docker->startContainer($found->id);
        } catch (RequestException|ConnectionException $failure) {
            $after = $this->finder->inspect($found->id, $action->attempt);

            if ($after === null || $after->state->isCreatedOnly()) {
                throw RoutineActionFailed::withCode('sign_in_start_unavailable', $failure);
            }
        }
    }
}
