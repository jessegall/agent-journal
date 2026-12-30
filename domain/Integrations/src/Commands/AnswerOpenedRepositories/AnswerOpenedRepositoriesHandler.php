<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AnswerOpenedRepositories;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Integrations\Enums\RepositoryAnswer;
use Domain\Integrations\Jobs\NotifyUserOfRepositoryAnswer;
use Domain\Integrations\Jobs\WriteRepositoryAnswers;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Support\ChatAccountReader;
use Generator;

#[Handles(AnswerOpenedRepositoriesCommand::class)]
final readonly class AnswerOpenedRepositoriesHandler extends CommandHandler
{
    /**
     * How many requests are answered in one message, so its words stay within what a message holds.
     */
    private const int REQUESTS_IN_ONE_MESSAGE = 100;

    public function __construct(private ChatAccountReader $chatAccounts) {}

    /**
     * Answers each repository the chat allows by now, and writes the outcome in the chat once nothing waits any more.
     *
     * @param  AnswerOpenedRepositoriesCommand  $command
     * @return Generator<mixed, NotifyUserOfRepositoryAnswer|WriteRepositoryAnswers>
     */
    public function handle(AnswerOpenedRepositoriesCommand $command): Generator
    {
        $requests = RepositoryRequest::query()->forChat($command->inboxId)->waiting()->with('account')->inPartsById();
        $answeredIds = [];

        foreach ($requests as $request) {
            foreach ($request->waitingRepositories() as $repository) {
                $address = $repository->address();

                if ($this->chatAccounts->opensIn([$command->inboxId], $request->account, $address)) {
                    $request->answer(RepositoryAnswer::OneChat, new Some($address));
                }
            }

            if ($request->isWaiting()) {
                continue;
            }

            $answeredIds[] = $request->id;

            if ($request->is_for_others) {
                yield new NotifyUserOfRepositoryAnswer($request->id);
            }
        }

        foreach (array_chunk($answeredIds, self::REQUESTS_IN_ONE_MESSAGE) as $requestIds) {
            yield new WriteRepositoryAnswers($requestIds);
        }
    }
}
