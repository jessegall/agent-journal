<?php

declare(strict_types=1);

namespace App\Http\Components\Field;

use App\Http\Components\Field\Enums\FieldStyle;
use App\Web\Creation\Exceptions\MissingFields;

final class LayoutFieldFields
{
    private string $key;

    private LayoutFieldData $field;

    private FieldStyle $style = FieldStyle::Search;

    private string|null $label = null;

    private string|null $detail = null;

    public function key(string $key): self
    {
        $this->key = $key;

        return $this;
    }

    public function field(LayoutFieldData $field): self
    {
        $this->field = $field;

        return $this;
    }

    public function style(FieldStyle $style): self
    {
        $this->style = $style;

        return $this;
    }

    public function label(string|null $label): self
    {
        $this->label = $label;

        return $this;
    }

    /**
     * The hint shown under the field.
     */
    public function detail(string|null $detail): self
    {
        $this->detail = $detail;

        return $this;
    }

    public function finish(): LayoutField
    {
        if (! isset($this->key)) {
            throw MissingFields::forType(LayoutField::class, 'key');
        }

        if (! isset($this->field)) {
            throw MissingFields::forType(LayoutField::class, 'field');
        }

        return new LayoutField(
            key: $this->key,
            field: $this->field,
            style: $this->style,
            text: $this->label,
            detail: $this->detail,
        );
    }
}
