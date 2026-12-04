<?php

declare(strict_types=1);

namespace App\Http\Navigation\Support;

use App\Http\Navigation\Contracts\RecordMenus;
use App\Http\Navigation\Layout\Data\RecordMenuReplyData;
use App\Http\Navigation\Layout\Data\RecordMenuTargetData;

/**
 * Reads a record's context menu for the viewer, on demand, without changing anything.
 */
final readonly class RecordMenuLoader
{
    public function __construct(private RecordMenus $menus) {}

    public function __invoke(RecordMenuTargetData $target): RecordMenuReplyData
    {
        return new RecordMenuReplyData($this->menus->forViewer($target));
    }
}
