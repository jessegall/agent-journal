<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * How the journal registers its OAuth application with a provider.
 */
enum RegistrationProfile: string
{
    case GithubManifest = 'github_manifest';
    case LinearPrefill = 'linear_prefill';
    case RegisteredClient = 'registered_client';
}
