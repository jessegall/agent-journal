<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a manual check run stands; the last five are ends it never leaves.
 */
#[TypeScript]
enum CheckRunState: string
{
    use ComparesSelf;

    case Queued = 'queued';
    case Running = 'running';
    case Passed = 'passed';
    case Findings = 'findings';
    case Incomplete = 'incomplete';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    /**
     * Whether the run has ended and holds its one outcome.
     */
    public function isEnded(): bool
    {
        return ! in_array($this, [self::Queued, self::Running], true);
    }
}
