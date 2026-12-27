<?php

declare(strict_types=1);

namespace Tests\Fixtures\AppLayers\App\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\Option;

final class ReadsShelf
{
    /**
     * @param  Option<StreamJsonDriver>  $driver
     */
    public function __construct(public Option $driver) {}
}
