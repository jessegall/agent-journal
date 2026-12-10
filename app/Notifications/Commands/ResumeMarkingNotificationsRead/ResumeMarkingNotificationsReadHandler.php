<?php

declare(strict_types=1);

namespace App\Notifications\Commands\ResumeMarkingNotificationsRead;

use App\Bus\Contracts\CommandHandler;
use App\Notifications\Jobs\ContinueMarkingNotificationsRead;
use App\Notifications\Models\NotificationScope;
use App\Resolvers\Notifications\NotificationScopeResolver;
use App\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;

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
