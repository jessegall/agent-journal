<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartSubjectChat;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Data\CreateChatMessageData;
use Domain\Profiles\Data\CreateProfileData;

/**
 * Starts a chat about a record with its first message, with an agent on a hidden profile.
 */
#[Atomic]
final readonly class StartSubjectChatCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Account::class)]
        public string $accountId,
        public RecordReference $subject,
        public string $profileKey,
        public CreateProfileData $profile,
        public CreateChatData $chat,
        public CreateChatMessageData $message,
    ) {}
}
