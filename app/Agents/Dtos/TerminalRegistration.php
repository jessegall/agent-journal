<?php

declare(strict_types=1);

namespace App\Agents\Dtos;

use Spatie\LaravelData\Dto;

final class TerminalRegistration extends Dto
{
    /**
     * @param  array<string, string>  $skills
     */
    public function __construct(
        public readonly string $session,
        public readonly array $skills,
    ) {}
}
