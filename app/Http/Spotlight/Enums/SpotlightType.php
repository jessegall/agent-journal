<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a line of the Spotlight does: it opens a page, opens a setting or starts an action.
 */
enum SpotlightType: string
{
    use ComparesSelf;
    case Page = 'page';
    case Setting = 'setting';
    case Action = 'action';

    /**
     * The word the line carries at its right.
     */
    public function label(): string
    {
        return match ($this) {
            self::Page => __('core.spotlight.type.page'),
            self::Setting => __('core.spotlight.type.setting'),
            self::Action => __('core.spotlight.type.action'),
        };
    }
}
