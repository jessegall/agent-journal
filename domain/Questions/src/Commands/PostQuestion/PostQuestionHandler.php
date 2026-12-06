<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\PostQuestion;

use App\Actors\Contracts\ActorRepository;
use App\Actors\Contracts\RecipientActor;
use App\Bus\Attributes\AtomicChildren;
use App\Inboxes\Models\InboxMember;
use App\Messages\Exceptions\InboxUnavailable;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\ActorScope;
use App\Support\Resolver\Scopes\AuthenticatedActor;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\InboxScope;
use Domain\Questions\Commands\NotifyQuestionTarget\NotifyQuestionTargetCommand;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Enums\QuestionType;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Question;
use Generator;
use PhpOption\Option;

/**
 * The sender and the target are both attached to the inbox, the target can answer questions, and the options fit the
 * question's type; the target is notified in the same transaction.
 */
// ----------[ Resolver Scopes ]----------

#[Scoped(InboxMember::class, [
    AuthenticatedActor::class,
    new InboxScope(new EntryValue('command.inboxId')),
])]

// ----------[ Attributes ]----------

#[AtomicChildren('The notice to the target must agree with the question.')]
final readonly class PostQuestionHandler extends QuestionCommandHandler
{
    /**
     * @param  InboxMemberResolver<Option<InboxMember>>  $senderMembership
     * @param  InboxMemberResolver<Option<InboxMember>>  $targetMembership
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::OPTION)]
        private InboxMemberResolver $senderMembership,

        #[ResolvesAs(ModelResolver::OPTION)]
        #[Scoped([new ActorScope(new EntryValue('command.target')), new InboxScope(new EntryValue('command.inboxId'))])]
        private InboxMemberResolver $targetMembership,

        // ----------[ Dependencies ]----------

        private ActorRepository $actors,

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

        $this->assertParticipants($command);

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

    private function assertParticipants(PostQuestionCommand $command): void
    {
        if (! $this->senderMembership->active()->exists()) {
            throw InboxUnavailable::forActor($command->inboxId);
        }

        if (! $this->actors->get($command->target) instanceof RecipientActor) {
            throw QuestionRefused::targetCannotAnswer($command->target);
        }

        if (! $this->targetMembership->active()->exists()) {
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
