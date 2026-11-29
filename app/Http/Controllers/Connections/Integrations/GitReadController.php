<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Integrations;

use App\Connections\Integrations\GitReadRelay;
use App\Connections\Integrations\GitReadRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The address a private import's clone reads its repository at, as an ordinary smart-HTTP remote: the clone proves
 * its attempt's lease with the token in its one extra header, and reads nothing else.
 */
final readonly class GitReadController
{
    public const string LEASE_HEADER = 'X-Journal-Transfer-Lease';

    public function __invoke(string $lease, string $operation, Request $request, GitReadRelay $relay): Response
    {
        $read = GitReadRequest::from($request, $operation);
        $token = (string) $request->header(self::LEASE_HEADER, '');

        return $relay->read($lease, $token, $read, CarbonImmutable::now());
    }
}
