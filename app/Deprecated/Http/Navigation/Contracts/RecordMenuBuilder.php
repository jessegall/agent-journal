<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Contracts;

use App\Deprecated\Http\Navigation\Layout\Data\LayoutMenuData;
use App\Deprecated\Http\Navigation\Layout\Data\RecordMenuTargetData;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The menus a page or a card shows, built for the actor of this request from every installed domain's items: an item
 * whose domain is off or whose checks refuse the actor is left out, and every item is bound to the record given.
 *
 * @deprecated
 */
interface RecordMenuBuilder
{
    /**
     * The menu with the given full key opened on the record with the given route value, such as a document's number.
     */
    public function onRecord(string $menuKey, string $record): LayoutMenuData;

    /**
     * The context menu a viewer asked for on a record: unavailable, with nothing of it shown, when its key, its record
     * type, the viewer's admission or the record itself does not hold.
     *
     * @throws NotFoundHttpException
     */
    public function forViewer(RecordMenuTargetData $target): LayoutMenuData;

    /**
     * The menu with the given full key, which takes no record.
     */
    public function general(string $menuKey): LayoutMenuData;
}
