<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ModelAttributeDefaults;

/**
 * A model whose create() gives a new row a fixed count beside the defaults it declares.
 */
final class Crate extends ChildModel
{
    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'size' => 1,
    ];

    /**
     * A new crate, empty.
     */
    public static function create(string $label): self
    {
        $crate = new self();
        $crate->label = $label;
        $crate->count = 0;
        $crate->size = 2;
        $crate->save();

        return $crate;
    }
}
