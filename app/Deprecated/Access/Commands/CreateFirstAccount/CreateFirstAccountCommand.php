<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Commands\CreateFirstAccount;

use App\Deprecated\Access\AccessCommand;
use App\Deprecated\Bus\Attributes\NeedsOneSnapshot;
use App\Deprecated\Support\Data\RecordIdentity;
use SensitiveParameter;

/**
 * The journal's setup makes its first account from the name, email and password the user gave, with its default
 * inbox; refused once any account exists, so setup never makes a second. Answers the new account's id.
 *
 * @extends AccessCommand<RecordIdentity>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
final readonly class CreateFirstAccountCommand extends AccessCommand
{
    /**
     * The trusted work setup runs the command as, which may open the new account's inbox.
     */
    public const string WORK = 'first account';

    public function __construct(
        public string $name,
        public string $email,
        #[SensitiveParameter]
        public string $password,
    ) {}
}
