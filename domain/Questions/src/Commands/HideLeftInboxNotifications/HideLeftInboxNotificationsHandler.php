<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\HideLeftInboxNotifications;

use App\Bus\Attributes\Atomic;
use App\Bus\Attributes\RunContext;
use App\Bus\Child;
use App\Bus\Enums\CommandEntry;
use App\Models\Support\JournalBuilder;
use App\Notifications\Commands\HideNotificationReceipts\HideNotificationReceiptsCommand;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\InboxScope;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Dtos\QuestionNotificationKey;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionResolver;
use Generator;
use Illuminate\Database\Eloquent\Model;

// ----------[ Scopes ]----------

#[Scoped(Question::class, new InboxScope())]

// ----------[ Attributes ]----------

#[Atomic]
#[RunContext(CommandEntry::Application, 'left inbox')]

final readonly class HideLeftInboxNotificationsHandler extends QuestionCommandHandler
{
    /**
     * @param  QuestionResolver<JournalBuilder<covariant Model>>  $question
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::KEY_QUERY), Scoped(QuestionResolver::TARGETED_TO)]
        private QuestionResolver $question,

    ) {}

    /**
     * @return Generator<int, HideNotificationReceiptsCommand, mixed, int>
     */
    public function handle(HideLeftInboxNotificationsCommand $command): Generator
    {
        $questionIds = $this->question->resolve()->pluck('id')->all();

        return yield from Child::result(new HideNotificationReceiptsCommand(
            recipient: $command->recipient,
            targetType: QuestionNotificationKey::target(),
            targetIds: $questionIds,
            limit: HideLeftInboxNotificationsCommand::BATCH,
        ));
    }
}
