<?php

declare(strict_types=1);

namespace App\Access\Commands\CreateFirstAccount;

use App\Access\AccessCommand;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\NeedsOneSnapshot;
use SensitiveParameter;

/**
 * The journal's setup makes its first account from the name, email and password the person gave, with its default
 * inbox; refused once any account exists, so setup never makes a second. Answers the new account's id.
 *
 * @extends AccessCommand<string>
 */
#[NeedsOneSnapshot]
#[HandledBy(CreateFirstAccountHandler::class)]
final readonly class CreateFirstAccountCommand extends AccessCommand
{
    public function __construct(
        public string $name,
        public string $email,
        #[SensitiveParameter]
        public string $password,
    ) {}
}
