<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Contracts;

use App\Deprecated\Settings\Contracts\Setting;
/**
 * A setting whose value is one of a fixed list of options, such as a choice or a backed enum.
 *
 * @deprecated
 */
interface OptionSetting extends Setting
{
    /**
     * Whether the value is exactly one of the setting's options.
     */
    public function accepts(string|int $optionKey): bool;
}
