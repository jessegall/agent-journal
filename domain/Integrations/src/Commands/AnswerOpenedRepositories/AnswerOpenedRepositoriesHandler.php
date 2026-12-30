<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AnswerOpenedRepositories;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Jobs\NotifyUserOfRepositoryAnswer;
use Domain\Integrations\Jobs\WriteRepositoryAnswers;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Support\ChatAccountReader;
use Generator;
use Illuminate\Database\Eloquent;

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
        $waiting = RepositoryRequest::query()->forChat($command->inboxId)->waiting()->inPartsById()->collect();

        if ($waiting->isEmpty()) {
            return;
        }

        $requests = new Eloquent\Collection($waiting->all())->load('account');
        $accounts = $requests->map(static fn (RepositoryRequest $request): IntegrationAccount => $request->account);
        $open = $this->chatAccounts->openIn($command->inboxId, $accounts->unique('id')->values());
        $idsByUser = [];

        foreach (RepositoryRequest::allowOpened($requests->toBase(), $open) as $request) {
            if ($request->isWaiting()) {
                continue;
            }

            $idsByUser[$request->account->owner_actor_id][] = $request->id;

            if ($request->is_for_others) {
                yield new NotifyUserOfRepositoryAnswer($request->id);
            }
        }

        foreach ($idsByUser as $userId => $answeredIds) {
            foreach (array_chunk($answeredIds, self::REQUESTS_IN_ONE_MESSAGE) as $requestIds) {
                yield new WriteRepositoryAnswers($command->inboxId, $userId, $requestIds);
            }
        }
    }
}
