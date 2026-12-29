<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Enums\Icon;

/**
 * What a background process is started for.
 */
enum ProcessType: string
{
    use ComparesSelf;
    case Test = 'test';
    case Build = 'build';
    case Server = 'server';
    case Monitor = 'monitor';
    case Command = 'command';

    /**
     * The types that need no place in the line: a server stays on for the others, and one that waits uses nothing.
     */
    public const array STARTING_AT_ONCE = [self::Server, self::Monitor];

    /**
     * The type in a word.
     */
    public function label(): string
    {
        return match ($this) {
            self::Test => __('core.process.types.test'),
            self::Build => __('core.process.types.build'),
            self::Server => __('core.process.types.server'),
            self::Monitor => __('core.process.types.monitor'),
            self::Command => __('core.process.types.command'),
        };
    }

    /**
     * The icon a process of the type shows, on its card, in its line of a chat and in its list.
     */
    public function icon(): Icon
    {
        return match ($this) {
            self::Test => Icon::Flask,
            self::Build => Icon::Hammer,
            self::Server => Icon::Server,
            self::Monitor => Icon::Eye,
            self::Command => Icon::Terminal,
        };
    }

    /**
     * Whether one of this type mostly takes much memory, as tests and builds do.
     */
    public function isHeavy(): bool
    {
        return $this->isOneOf(self::Test, self::Build);
    }

    /**
     * Whether one of this type may change the files where it runs: a server serves them, and a monitor only waits.
     */
    public function mayWriteFiles(): bool
    {
        return ! $this->isOneOf(self::Server, self::Monitor);
    }
}
