<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Contracts;

/**
 * The record a context menu opens on, as its owner hands it to the menu's items: it names the value its routes take,
 * such as a document's number.
 *
 * @deprecated
 */
interface MenuRecord
{
    /**
     * The value the record's menu routes take as their parameter.
     */
    public function routeValue(): string;
}
