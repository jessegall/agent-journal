<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelResources\Resources;

use Spatie\LaravelData\Resource;

/**
 * A lamp as it is sent out.
 */
final class LampResource extends Resource
{
    public function __construct(public readonly string $id) {}
}
