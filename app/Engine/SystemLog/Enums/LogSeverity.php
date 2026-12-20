<?php

declare(strict_types=1);

namespace App\Engine\SystemLog\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Enums\StateTone;
use Monolog\Level;

/**
 * How bad a line of the system log is.
 */
enum LogSeverity: string
{
    use ComparesSelf;

    case Notice = 'notice';
    case Warning = 'warning';
    case Error = 'error';

    /**
     * The severity of a level of the logger.
     */
    public static function ofLevel(Level $level): self
    {
        return match (true) {
            $level->isLowerThan(Level::Warning) => self::Notice,
            $level->isLowerThan(Level::Error) => self::Warning,
            default => self::Error,
        };
    }

    /**
     * The severity in a word.
     */
    public function label(): string
    {
        return match ($this) {
            self::Notice => __('core.engine.system_log.severity.notice'),
            self::Warning => __('core.engine.system_log.severity.warning'),
            self::Error => __('core.engine.system_log.severity.error'),
        };
    }

    /**
     * The colour the severity shows in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Notice => StateTone::Quiet,
            self::Warning => StateTone::Warn,
            self::Error => StateTone::Danger,
        };
    }
}
