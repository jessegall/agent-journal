<?php

declare(strict_types=1);

namespace App\Hosts\Contracts;

use App\Exceptions\HostCredentialRefused;
use App\Hosts\Exceptions\ApiSignatureInvalid;
use App\Hosts\Exceptions\HostRoleRefused;
use App\Hosts\Values\HostContext;
use Illuminate\Http\Request;

/**
 * What other areas use of Agents to admit a host's signed call: the host and envelope it was signed as.
 */
interface SignedHostCalls
{
    /**
     * The host and envelope of a signed call.
     *
     * @throws HostCredentialRefused
     * @throws ApiSignatureInvalid
     */
    public function verify(Request $request): HostContext;

    /**
     * The host and envelope of a signed call from the relay of a connected folder.
     *
     * @throws HostCredentialRefused
     * @throws ApiSignatureInvalid
     * @throws HostRoleRefused
     */
    public function verifyRelay(Request $request): HostContext;
}
