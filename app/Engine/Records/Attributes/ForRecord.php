<?php

declare(strict_types=1);

namespace App\Engine\Records\Attributes;

use App\Engine\Domains\RootModel;
use Attribute;

/**
 * Names the model whose records the class is for.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ForRecord
{
    /**
     * @param  class-string<RootModel>  $model
     */
    public function __construct(public string $model) {}
}
