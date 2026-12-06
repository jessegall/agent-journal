<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Actions;

use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Projects\Project\Routines\Data\RunningProjectCommand;
use App\Drivers\Routines\Actions\InspectTemporaryContainer;
use App\Docker\Contracts\DockerApi;
use App\Drivers\Routines\Data\ContainerReference;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

final readonly class HandleStartProjectContainer
{
    public function __construct(
        private DockerApi $docker,
        private InspectTemporaryContainer $inspection,
        #[Config('project-exports.manager_seconds')] private int $seconds,
    ) {}

    public function run(StartProjectContainer $action): ActionResult
    {
        $container = $action->container;
        $startedAt = $this->startedAt($container);
        $deadline = $startedAt->addSeconds($this->seconds)->toISOString();
        $running = RunningProjectCommand::from([
            'command' => $action->command,
            'container' => $container,
            'deadlineAt' => $deadline,
            'progress' => ['containerId' => $container->id, 'following' => true, 'progress' => null],
        ]);

        return ActionResult::returned($running);
    }

    private function startedAt(ContainerReference $container): CarbonImmutable
    {
        $found = $this->inspection->inspect($container);

        if ($found->state->isCreatedOnly()) {
            $this->start($container);
            $found = $this->inspection->inspect($container);
        }

        if ($found->state->isCreatedOnly()) {
            throw RoutineActionFailed::withCode('project_container_start_unavailable');
        }

        return CarbonImmutable::parse($found->state->startedAt)->utc();
    }

    private function start(ContainerReference $container): void
    {
        try {
            $this->docker->startContainer($container->id);
        } catch (RequestException|ConnectionException $failure) {
            $found = $this->inspection->inspect($container);

            if ($found->state->isCreatedOnly()) {
                throw RoutineActionFailed::withCode('project_container_start_unavailable', $failure);
            }
        }
    }
}
