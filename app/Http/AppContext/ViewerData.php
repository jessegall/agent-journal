<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use Spatie\LaravelData\Data;

/**
 * Who looks at a page: a guest, or the signed-in owner with their id and name.
 */
final class ViewerData extends Data
{
    public function __construct(
        public readonly string $type,
        public readonly string $id,
        public readonly string $name,
        public readonly bool $canShare,
    ) {}
}
