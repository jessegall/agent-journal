<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The sign-in form's starting values.
 */
#[TypeScript]
final class LoginFormData extends JournalData
{
    /**
     * @param  Option<string>  $email
     * @param  Option<string>  $password
     * @param  bool  $shouldRemember
     */
    public function __construct(
        public readonly Option $email,
        public readonly Option $password,
        public readonly bool $shouldRemember,
    ) {}
}
