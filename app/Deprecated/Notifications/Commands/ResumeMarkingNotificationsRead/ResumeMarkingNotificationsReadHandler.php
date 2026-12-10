<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Commands\ResumeMarkingNotificationsRead;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Notifications\Jobs\ContinueMarkingNotificationsRead;
use App\Deprecated\Notifications\Models\NotificationScope;
use App\Deprecated\Resolvers\Notifications\NotificationScopeResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;
use App\Deprecated\Notifications\Commands\ResumeMarkingNotificationsRead\ResumeMarkingNotificationsReadCommand;

/**
 * Reads the scopes whose Mark all waits and queues each one's next batch.
 *
 * @deprecated
 */
final readonly class ResumeMarkingNotificationsReadHandler implements CommandHandler
{
    /**
     * @param  NotificationScopeResolver<Collection<int, NotificationScope>>  $scopes
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private NotificationScopeResolver $scopes,

    ) {}

    /**
     * @return Generator<int, ContinueMarkingNotificationsRead, mixed, void>
     */
    public function handle(ResumeMarkingNotificationsReadCommand $command): Generator
    {
        foreach ($this->scopes->pendingMarkAll()->resolve() as $scope) {
            yield new ContinueMarkingNotificationsRead($scope->id);
        }
    }
}
