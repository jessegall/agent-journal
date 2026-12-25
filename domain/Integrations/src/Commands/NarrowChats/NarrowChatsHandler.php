<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\NarrowChats;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\NarrowChatsData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\ChatProject;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccountReader;
use Domain\Integrations\Support\ChatProjectReader;

#[Handles(NarrowChatsCommand::class)]
final readonly class NarrowChatsHandler extends CommandHandler
{
    public function __construct(private ChatAccountReader $chatAccounts, private ChatProjectReader $projects) {}

    /**
     * Puts the repository of its project on the list of each chat and opens that list alone; a chat where the account does
     * not open every repository stays as it is.
     */
    public function handle(
        IntegrationAccount $account,
        Actor $actor,
        NarrowChatsData $data,
    ): IntegrationAccount {
        $account->assertUsedBy($actor);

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

            $account->setIn($inboxId, ChatAccountAccess::Chosen);
        }

        return $account;
    }
}
