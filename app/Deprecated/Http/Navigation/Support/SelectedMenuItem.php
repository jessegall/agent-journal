<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Support;

use App\Deprecated\Http\Navigation\Declarations\RecordMenuChoice;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Support\Declarations\RegisteredMenuItem;
use Spatie\LaravelData\Optional;

/**
 * A menu item its owner chose to show on the record, with what it does there.
 *
 * @deprecated
 */
final readonly class SelectedMenuItem
{
    public function __construct(public RegisteredMenuItem $item, public RecordMenuChoice $choice) {}

    public function key(): string
    {
        return $this->item->key;
    }

    public function label(): string
    {
        return $this->item->menuItem->label;
    }

    public function icon(): Icon|Optional
    {
        return $this->item->menuItem->icon;
    }

    public function position(): int
    {
        return $this->item->menuItem->position;
    }

    /**
     * Where the item stands in its group: by its position, then its key.
     *
     * @return array{int, string}
     */
    public function order(): array
    {
        return [
            $this->position(),
            $this->key(),
        ];
    }
}
