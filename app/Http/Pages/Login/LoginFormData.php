<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The sign-in form's starting values.
 */
#[TypeScript]
final class LoginFormData extends JournalData
{
    /**
     * @param  bool  $shouldRemember
     * @param  Option<string>  $email
     * @param  Option<string>  $password
     */
    public function __construct(
        public readonly bool $shouldRemember,
        public readonly Option $email = new None(),
        public readonly Option $password = new None(),
    ) {}
}
