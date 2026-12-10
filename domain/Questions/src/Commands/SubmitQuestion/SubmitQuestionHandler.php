<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\SubmitQuestion;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorSource;
use App\Actors\Contracts\RecipientActor;
use App\Bus\Attributes\Atomic;
use App\Inboxes\Models\Inbox;
use App\Messages\Exceptions\InboxUnavailable;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Load;
use Domain\Questions\Commands\DeliverQuestion\DeliverQuestionCommand;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Enums\QuestionType;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Question;
use Generator;

/**
 * @deprecated
 */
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

        #[Load('activeMembers')]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private ActorSource $actors,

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
        $inbox = $this->inbox->byId($command->inboxId)->resolve();
        $target = $command->target;

        if (! $this->canReceiveAnswerRequest($target)) {
            throw QuestionRefused::targetCannotAnswer($target);
        }

        if (! $inbox->hasActiveMember($target)) {
            throw QuestionRefused::targetNotInInbox($target);
        }
    }

    /**
     * @return list<string>
     */
    private function optionsFor(SubmitQuestionCommand $command): array
    {
        $type = $command->type;
        $options = array_map(trim(...), $command->options);

        if ($this->hasUnexpectedOptions($type, $options)) {
            throw QuestionRefused::openTakesNoOptions();
        }

        if (! $this->hasRequiredOptions($type, $options)) {
            throw QuestionRefused::choiceNeedsOptions();
        }

        return $options;
    }

    private function canReceiveAnswerRequest(ActorReference $recipient): bool
    {
        return $this->actors->get($recipient) instanceof RecipientActor;
    }

    /**
     * @param  list<string>  $options
     */
    private function hasUnexpectedOptions(QuestionType $type, array $options): bool
    {
        return $type === QuestionType::Open && $options !== [];
    }

    /**
     * @param  list<string>  $options
     */
    private function hasRequiredOptions(QuestionType $type, array $options): bool
    {
        $optionCount = count($options);
        $uniqueOptions = array_unique($options);

        $isEveryOptionUsable = $optionCount >= 2
            && count($uniqueOptions) === $optionCount
            && ! in_array('', $options, true);

        return $type !== QuestionType::Choice || $isEveryOptionUsable;
    }
}
