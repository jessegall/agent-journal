<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\AskQuestion;

use App\Actors\ActorReference;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use App\Messages\Policies\MessagePolicy;
use App\Projects\Contracts\ProjectCommand;
use App\Projects\Dtos\ProjectOwner;
use Domain\Questions\Enums\QuestionType;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * Asks an actor attached to the inbox a question of the asker's project, open or a choice between options; returns
 * the question's id.
 *
 * The sender and target memberships and the target's ability to answer are read without row locks.
 *
 * @extends Command<string>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[Authorize(MessagePolicy::class, AccessType::Create)]
final readonly class AskQuestionCommand extends Command implements ProjectCommand
{
    /**
     * @param  list<string>  $options
     */
    public function __construct(
        public string $inboxId,
        public ActorReference $target,
        #[Required]
        public string $text,
        public QuestionType $type,
        public string $projectId,
        public array $options = [],
    ) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::ofProject($this->projectId);
    }
}
