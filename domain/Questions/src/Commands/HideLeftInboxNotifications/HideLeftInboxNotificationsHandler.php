<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\HideLeftInboxNotifications;

use App\Notifications\Contracts\NotificationService as NotificationServiceContract;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\InboxScope;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Dtos\QuestionNotificationKey;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionKeysResolver;
use Domain\Questions\Resolvers\QuestionResolver;
use Domain\Questions\Resolvers\Scopes\QuestionRecipientScope;
use Illuminate\Database\Eloquent\Builder;

// ----------[ Resolver Scopes ]----------

#[Scoped(Question::class, [new InboxScope(), new QuestionRecipientScope('recipient')])]
final readonly class HideLeftInboxNotificationsHandler extends QuestionCommandHandler
{
    /**
     * @param  QuestionResolver<Builder>  $questions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(QuestionKeysResolver::class)]
        private QuestionResolver $questions,

        // ----------[ Dependencies ]----------

        private NotificationServiceContract $notifications,

    ) {}

    public function handle(HideLeftInboxNotificationsCommand $command): int
    {
        $recipient = $command->recipient;

        $questions = $this->questions->resolve();

        return $this->notifications->cancelTargets(
            QuestionNotificationKey::target(),
            $questions,
            $recipient,
            HideLeftInboxNotificationsCommand::BATCH,
        );
    }
}
