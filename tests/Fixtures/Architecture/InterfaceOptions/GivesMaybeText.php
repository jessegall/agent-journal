<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\InterfaceOptions;

use PhpOption\Option;

/**
 * A state contract whose method gives an Option, which the interface-options test must find.
 */
interface GivesMaybeText
{
    /**
     * @return Option<string>
     */
    public function text(): Option;
}
