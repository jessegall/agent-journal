<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelResources\Resources;

use Spatie\LaravelData\Resource;

/**
 * A piece of furniture, the Resource two models give, which is listed.
 */
final class FurnitureResource extends Resource
{
    public function __construct(public readonly string $id) {}
}
