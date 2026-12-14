<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The most a shell line may hold before the journal stops reading it.
 */
enum ShellLimit: int
{
    use ComparesSelf;
    case SourceBytes = 65_536;
    case Segments = 1_024;
    case Depth = 32;

    /**
     * Whether the count goes past this limit.
     */
    public function isPassedBy(int $count): bool
    {
        return $count > $this->value;
    }

    /**
     * The sentence that says the line went past this limit.
     */
    public function reason(): string
    {
        return match ($this) {
            self::SourceBytes => __('core.engine.shell.parsing.limit.reason.the_line_is', ['value' => $this->value]),
            self::Segments => __('core.engine.shell.parsing.limit.reason.the_line_holds', ['value' => $this->value]),
            self::Depth => __('core.engine.shell.parsing.limit.reason.the_line_nests', ['value' => $this->value]),
        };
    }
}
