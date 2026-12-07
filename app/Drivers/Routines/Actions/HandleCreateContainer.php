<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Accounts\Routines\Data\SignInInput;
use App\Accounts\Routines\SignInContainerPreparation;
use App\Accounts\SignInAttemptLock;
use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\Exceptions\RoutineReceiptUncertain;
use App\Docker\ContainerOwnership;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerStart;
use App\Drivers\AgentContainerService;
use App\Drivers\Routines\Actions\Data\CreateContainer;
use App\Drivers\Routines\Actions\Data\RemoveOwnedContainer;
use App\Drivers\Routines\Data\ContainerReference;
use App\Drivers\Routines\Data\SessionInput;
use App\Drivers\Routines\Data\StoredContainerStart;
use App\Drivers\Routines\RoutineContainerOwnership;
use App\Drivers\Routines\TurnContainerCredential;
use App\Drivers\Routines\WorkContainerPreparation;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Project\Routines\ProjectContainerEnvironment;
use App\Sessions\SessionDriverLock;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

final readonly class HandleCreateContainer
{
    public function __construct(
        private DockerApi $docker,
        private SessionDriverLock $locks,
        private ContainerOwnership $ownership,
        private RoutineContainerOwnership $routineOwnership,
        private TurnContainerCredential $credentials,
        private WorkContainerPreparation $work,
        private AgentContainerService $exports,
        private SignInAttemptLock $attemptLock,
        private SignInContainerPreparation $signIn,
        private ProjectContainerEnvironment $projectEnvironment,
    ) {}

    public function run(CreateContainer $action, ActionIdentity $identity): ActionResult
    {
        $stored = $action->start;
        $id = $this->createForScope($stored, $identity);
        $container = ContainerReference::from(['id' => $id, 'start' => $stored, 'createdBy' => $identity->entryId]);
        $cleanup = RemoveOwnedContainer::from(['container' => $container]);

        return ActionResult::withUndo($container, $cleanup);
    }

    private function createForScope(StoredContainerStart $stored, ActionIdentity $identity): string
    {
        $signIn = $stored->signIn();

        if ($signIn !== null) {
            return $this->attemptLock->within(
                $signIn->attemptId,
                fn () => $this->createForSignIn($stored, $signIn, $identity),
            );
        }

        if (! $stored->isBoundToSession()) {
            return $this->create($stored, $identity, $stored->transport(...));
        }

        $input = $stored->session();

        return $this->locks->within(
            $input->sessionId,
            fn () => $this->createWithExports($stored, $input, $identity),
        );
    }

    private function createForSignIn(
        StoredContainerStart $stored,
        SignInInput $input,
        ActionIdentity $identity,
    ): string {
        $attempt = $this->signIn->live($input);
        $start = $this->signIn->describe($attempt);

        if ($this->hasChangedStart($start, $stored)) {
            throw RoutineActionFailed::withCode('sign_in_container_changed');
        }

        return $this->create($stored, $identity, static fn (): ContainerStart => $start);
    }

    private function createWithExports(
        StoredContainerStart $stored,
        SessionInput $input,
        ActionIdentity $identity,
    ): string {
        try {
            return $this->exports->withExportLock(fn () => $this->createForSession($stored, $input, $identity));
        } catch (ProjectFolderRefused $refusal) {
            throw RoutineActionFailed::withCode('container_mounts_changed', $refusal);
        }
    }

    private function createForSession(
        StoredContainerStart $stored,
        SessionInput $input,
        ActionIdentity $identity,
    ): string {
        return $this->create($stored, $identity, fn () => $this->authorizedTransport($stored, $input));
    }

    /**
     * @param  Closure(): ContainerStart  $transport
     */
    private function create(StoredContainerStart $stored, ActionIdentity $identity, Closure $transport): string
    {
        $start = $stored->transport();
        $marked = $this->routineOwnership->mark($start, $identity);

        if (! $this->ownership->hasScope($marked->labels)) {
            throw RoutineActionFailed::withCode('docker_daemon_unverified');
        }

        $found = $this->docker->findContainer($stored->name);

        if ($found !== null) {
            return $this->recover($found, $marked);
        }

        $configured = $this->projectEnvironment->forStart($transport());
        $authorized = $configured->withLabels($marked->labels);

        try {
            return $this->docker->createContainer($authorized);
        } catch (ConnectionException|RequestException $failure) {
            $found = $this->docker->findContainer($stored->name);

            if ($found === null) {
                throw RoutineReceiptUncertain::forAction($identity, $failure);
            }

            return $this->recover($found, $marked);
        }
    }

    private function authorizedTransport(StoredContainerStart $stored, SessionInput $input): ContainerStart
    {
        $this->locks->assertHeld($input->sessionId);

        if ($stored->credential !== null) {
            $turn = $this->credentials->turn($stored);

            return $this->credentials->resolve($stored, $turn);
        }

        return $this->work->authorize($stored, $input);
    }

    private function recover(ContainerInspection $found, ContainerStart $marked): string
    {
        if ($this->cannotAdoptContainer($found, $marked)) {
            throw RoutineActionFailed::withCode('container_ownership_changed');
        }

        return $found->id;
    }

    private function hasChangedStart(
        \App\Docker\Dtos\ContainerStart $start,
        \App\Drivers\Routines\Data\StoredContainerStart $stored,
    ): bool
    {
        return $start->digest() !== $stored->digest();
    }

    private function cannotAdoptContainer(
        \App\Docker\Dtos\ContainerInspection $found,
        \App\Docker\Dtos\ContainerStart $marked,
    ): bool
    {
        return ! $this->ownership->wasCreatedBy($found, $marked) || ! $found->isAsStarted();
    }
}
