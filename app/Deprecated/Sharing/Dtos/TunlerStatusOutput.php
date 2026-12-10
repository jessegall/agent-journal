<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Dtos;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * What `tunler status --json` prints, the fields the journal reads; a field tunler leaves out reads as not logged in.
 *
 * @deprecated
 */
#[MapInputName(SnakeCaseMapper::class)]
final class TunlerStatusOutput extends Dto
{
    public function __construct(
        #[MapInputName('logged_in')]
        public readonly bool $isLoggedIn = false,
        #[MapInputName('auth_ok')]
        public readonly bool $isAuthenticated = false,
        public readonly string|null $host = null,
    ) {}
}
