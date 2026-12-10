<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The sign-in form's starting values.
 */
#[TypeScript]
final class LoginFormData extends Data
{
    public function __construct(
        public readonly string $email,
        public readonly string $password,
        public readonly bool $shouldRemember,
    ) {}
}
