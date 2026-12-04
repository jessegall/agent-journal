<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Spatie\LaravelData\Data;

final class TerminalRegistration extends Data
{
    /**
     * @param  array<string, string>  $skills
     */
    public function __construct(
        public readonly string $session,
        public readonly array $skills,
    ) {}
}
