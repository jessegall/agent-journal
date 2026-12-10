<?php

declare(strict_types=1);

namespace App\Access\Commands\RegisterUser;

use App\Access\AccessCommand;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\NeedsOneSnapshot;
use App\Support\Data\RecordIdentity;
use SensitiveParameter;

/**
 * Registers a user account from the name, email and password an administrator gave on the command line, with its
 * default inbox. Answers the new account.
 *
 * @extends AccessCommand<RecordIdentity>
 */
#[NeedsOneSnapshot]
#[HandledBy(RegisterUserHandler::class)]
final readonly class RegisterUserCommand extends AccessCommand
{
    /**
     * The trusted work the console runs the command as, which may open the new account's inbox.
     */
    public const string WORK = 'user registration';

    public function __construct(
        public string $name,
        public string $email,
        #[SensitiveParameter]
        public string $password,
    ) {}
}
