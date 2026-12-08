<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;
use App\Drivers\Routines\Actions\Data\StartContainer;
use App\Drivers\Routines\Concerns\HoldsExportStartLock;
use App\Drivers\Routines\Data\ContainerReference;
use App\Drivers\Routines\Data\SessionInput;
use App\Drivers\Routines\WorkContainerPreparation;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Sessions\SessionDriverLock;
use App\Support\Files\Contracts\FileService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

final readonly class HandleStartContainer
{
    use HoldsExportStartLock;

    public function __construct(
        private DockerApi $docker,
        private SessionDriverLock $locks,
        private HandleFindWorkContainer $hosts,
        private WorkContainerPreparation $preparation,
        private FileService $files,
    ) {}

    public function run(StartContainer $action): ActionResult
    {
        $container = $action->container;
        $session = $container->start->session();
        $this->locks->within($session->sessionId, fn () => $this->startWithExports($container, $session));

        return ActionResult::returned($container);
    }

    private function startWithExports(ContainerReference $container, SessionInput $input): void
    {
        try {
            $this->withExportLock(fn () => $this->start($container, $input));
        } catch (ProjectFolderRefused $refusal) {
            throw RoutineActionFailed::withCode('work_container_plan_changed', $refusal);
        }
    }

    private function start(ContainerReference $container, SessionInput $input): void
    {
        $start = $this->preparation->authorize($container->start, $input);
        $reported = $this->hosts->inspectOwned($container->id, $input);
        $digest = $start->digest();

        if ($this->hasNoMatchingContainer($reported, $digest)) {
            throw RoutineActionFailed::withCode('work_container_changed');
        }

        if ($reported->isRunning()) {
            return;
        }

        try {
            $this->locks->assertHeld($input->sessionId);
            $this->docker->startContainer($container->id);
        } catch (RequestException|ConnectionException $failure) {
            $after = $this->hosts->inspectOwned($container->id, $input);

            if ($this->hasNoRunningMatch($after, $digest)) {
                throw RoutineActionFailed::withCode('work_container_start_unavailable', $failure);
            }
        }
    }

    /** @phpstan-assert-if-false !=null $reported */
    private function hasNoMatchingContainer(ContainerInspection|null $reported, string $digest): bool
    {
        return $reported === null || ! $reported->matchesStart($digest);
    }

    /** @phpstan-assert-if-false !=null $after */
    private function hasNoRunningMatch(ContainerInspection|null $after, string $digest): bool
    {
        return $after === null || ! $after->isRunning() || ! $after->matchesStart($digest);
    }
}
