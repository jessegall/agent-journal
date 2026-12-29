<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\SetChatAccount;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Commands\AnswerOpenedRepositories\AnswerOpenedRepositoriesCommand;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryGrant;
use Generator;

#[Handles(SetChatAccountCommand::class)]
final readonly class SetChatAccountHandler extends CommandHandler
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Sets it, and gives the account what others put on the list of the chat when it opens that list; refused in a chat the
     * user may not write in.
     *
     * @param  IntegrationAccount  $account
     * @param  Actor  $actor
     * @param  SetChatAccountData  $data
     * @return Generator<mixed, AnswerOpenedRepositoriesCommand, mixed, ChatAccount>
     */
    public function handle(
        IntegrationAccount $account,
        Actor $actor,
        SetChatAccountData $data,
    ): Generator {
        $account->assertUsedBy($actor);

        $isWriter = $this->inboxes->exists(InboxFilters::writableBy($actor)->only($data->inboxId));

        throw_unless($isWriter, IntegrationAccountRefused::notInChat());

        if ($data->access->is(ChatAccountAccess::Chosen)) {
            $lines = ChatRepository::query()->listedIn($data->inboxId)->addedByOthers($account->owner_actor_id)->get();

            $lines->each(static fn (ChatRepository $line): RepositoryGrant => RepositoryGrant::createForLine(
                $account,
                $line,
            ));
        }

        $set = $account->setIn($data->inboxId, $data->access);

        yield new AnswerOpenedRepositoriesCommand($data->inboxId);

        return $set;
    }
}
