<?php

declare(strict_types=1);

namespace App\Processes\Policies;

use App\Access\Contracts\Policy;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use App\Shell\Models\ShellRequest;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Who may act on ShellRequest records: the grant decides, and only the requester or an administrator changes a request.
 */
final readonly class ProcessPolicy implements Policy
{
    public const array RUN_ACCESSES = [
        AccessType::Read,
        AccessType::Create,
        AccessType::Edit,
        AccessType::Execute,
        AccessType::Test,
    ];

    public function __construct(private Gate $gate) {}

    public static function model(): string
    {
        return ShellRequest::class;
    }

    /**
     * Only the actor who asked for the request, or an administrator of processes, changes it, such as cancelling it.
     */
    public function changeShellRequest(Actor $caller, ShellRequest $request): Response
    {
        if ($this->isRequesterOrAdministrator($caller, $request)) {
            return Response::allow();
        }

        return Response::deny('Only the requester or an administrator changes this request.');
    }

    /**
     * Testing a request, by starting its sample run under its permit or proving its reader, is for its requester or an
     * administrator of processes, beside the grant.
     */
    public function test(Actor $caller, ShellRequest $request): Response
    {
        return $this->changeShellRequest($caller, $request);
    }

    private function isRequesterOrAdministrator(Actor $caller, ShellRequest $request): bool
    {
        $isRequester = $request->isByActor(ActorReference::of($caller));
        $administration = AccessType::AdministerProcesses->ability();
        $administers = $this->gate->forUser($caller)->allows($administration, ShellRequest::class);

        return $this->canReadProcess($isRequester, $administers);
    }

    private function canReadProcess(bool $isRequester, bool $administers): bool
    {
        return $isRequester || $administers;
    }
}
