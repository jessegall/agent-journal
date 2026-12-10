<?php

declare(strict_types=1);

namespace App\Http\Navigation\Support;

use App\Http\Navigation\Contracts\RecordMenuBuilder;
use App\Http\Navigation\Layout\Data\RecordMenuReplyData;
use App\Http\Navigation\Layout\Data\RecordMenuTargetData;

/**
 * Reads a record's context menu for the viewer, on demand, without changing anything.
 *
 * @deprecated
 */
final readonly class RecordMenuLoader
{
    public function __construct(private RecordMenuBuilder $menus) {}

    public function __invoke(RecordMenuTargetData $target): RecordMenuReplyData
    {
        return new RecordMenuReplyData($this->menus->forViewer($target));
    }
}
