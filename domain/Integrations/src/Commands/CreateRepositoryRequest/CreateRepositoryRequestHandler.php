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
        $asked = RepositoryRequest::query()->forAccount($account->id)->forChat($command->inboxId)->get();
        $address = $command->repository->address();

        if ($asked->contains(static fn (RepositoryRequest $request): bool => $request->includes($address))) {
            return;
        }

        $isTakenOff = ChatRepository::query()->takenOffIn($command->inboxId)->named($address)->exists();

        if ($isTakenOff) {
            return;
        }

        $request = RepositoryRequest::create($actor, $account, $command->inboxId, $command->repository);

        yield new DockRepositoryRequest($request->id);
    }
}
