<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateRepositoryRequest;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Jobs\DockRepositoryRequest;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryRequest;
use Generator;

#[Handles(CreateRepositoryRequestCommand::class)]
final readonly class CreateRepositoryRequestHandler extends CommandHandler
{
    /**
     * Asks for it and shows that in the chat; nothing when it was asked for there before, whatever the answer was, and for
     * one a user took off the list.
     *
     * @param  CreateRepositoryRequestCommand  $command
     * @param  Actor  $actor
     * @param  IntegrationAccount  $account
     * @return Generator<mixed, DockRepositoryRequest, mixed, void>
     */
    public function handle(
        CreateRepositoryRequestCommand $command,
        Actor $actor,
        IntegrationAccount $account,
    ): Generator {
        $address = $command->repository->address();
        $isTakenOff = ChatRepository::query()->removedIn($command->inboxId)->namedLike($address)->exists();

        if ($isTakenOff || RepositoryRequest::wasMade($account, $command->inboxId, $address)) {
            return;
        }

        $request = RepositoryRequest::create($actor, $account, $command->inboxId, $command->repository);

        yield new DockRepositoryRequest($request->id);
    }
}
