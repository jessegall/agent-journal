<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use Spatie\LaravelData\Resource;

/**
 * A box or a book as the test domain sends it out.
 */
final class BoxResource extends Resource
{
    /**
     * @param  string  $id
     * @param  string  $label
     */
    public function __construct(public readonly string $id, public readonly string $label) {}
}
