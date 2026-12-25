<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Enums\Icon;

/**
 * The three parts of the help, in the order they stand above its contents.
 */
enum HelpArea: string
{
    use ComparesSelf;
    case Subjects = 'subjects';
    case Guide = 'guide';
    case Tools = 'tools';

    /**
     * What the part is called.
     */
    public function label(): string
    {
        return match ($this) {
            self::Subjects => __('core.http.help.area.subjects'),
            self::Guide => __('core.http.help.area.guide'),
            self::Tools => __('core.http.help.area.tools'),
        };
    }

    /**
     * The icon before its name.
     */
    public function icon(): Icon
    {
        return match ($this) {
            self::Subjects => Icon::Book,
            self::Guide => Icon::Layers,
            self::Tools => Icon::Code,
        };
    }
}
