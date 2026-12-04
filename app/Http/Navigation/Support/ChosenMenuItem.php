<?php

declare(strict_types=1);

namespace App\Http\Navigation\Support;

use App\Http\Navigation\Declarations\RecordMenuChoice;
use App\Support\Declarations\RegisteredMenuItem;

/**
 * A menu item its owner chose to show on the record, with what it does there.
 */
final readonly class ChosenMenuItem
{
    public function __construct(public RegisteredMenuItem $item, public RecordMenuChoice $choice) {}
}
