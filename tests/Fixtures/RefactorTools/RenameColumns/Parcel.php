<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameColumns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A parcel, whose column has a default, a cast and a scope.
 *
 * @property string $state
 */
final class Parcel extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'state' => 'packed',
    ];

    /**
     * @column state string
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'state' => 'string',
        ];
    }

    /**
     * Marks the parcel as sent.
     */
    public function send(): void
    {
        $this->state = 'sent';
    }

    /**
     * Limits the parcels to those sent.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function sent(Builder $query): void
    {
        $query->whereNotNull('id')->where('state', 'sent');
    }
}
