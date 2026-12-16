<?php

declare(strict_types=1);

namespace Domain\Toolkits\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Enums\Icon;

/**
 * What a catalogue entry is: a kit that names tools and other kits, a tool that offers programs through one install
 * step, or an install step that puts files into an image.
 */
enum EntryType: string
{
    use ComparesSelf;

    case Toolkit = 'toolkit';
    case Tool = 'tool';
    case Step = 'step';

    /**
     * What a person calls an entry of the type.
     */
    public function label(): string
    {
        return match ($this) {
            self::Toolkit => __('toolkits.types.toolkit'),
            self::Tool => __('toolkits.types.tool'),
            self::Step => __('toolkits.types.step'),
        };
    }

    /**
     * The icon an entry of the type shows with.
     */
    public function icon(): Icon
    {
        return match ($this) {
            self::Toolkit => Icon::Toolkit,
            self::Tool => Icon::Terminal,
            self::Step => Icon::Layers,
        };
    }
}
