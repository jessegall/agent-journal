<?php

declare(strict_types=1);

namespace Domain\Documents\Support\Menus;

use App\Http\Navigation\Contracts\MenuRecord;

/**
 * The document a context menu opens on, by its number, which its routes take.
 *
 * @deprecated
 */
final readonly class DocumentMenuSubject implements MenuRecord
{
    public function __construct(public int $number) {}

    public function routeValue(): string
    {
        return (string) $this->number;
    }
}
