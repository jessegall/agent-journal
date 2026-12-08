<?php

declare(strict_types=1);

namespace App\Processes\Policies;

use App\Access\Contracts\Policy;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use App\Processes\Models\ProcessRun;
use App\Shell\Models\ShellRequest;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Who may change a process run, such as stopping or retrying it, or replay a segment's output under a repaired reader:
 * the run's own actor, or an administrator of processes.
 */
final readonly class ProcessRunPolicy implements Policy
{
    public function __construct(private Gate $gate) {}

    public static function model(): string
    {
        return ProcessRun::class;
    }

    public function edit(Actor $caller, ProcessRun $run): Response
    {
        if ($this->canReadRun($run, $caller)) {
            return Response::allow();
        }

        return Response::deny('Only the run\'s own actor or an administrator changes this run.');
    }

    public function test(Actor $caller, ProcessRun $run): Response
    {
        return $this->edit($caller, $run);
    }

    private function administersProcesses(Actor $caller): bool
    {
        return $this->gate->forUser($caller)->allows(AccessType::AdministerProcesses->ability(), ShellRequest::class);
    }

    private function canReadRun(ProcessRun $run, Actor $caller): bool
    {
        return $run->isByActor(ActorReference::of($caller)) || $this->administersProcesses($caller);
    }
}
