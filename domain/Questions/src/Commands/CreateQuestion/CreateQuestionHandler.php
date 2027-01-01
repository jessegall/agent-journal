<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\CreateQuestion;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\CurrentRun;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Dto\QuestionOrigin;
use Domain\Questions\Jobs\DockCreatedQuestion;
use Domain\Questions\Models\Question;
use Domain\Questions\Support\ShowableThings;
use Generator;

#[Handles(CreateQuestionCommand::class)]
final readonly class CreateQuestionHandler extends CommandHandler
{
    public function __construct(
        private CurrentRun $run,
        private UserChats $chats,
        private AgentsApi $agents,
        private ShowableThings $things,
    ) {}

    /**
     * Creates the question with the next number and shows it in the chat it was put in, or for a child agent in the
     * chat of the user its work began in.
     */
    public function handle(Actor $actor, CreateQuestionData $data): Generator
    {
        $asked = new QuestionOrigin($this->run->subject());
        $askedInboxId = $asked->inboxId();

        $shownInboxId = $this->chats->shownFor($actor->actorId(), $askedInboxId)
            ->filterNot(static fn (string $inboxId): bool => $askedInboxId->isSameAs(new Some($inboxId)));

        $parentActorId = $this->agents->findFirst(AgentFilters::parentOf($actor->actorId()))
            ->map(static fn (AgentContract $parent): string => $parent->actorId);

        $origin = new QuestionOrigin($asked->runSubject, $shownInboxId, $parentActorId);
        $shows = $this->things->of($data->shows, $actor);
        $question = Question::create($actor, $origin, $data, $shows);

        foreach ($this->run->origin() as $source) {
            yield new DockCreatedQuestion($question->id, $source);
        }

        return $question;
    }
}
