<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\SubmitQuestion;

use App\Actors\ActorReference;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\NeedsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Inboxes\Policies\InboxPolicy;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectTarget;
use App\Support\Data\RecordIdentity;
use Domain\Questions\Enums\QuestionType;
use Domain\Questions\QuestionCommand;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * Asks an actor attached to the inbox a question of the asker's project, open or a choice between options; returns the
 * question's id. The sender and target memberships and the target's ability to answer are read without row locks.
 *
 * @extends QuestionCommand<RecordIdentity>
 */
#[NeedsOneSnapshot]
#[RetainedActorRequestKey]
#[HandledBy(SubmitQuestionHandler::class)]
#[Authorize(InboxPolicy::class, AccessType::SendMessages)]
final readonly class SubmitQuestionCommand extends QuestionCommand implements ProjectTarget
{
    /**
     * @param  list<string>  $options
     */
    public function __construct(
        public string $inboxId,
        public string $projectId,
        public ActorReference $target,
        public QuestionType $type,
        #[Required]
        public string $text,
        public array $options = [],
    ) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
