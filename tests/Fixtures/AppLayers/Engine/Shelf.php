<?php

declare(strict_types=1);

namespace Tests\Fixtures\AppLayers\App\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\Option;
use App\Http\Pages\PageObject;
use App\Mcp\JournalTool;

final class Shelf
{
    /**
     * @param  Option<StreamJsonDriver>  $driver
     * @param  PageObject  $page
     * @param  JournalTool  $tool
     */
    public function __construct(public Option $driver, public PageObject $page, public JournalTool $tool) {}
}
