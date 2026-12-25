<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\LimitChats;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\LimitChatsData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\ChatProject;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccountReader;
use Domain\Integrations\Support\ChatProjectReader;

#[Handles(LimitChatsCommand::class)]
final readonly class LimitChatsHandler extends CommandHandler
{
    public function __construct(private ChatAccountReader $chatAccounts, private ChatProjectReader $projects) {}

    /**
     * Puts the repository of its project on the list of each chat and opens that list alone; a chat where the account does
     * not open every repository stays as it is.
     */
    public function handle(
        IntegrationAccount $account,
        Actor $actor,
        LimitChatsData $data,
    ): IntegrationAccount {
        foreach ($data->inboxIds as $inboxId) {
            if ($this->chatAccounts->accessIn($inboxId, $account)->isNot(ChatAccountAccess::All)) {
                continue;
            }

            foreach ($this->projects->projectOf($inboxId) as $project) {
                $given = ChatProject::create($inboxId, $project->id, $actor->actorId());

                foreach ($project->repositoryAddress() as $address) {
                    $given->listRepository($address);
                }
            }

            $account->limitIn($inboxId, $actor);
        }

        return $account;
    }
}
