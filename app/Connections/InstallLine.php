<?php

declare(strict_types=1);

namespace App\Connections;

use App\Connections\Exceptions\ServerOriginInvalid;
use App\Projects\Values\InvitationCode;

/**
 * The one line the owner pastes in a project folder: curl fetches the script for the invitation code from this server's
 * canonical origin and pipes it into sh.
 */
final readonly class InstallLine
{
    public function __construct(private ServerOrigin $origin) {}

    /**
     * @throws ServerOriginInvalid
     */
    public function for(InvitationCode $invitationCode): string
    {
        return "curl -fsSL {$this->origin->canonical()}/install/{$invitationCode->secret} | sh";
    }
}
