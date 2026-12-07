<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\SubmitQuestion;

use App\Actors\Contracts\ActorRepository;
use App\Actors\Contracts\RecipientActor;
use App\Bus\Attributes\Atomic;
use App\Inboxes\Models\Inbox;
use App\Messages\Exceptions\InboxUnavailable;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use Domain\Questions\Commands\DeliverQuestion\DeliverQuestionCommand;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Enums\QuestionType;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Question;
use Generator;

// ----------[ Attributes ]----------

#[Atomic]

/**
 * The sender and the target are both attached to the inbox, the target can answer questions, and the options fit the
 * question's type; the target is notified in the same transaction.
 */
final readonly class SubmitQuestionHandler extends QuestionCommandHandler
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Load('activeMembers')]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private ActorRepository $actors,

    ) {}

    /**
     * @return Generator<int, DeliverQuestionCommand, null, Question>
     *
     * @throws InboxUnavailable
     * @throws QuestionRefused
     */
    public function handle(SubmitQuestionCommand $command): Generator
    {
        $sender = $command->actor();

        $this->assertParticipants($command);

        $options = $this->optionsFor($command);

        $question = Question::create(
            $command->owner(),
            $command->inboxId,
            $sender,
            $command->target,
            $command->text,
            $command->type,
            $options,
        );

        yield new DeliverQuestionCommand($question->id);

        return $question;
    }

    private function assertParticipants(SubmitQuestionCommand $command): void
    {
        $inbox = $this->inbox->resolve();

        if (! $inbox->hasActiveMember($command->actor())) {
            throw InboxUnavailable::forActor($command->inboxId);
        }

        if (! $this->actors->get($command->target) instanceof RecipientActor) {
            throw QuestionRefused::targetCannotAnswer($command->target);
        }

        if (! $inbox->hasActiveMember($command->target)) {
            throw QuestionRefused::targetNotInInbox($command->target);
        }
    }

    /** @return list<string> */
    private function optionsFor(SubmitQuestionCommand $command): array
    {
        $options = array_map(trim(...), $command->options);

        if ($command->type === QuestionType::Open && $options !== []) {
            throw QuestionRefused::openTakesNoOptions();
        }

        $optionCount = count($options);
        $uniqueOptions = array_unique($options);

        $isEveryOptionUsable = $optionCount >= 2
            && count($uniqueOptions) === $optionCount
            && ! in_array('', $options, true);

        if ($command->type === QuestionType::Choice && ! $isEveryOptionUsable) {
            throw QuestionRefused::choiceNeedsOptions();
        }

        return $options;
    }
}
