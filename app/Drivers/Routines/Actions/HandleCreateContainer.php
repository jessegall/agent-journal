<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\Exceptions\RoutineReceiptUncertain;
use App\Docker\ContainerOwnership;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerStart;
use App\Drivers\AgentContainerService;
use App\Drivers\Routines\Data\ContainerReference;
use App\Drivers\Routines\Data\SessionInput;
use App\Drivers\Routines\Data\StoredContainerStart;
use App\Drivers\Routines\RoutineContainerOwnership;
use App\Drivers\Routines\TurnContainerCredential;
use App\Drivers\Routines\WorkContainerPreparation;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Sessions\SessionDriverLock;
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
    ) {}

    public function run(CreateContainer $action, ActionIdentity $identity): ActionResult
    {
        $stored = $action->start;
        $input = $stored->session();
        $id = $this->locks->within(
            $input->sessionId,
            fn () => $this->createWithExports($stored, $input, $identity),
        );
        $container = ContainerReference::from(['id' => $id, 'start' => $stored, 'createdBy' => $identity->entryId]);
        $cleanup = RemoveOwnedContainer::from(['container' => $container]);

        return ActionResult::withUndo($container, $cleanup);
    }

    private function createWithExports(
        StoredContainerStart $stored,
        SessionInput $input,
        ActionIdentity $identity,
    ): string {
        try {
            return $this->exports->withExportLock(fn () => $this->create($stored, $input, $identity));
        } catch (ProjectFolderRefused $refusal) {
            throw RoutineActionFailed::withCode('container_mounts_changed', $refusal);
        }
    }

    private function create(StoredContainerStart $stored, SessionInput $input, ActionIdentity $identity): string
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

        $transport = $this->authorizedTransport($stored, $input);
        $transport = $transport->withLabels($marked->labels);
        $this->locks->assertHeld($input->sessionId);

        try {
            return $this->docker->createContainer($transport);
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
        if ($stored->credential !== null) {
            $turn = $this->credentials->turn($stored);

            return $this->credentials->resolve($stored, $turn);
        }

        return $this->work->authorize($stored, $input);
    }

    private function recover(ContainerInspection $found, ContainerStart $marked): string
    {
        if (! $this->ownership->wasCreatedBy($found, $marked) || ! $found->isAsStarted()) {
            throw RoutineActionFailed::withCode('container_ownership_changed');
        }

        return $found->id;
    }
}
