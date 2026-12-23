<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How sure it is that a command leaves every file as it is: whatever options it gets, only with the options its rule
 * lists, or not at all.
 */
enum ReadOnlyProof: string
{
    use ComparesSelf;
    case Always = 'always';
    case WithListedOptions = 'with_listed_options';
    case Unproven = 'unproven';

    /**
     * The least sure of this one and the others.
     */
    public function leastSureWith(self ...$others): self
    {
        $given = [$this, ...$others];

        foreach ([self::Unproven, self::WithListedOptions] as $doubt) {
            if (in_array($doubt, $given, true)) {
                return $doubt;
            }
        }

        return self::Always;
    }
}
