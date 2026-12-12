<?php

declare(strict_types=1);

namespace App\Drivers\Codex\Dtos;

use Spatie\LaravelData\Dto;

/**
 * Who Codex's identity token says signed in.
 */
final class CodexIdentity extends Dto
{
    public function __construct(public readonly string|null $email = null) {}
}
