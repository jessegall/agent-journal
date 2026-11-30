<?php

declare(strict_types=1);

namespace App\Http\Components\Collection;

use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Web\Creation\Exceptions\MissingFields;

final class LayoutCollectionFields
{
    private string $key;

    private CollectionStyle $style = CollectionStyle::List;

    /** @var list<LayoutRowData> */
    private array $rows = [];

    public function key(string $key): self
    {
        $this->key = $key;

        return $this;
    }

    public function style(CollectionStyle $style): self
    {
        $this->style = $style;

        return $this;
    }

    /** @param list<LayoutRowData> $rows */
    public function rows(array $rows): self
    {
        $this->rows = $rows;

        return $this;
    }

    public function finish(): LayoutCollection
    {
        if (! isset($this->key)) {
            throw MissingFields::forType(LayoutCollection::class, 'key');
        }

        return new LayoutCollection(
            key: $this->key,
            style: $this->style,
            rows: $this->rows,
        );
    }
}
