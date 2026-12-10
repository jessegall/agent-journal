<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Commands\RegisterUser;

use App\Deprecated\Access\AccessCommand;
use App\Deprecated\Bus\Attributes\NeedsOneSnapshot;
use App\Deprecated\Support\Data\RecordIdentity;
use SensitiveParameter;

/**
 * Registers a user account from the name, email and password an administrator gave on the command line, with its
 * default inbox. Answers the new account.
 *
 * @extends AccessCommand<RecordIdentity>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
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
