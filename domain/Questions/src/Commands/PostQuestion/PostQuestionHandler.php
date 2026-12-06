<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\PostQuestion;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorRepository;
use App\Actors\Contracts\RecipientActor;
use App\Bus\Attributes\AtomicChildren;
use App\Messages\Exceptions\InboxUnavailable;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Questions\Commands\NotifyQuestionTarget\NotifyQuestionTargetCommand;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Enums\QuestionType;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Question;
use Generator;

/**
 * The sender and the target are both attached to the inbox, the target can answer questions, and the options fit the
 * question's type; the target is notified in the same transaction.
 */
#[AtomicChildren('The notice to the target must agree with the question.')]
final readonly class PostQuestionHandler extends QuestionCommandHandler
{
    public function __construct(
        private ActorRepository $actors,
        #[Resolver]
        private InboxMemberResolver $inboxMemberResolver,
    ) {}

    /**
     * @return Generator<int, NotifyQuestionTargetCommand, null, string>
     *
     * @throws InboxUnavailable
     * @throws QuestionRefused
     */
    public function handle(PostQuestionCommand $command): Generator
    {
        $sender = $command->dispatchedBy();

        $this->assertParticipants($command, $sender);

        $options = $this->optionsFor($command);

        $questionId = Question::create(
            $command->owner(),
            $command->inboxId,
            $sender,
            $command->target,
            $command->text,
            $command->type,
            $options,
        )->getKey();

        yield new NotifyQuestionTargetCommand($questionId);

        return $questionId;
    }

    private function assertParticipants(PostQuestionCommand $command, ActorReference $sender): void
    {
        if (! $this->inboxMemberResolver->isAttached($command->inboxId, $sender)->resolve()) {
            throw InboxUnavailable::forActor($command->inboxId);
        }

        if (! $this->actors->get($command->target) instanceof RecipientActor) {
            throw QuestionRefused::targetCannotAnswer($command->target);
        }

        if (! $this->inboxMemberResolver->isAttached($command->inboxId, $command->target)->resolve()) {
            throw QuestionRefused::targetNotInInbox($command->target);
        }
    }

    /** @return list<string> */
    private function optionsFor(PostQuestionCommand $command): array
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
