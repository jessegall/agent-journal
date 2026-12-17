<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where connecting an account of a service starts: the journal's GitHub project flow, or a form for a token.
 */
enum IntegrationConnect: string
{
    use ComparesSelf;
    case GithubProject = 'github_project';
    case Token = 'token';
}
