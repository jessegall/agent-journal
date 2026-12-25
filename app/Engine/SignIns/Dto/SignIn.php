<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\SignIns\Enums\SignInOrigin;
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
     * @param  SignInOrigin  $origin
     */
    public function __construct(
        #[SensitiveParameter]
        public readonly string $key,
        public readonly SignInDetails $details = new SignInDetails(),
        public readonly bool $isKeyShared = true,
        public readonly SignInOrigin $origin = SignInOrigin::Form,
    ) {}

    /**
     * The same sign-in, taken over from the program on a machine.
     */
    public function takenOver(): self
    {
        return new self($this->key, $this->details, $this->isKeyShared, SignInOrigin::Machine);
    }
}
