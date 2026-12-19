<?php

declare(strict_types=1);

namespace Tests\Fixtures\OptionParameters;

use App\Engine\Options\Option;

/**
 * The values of a new lamp for a desk.
 */
final class DeskLampData extends LampData
{
    /**
     * @param  string  $name
     * @param  Option<string>  $shade
     */
    public function __construct(
        string $name,
        public readonly Option $shade,
    ) {
        parent::__construct($name);
    }
}
