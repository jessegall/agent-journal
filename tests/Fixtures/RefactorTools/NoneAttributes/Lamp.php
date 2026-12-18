<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\NoneAttributes;

use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Model;

/**
 * A lamp whose room defaults to null, where Option::NONE says it.
 */
final class Lamp extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'room' => null,
        'shade' => Option::NONE,
        'is_lit' => false,
    ];
}
