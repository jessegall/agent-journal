<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where an application's accounts get their credential: an OAuth app the provider registered, or the GitHub CLI
 * signed in on the owner's machine, whose token the journal holds but never revokes.
 */
#[TypeScript]
enum CredentialSource: string
{
    case OAuth = 'oauth';
    case GithubCli = 'github_cli';
}
