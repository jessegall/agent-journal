<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AddChatRepository;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Commands\AnswerOpenedRepositories\AnswerOpenedRepositoriesCommand;
use Domain\Integrations\Data\AddChatRepositoryData;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryGrant;
use Generator;

#[Handles(AddChatRepositoryCommand::class)]
final readonly class AddChatRepositoryHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Puts it there, and gives it to the account when somebody else put it there before; refused in a chat the user may not
     * write in.
     *
     * @param  IntegrationAccount  $account
     * @param  Actor  $actor
     * @param  AddChatRepositoryData  $data
     * @return Generator<mixed, AnswerOpenedRepositoriesCommand, mixed, ChatRepository>
     */
    public function handle(
        IntegrationAccount $account,
        Actor $actor,
        AddChatRepositoryData $data,
    ): Generator {
        $server = $account->serverFor($actor);

        $isWriter = $this->inboxes->exists(InboxFilters::writableBy($actor)->only($data->inboxId));

        throw_unless($isWriter, IntegrationAccountRefused::notInChat());

        $line = $this->createdLine($data, $actor, $server);

        if ($line->actor_id !== $actor->actorId()) {
            RepositoryGrant::createForLine($account, $line);
        }

        yield new AnswerOpenedRepositoriesCommand($data->inboxId);

        return $line;
    }

    /**
     * The line for the repository or its whole owner.
     */
    private function createdLine(AddChatRepositoryData $data, Actor $actor, string $server): ChatRepository
    {
        if ($data->isWholeOwner) {
            return ChatRepository::createForOwner($data->inboxId, $actor->actorId(), $server, $data->repository);
        }

        return ChatRepository::create($data->inboxId, $actor->actorId(), $data->addressOn($server));
    }
}
