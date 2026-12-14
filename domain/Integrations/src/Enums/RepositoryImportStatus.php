<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where an import stands: waiting to be cloned, cloned, or failed.
 */
#[TypeScript]
enum RepositoryImportStatus: string
{
    use ComparesSelf;
    case Waiting = 'waiting';
    case Cloned = 'cloned';
    case Failed = 'failed';
}
