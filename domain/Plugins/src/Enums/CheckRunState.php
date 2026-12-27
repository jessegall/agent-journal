<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\ExitCodeReader;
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

    public const array COMPLETE_REPORT_STATES = [self::Passed, self::Findings];

    public const array REPORT_STATES = [...self::COMPLETE_REPORT_STATES, self::Incomplete];

    /**
     * Whether the run has ended and holds its one outcome.
     */
    public function isEnded(): bool
    {
        return ! in_array($this, [self::Queued, self::Running], true);
    }

    /**
     * Whether the run ended with a report of what it read.
     */
    public function hasReport(): bool
    {
        return $this->isOneOf(...self::REPORT_STATES);
    }

    /**
     * The code a program ends with that came to this end, zero for one that passed; none for a run that goes on.
     *
     * @return Option<int>
     */
    public function exitCode(): Option
    {
        return match ($this) {
            self::Queued, self::Running => new None(),
            self::Passed => new Some(0),
            self::Findings, self::Incomplete, self::Failed => new Some(1),
            self::Cancelled => new Some(ExitCodeReader::STOPPED),
        };
    }
}
