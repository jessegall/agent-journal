<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The sign-in form's starting values.
 */
#[TypeScript]
final class LoginFormData extends JournalData
{
    public function __construct(
        public readonly string $email,
        public readonly string $password,
        public readonly bool $shouldRemember,
    ) {}
}
