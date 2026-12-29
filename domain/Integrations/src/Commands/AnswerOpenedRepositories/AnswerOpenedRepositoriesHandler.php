<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AnswerOpenedRepositories;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Integrations\Enums\RepositoryAnswer;
use Domain\Integrations\Jobs\NotifyUserOfRepositoryAnswer;
use Domain\Integrations\Jobs\WriteRepositoryAnswer;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Support\ChatAccountReader;
use Generator;

#[Handles(AnswerOpenedRepositoriesCommand::class)]
final readonly class AnswerOpenedRepositoriesHandler extends CommandHandler
{
    public function __construct(private ChatAccountReader $chatAccounts) {}

    /**
     * Answers each repository the chat allows by now, and writes the outcome in the chat once nothing waits any more.
     *
     * @param  AnswerOpenedRepositoriesCommand  $command
     * @return Generator<mixed, NotifyUserOfRepositoryAnswer|WriteRepositoryAnswer>
     */
    public function handle(AnswerOpenedRepositoriesCommand $command): Generator
    {
        $requests = RepositoryRequest::query()->forChat($command->inboxId)->waiting()->with('account')->inPartsById();

        foreach ($requests as $request) {
            foreach ($request->waitingRepositories() as $repository) {
                $address = $repository->address();

                if ($this->chatAccounts->opensIn([$command->inboxId], $request->account, $address)) {
                    $request->answer(RepositoryAnswer::OneChat, new Some($address));
                }
            }

            if (! $request->isWaiting()) {
                yield new WriteRepositoryAnswer($request->id);
                yield new NotifyUserOfRepositoryAnswer($request->id);
            }
        }
    }
}
