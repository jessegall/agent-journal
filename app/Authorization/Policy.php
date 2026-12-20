<?php

declare(strict_types=1);

namespace App\Authorization;

use Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * Names the record a page, a controller or a tool needs and what it does with it; the policy of that record decides
 * whether the signed-in actor may.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class Policy
{
    /**
     * @param  class-string<Model>  $model
     * @param  Authorize  $ability
     */
    public function __construct(public string $model, public Authorize $ability) {}
}
