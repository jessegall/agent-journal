<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions;

use App\Accounts\Routines\Data\ProbeStart;
use App\Accounts\Routines\Data\RunningProbe;
use App\Bus\Routines\ActionResult;
use App\Drivers\Routines\Actions\InspectTemporaryContainer;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\Contracts\DockerApi;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Throwable;

final readonly class HandleStartProbeContainer
{
    public const int PROBE_SECOND_LIMIT = 60;

    public function __construct(private DockerApi $docker, private InspectTemporaryContainer $inspection) {}

    public function run(StartProbeContainer $action): ActionResult
    {
        $request = $action->start;
        $found = $this->inspection->inspect($request->container);

        if ($found->state->isCreatedOnly()) {
            $deadline = $this->start($request);
        } else {
            $deadline = $this->deadline($found->state->startedAt);
        }

        $running = RunningProbe::from([
            'probe' => $request->probe,
            'container' => $request->container,
            'folderEntryId' => $request->folderEntryId,
            'deadlineAt' => $deadline,
        ]);

        return ActionResult::returned($running);
    }

    private function start(ProbeStart $request): string
    {
        try {
            $this->docker->startContainer($request->container->id);
        } catch (RequestException|ConnectionException $failure) {
            return $this->observeStart($request, $failure);
        }

        return $this->observeStart($request, null);
    }

    private function observeStart(ProbeStart $request, Throwable|null $failure): string
    {
        $found = $this->inspection->inspect($request->container);

        if ($found->state->isCreatedOnly()) {
            throw RoutineActionFailed::withCode('probe_start_unavailable', $failure);
        }

        return $this->deadline($found->state->startedAt);
    }

    private function deadline(string $startedAt): string
    {
        if ($startedAt === '' || str_starts_with($startedAt, '0001-01-01')) {
            throw RoutineActionFailed::withCode('probe_start_unavailable');
        }

        return CarbonImmutable::parse($startedAt)->utc()->addSeconds(self::PROBE_SECOND_LIMIT)->toISOString();
    }
}
