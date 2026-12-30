<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AnswerRepositoryRequest;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\Some;
use Domain\Integrations\Data\AnswerRepositoryRequestData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\RepositoryAnswer;
use Domain\Integrations\Jobs\NotifyUserOfRepositoryAnswer;
use Domain\Integrations\Jobs\WriteRepositoryAnswers;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\RepositoryGrant;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Support\ChatAccountReader;
use Generator;

#[Handles(AnswerRepositoryRequestCommand::class)]
final readonly class AnswerRepositoryRequestHandler extends CommandHandler
{
    public function __construct(private ChatAccountReader $chatAccounts) {}

    /**
     * Opens each repository that was allowed, and writes the outcome in the chat once nothing waits any more.
     *
     * @param  RepositoryRequest  $request
     * @param  Actor  $actor
     * @param  AnswerRepositoryRequestData  $data
     * @return Generator<mixed, NotifyUserOfRepositoryAnswer|WriteRepositoryAnswers, mixed, RepositoryRequest>
     */
    public function handle(RepositoryRequest $request, Actor $actor, AnswerRepositoryRequestData $data): Generator
    {
        $only = RepositoryAddress::typed($data->repository);

        foreach ($request->answer($data->answer, $only) as $address) {
            $this->open($request, $actor, $address, $data->answer);
        }

        if (! $request->isWaiting()) {
            yield new WriteRepositoryAnswers($request->inbox_id, $request->account->owner_actor_id, [$request->id]);
        }

        if (! $request->isWaiting() && $request->is_for_others) {
            yield new NotifyUserOfRepositoryAnswer($request->id);
        }

        return $request;
    }

    /**
     * Opens the repository as far as the answer says: on the list of the chat, and given with the account when somebody
     * else put it there. An account that was off in the chat is on for its list then.
     */
    private function open(
        RepositoryRequest $request,
        Actor $actor,
        RepositoryAddress $address,
        RepositoryAnswer $answer,
    ): void {
        if ($answer->isNotOneOf(RepositoryAnswer::OneChat, RepositoryAnswer::EveryChat)) {
            return;
        }

        $line = ChatRepository::create($request->inbox_id, $actor->actorId(), $address);

        $isForEveryChat = $answer->is(RepositoryAnswer::EveryChat);

        if ($isForEveryChat) {
            RepositoryGrant::create($request->account, $address);
        } elseif ($line->actor_id !== $request->account->owner_actor_id) {
            RepositoryGrant::create($request->account, $address, new Some($request->inbox_id));
        }

        if (! $this->chatAccounts->opensIn([$request->inbox_id], $request->account, $address)) {
            $request->account->setIn($request->inbox_id, ChatAccountAccess::Chosen);
        }
    }
}
