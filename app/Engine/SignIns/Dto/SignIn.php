<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Dto;

use App\Engine\Data\JournalDto;
use SensitiveParameter;

/**
 * What is kept of a sign-in to a service: its key, which is never shown, and what may be shown of it.
 */
final class SignIn extends JournalDto
{
    /**
     * @param  string  $key
     * @param  SignInDetails  $details
     * @param  bool  $isKeyShared  whether something else may use the key too, so it must go on working there
     */
    public function __construct(
        #[SensitiveParameter]
        public readonly string $key,
        public readonly SignInDetails $details = new SignInDetails(),
        public readonly bool $isKeyShared = true,
    ) {}
}
