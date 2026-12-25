<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\NarrowOlderChats;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\NarrowOlderChatsData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\ChatProject;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccountReader;
use Domain\Integrations\Support\ChatProjectReader;

#[Handles(NarrowOlderChatsCommand::class)]
final readonly class NarrowOlderChatsHandler extends CommandHandler
{
    public function __construct(private ChatAccountReader $chatAccounts, private ChatProjectReader $projects) {}

    /**
     * Puts the repository of its project on the list of each chat and opens that list alone; a chat that is no older one
     * stays as it is.
     */
    public function handle(
        IntegrationAccount $account,
        Actor $actor,
        NarrowOlderChatsData $data,
    ): IntegrationAccount {
        $account->assertUsedBy($actor);

        $olderIds = $this->chatAccounts->widerIds($account);

        foreach (array_intersect($olderIds, $data->inboxIds) as $inboxId) {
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
