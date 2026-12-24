<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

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
     * Whether one of this type mostly takes much memory, as tests and builds do.
     */
    public function isHeavy(): bool
    {
        return $this->isOneOf(self::Test, self::Build);
    }
}
