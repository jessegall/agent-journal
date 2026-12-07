<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\HideLeftInboxNotifications;

use App\Bus\Attributes\RunContext;
use App\Bus\Enums\CommandEntry;
use App\Notifications\Contracts\NotificationService as NotificationServiceContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\InboxScope;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Dtos\QuestionNotificationKey;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionResolver;
use Illuminate\Database\Eloquent\Model;

// ----------[ Scopes ]----------

#[Scoped(Question::class, [new InboxScope(), new PredicateScope('targetedTo', new Bind('recipient'))])]

// ----------[ Attributes ]----------

#[RunContext(CommandEntry::EngineCleanup, 'left inbox')]

final readonly class HideLeftInboxNotificationsHandler extends QuestionCommandHandler
{
    /**
     * @param  QuestionResolver<JournalBuilder<covariant Model>>  $question
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::KEY_QUERY)]
        private QuestionResolver $question,

        // ----------[ Dependencies ]----------

        private NotificationServiceContract $notifications,

    ) {}

    public function handle(HideLeftInboxNotificationsCommand $command): int
    {
        $recipient = $command->recipient;

        $questions = $this->question->resolve();

        return $this->notifications->cancelTargets(
            QuestionNotificationKey::target(),
            $questions,
            $recipient,
            HideLeftInboxNotificationsCommand::BATCH,
        );
    }
}
