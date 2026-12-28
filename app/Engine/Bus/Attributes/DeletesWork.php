<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use App\Engine\Domains\RootModel;
use Attribute;

/**
 * Marks the command that deletes a kind of record agents make at their work, and takes only the id of the record. With it
 * everything one agent made can be deleted together.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class DeletesWork
{
    /**
     * @param  class-string<RootModel>  $model
     */
    public function __construct(public string $model) {}
}
