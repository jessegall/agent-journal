<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Integrations;

use App\Connections\Integrations\GitReadRelay;
use App\Connections\Integrations\GitReadRequest;
use App\Hosts\Values\HostContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The job-only address a private transfer's bridge reads its repository through, on behalf of the host that runs it:
 * the host signs the call, and the bridge proves the attempt's lease with its token.
 */
final readonly class GitReadController
{
    // The header the bridge carries the attempt's lease token in; the host signs the request itself.
    public const string LEASE_HEADER = 'X-Journal-Transfer-Lease';

    public function __invoke(string $operation, Request $request, HostContext $host, GitReadRelay $relay): Response
    {
        $read = GitReadRequest::from($request, $operation);
        $lease = (string) $request->header(self::LEASE_HEADER, '');

        return $relay->read($lease, $host->hostId, $read, CarbonImmutable::now());
    }
}
