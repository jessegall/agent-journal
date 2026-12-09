<?php

declare(strict_types=1);

namespace App\Access\Commands\CreateFirstAccount;

use App\Access\AccessCommand;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\NeedsOneSnapshot;
use App\Support\Data\RecordIdentity;
use SensitiveParameter;

/**
 * The journal's setup makes its first account from the name, email and password the user gave, with its default
 * inbox; refused once any account exists, so setup never makes a second. Answers the new account's id.
 *
 * @extends AccessCommand<RecordIdentity>
 */
#[NeedsOneSnapshot]
#[HandledBy(CreateFirstAccountHandler::class)]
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
