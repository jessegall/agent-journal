<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Commands\RestoreFactoryResetOwner;

use App\Deprecated\Access\AccessCommand;
use App\Deprecated\Support\Data\RecordIdentity;
use SensitiveParameter;

/**
 * Brings back the owner's account a factory reset kept, under its own id and password hash, with its default inbox.
 * Only the console's installation:restore-reset-account runs it. Answers the account.
 *
 * @extends AccessCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class RestoreFactoryResetOwnerCommand extends AccessCommand
{
    /**
     * The trusted work the console runs the command as, which may open the account's inbox.
     */
    public const string WORK = 'factory reset restore';

    public function __construct(
        public string $userId,
        public string $name,
        public string $email,
        #[SensitiveParameter]
        public string $passwordHash,
        public string|null $verifiedAt = null,
    ) {}
}
