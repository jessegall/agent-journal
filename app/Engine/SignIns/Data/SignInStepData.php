<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A step of a sign-in that only comes once the service needs it: what it is for, and the button that ends it.
 */
#[TypeScript]
final class SignInStepData extends JournalData
{
    public function __construct(
        public readonly string $title,
        public readonly string $submit,
    ) {}
}
