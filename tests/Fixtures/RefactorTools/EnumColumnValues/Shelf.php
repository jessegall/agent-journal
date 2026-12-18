<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EnumColumnValues;

use Illuminate\Database\Eloquent\Model;

/**
 * A model whose enum column is given the value of a case and a literal, in its defaults and in its methods; its plain
 * text column and an assigned case are left.
 */
final class Shelf extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'state' => ShelfState::Open->value,
        'label' => 'open',
    ];

    public function close(): void
    {
        $this->state = 'closed';
        $this->label = 'closed';
    }

    public function open(): void
    {
        $this->state = ShelfState::Open;
    }

    public function reopen(self $shelf): void
    {
        $shelf->state = ShelfState::Open->value;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state' => ShelfState::class,
        ];
    }
}
