<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ModelAttributeDefaults;

/**
 * A model whose create() gives a new row constant values.
 */
final class Shelf extends RootModel
{
    private const int LABEL_LIMIT = 40;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'note' => '',
        'isLocked' => false,
        'state' => ShelfState::Open->value,
    ];

    /**
     * A new shelf, open and empty.
     */
    public static function create(string $label): self
    {
        $shelf = new self();
        $shelf->label = $label;
        $shelf->save();

        return $shelf;
    }

    public function close(): void
    {
        $this->state = ShelfState::Closed;
        $this->save();
    }
}
