<?php

declare(strict_types=1);

namespace Domain\Automation\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The latest known state of a command check.
 */
#[TypeScript]
enum CheckStatus: string
{
    case Running = 'running';
    case Passing = 'passing';
    case Failing = 'failing';
    case CouldNotRun = 'could_not_run';
    case Waiting = 'waiting';

    /**
     * Whether this result starts or continues a failure.
     */
    public function isFailure(): bool
    {
        return $this === self::Failing || $this === self::CouldNotRun;
    }

    /**
     * Whether the check still has to end.
     */
    public function isUnfinished(): bool
    {
        return $this === self::Waiting || $this === self::Running;
    }

    /**
     * The status as the dashboard shows it.
     */
    public function label(): string
    {
        return __("automation.check.status.{$this->value}");
    }
}
