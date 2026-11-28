<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Routes;

use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Comments\CommentsDomain;
use Illuminate\Support\Str;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner notifies an agent, in their chat, about a comment on lines of a file: one start opens it and sends.
 */
#[TestsRoute('POST', 'comments.file-notify')]
final class FileMessagePostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(CommentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->idleAgent('Builder');

        return RouteCall::as(Caller::User)
            ->payload([
                'agent' => $journal->agentCalled('Builder')->id,
                'path' => 'app/Kernel.php',
                'first_line' => 1,
                'last_line' => 2,
                'comment' => 'Why is this here?',
            ])
            ->reply(StartChatCommand::class, strtolower((string) Str::ulid()))
            ->expects(StartChatCommand::class, [
                'title' => null,
                'firstMessage' => 'About app/Kernel.php, lines 1 to 2: Why is this here?',
            ]);
    }
}
