<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\ChatDomain;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Tests\Fixtures\QuestionFixtureBuilder;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner answers an agent's question in their chat.
 */
#[TestsRoute('POST', 'chat.reply-to-question')]
final class AnswerQuestionControllerReplyToQuestionPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->signedStart('Planner');
        $chats = $journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Planner');

        $question = $journal->fixtures(QuestionFixtureBuilder::class)->createQuestion(
            'Database',
            $chats->pairChatOf('Owner', 'Planner'),
            'Planner',
            'Owner',
        );

        $journal->actAs('Owner');

        return RouteCall::as(Caller::User)
            ->payload(['questionId' => $question->id, 'answer' => 'Postgres'])
            ->expects(AnswerQuestionCommand::class, ['questionId' => $question->id, 'answer' => 'Postgres']);
    }
}
