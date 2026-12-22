<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a release stands: staged for review, approved by the owner, or revoked for good.
 */
#[TypeScript]
enum PluginReleaseStatus: string
{
    use ComparesSelf;

    case Staged = 'staged';
    case Approved = 'approved';
    case Revoked = 'revoked';
}
