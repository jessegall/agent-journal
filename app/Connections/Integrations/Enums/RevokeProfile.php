<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * How a grant is revoked at the provider.
 */
enum RevokeProfile: string
{
    case GithubGrant = 'github_grant';
    case FormToken = 'form_token';
    case FormClientToken = 'form_client_token';
}
