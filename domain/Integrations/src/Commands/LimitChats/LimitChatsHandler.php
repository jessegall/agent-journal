<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\LimitChats;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Integrations\Data\LimitChatsData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\ChatProject;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccountReader;
use Domain\Integrations\Support\ChatProjectReader;

#[Handles(LimitChatsCommand::class)]
final readonly class LimitChatsHandler extends CommandHandler
{
    private const int BATCH_LIMIT = 100;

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
        $ids = array_filter(
            array_unique($data->inboxIds),
            fn (string $id): bool => $this->chatAccounts->accessIn($id, $account)->is(ChatAccountAccess::All),
        );

        foreach (array_chunk($ids, self::BATCH_LIMIT) as $batch) {
            $projects = $this->projects->projectsOf($batch);

            foreach ($batch as $inboxId) {
                foreach (Option::fromArraysValue($projects, $inboxId) as $project) {
                    $given = ChatProject::create($inboxId, $project->id, $actor->actorId());

                    foreach ($project->repositoryAddress() as $address) {
                        $given->listRepository($address);
                    }
                }

                $account->limitIn($inboxId, $actor);
            }
        }

        return $account;
    }
}
