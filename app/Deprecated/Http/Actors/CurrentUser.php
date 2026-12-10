<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Actors;

/**
 * The signed-in user as a page may show them: their id and display name, never a credential.
 *
 * @deprecated
 */
final readonly class CurrentUser
{
    public function __construct(
        public string $id,
        public string $name,
    ) {}
}
