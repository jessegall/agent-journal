<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The owner asks an agent for feedback on a document in their pair chat.
 */
#[TestsRoute('POST', 'documents.request-feedback')]
final class RequestDocumentFeedbackPageControllerRequestFeedbackPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        return $this->requestFeedback($journal, [], '');
    }

    public function test_feedback_on_lines_names_the_lines_in_the_message(): void
    {
        $this->assertReachedAndDispatchesItsCommands(
            $this->requestFeedback($this->journal, ['first_line' => 2, 'last_line' => 3], 'lines 2-3 of '),
        );
    }

    /**
     * @param  array<string, int>  $lines
     * @param  string  $section  the part of the document asked about, written before its name
     */
    private function requestFeedback(TestJournal $journal, array $lines, string $section): RouteCall
    {
        $journal->owner();

        $document = $journal->run(
            new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjectFactory::local()->id),
        )->get();

        $journal->idleAgent('Reviewer');

        return RouteCall::as(Caller::User)
            ->parameters(['document' => $document->number])
            ->payload(['agent' => $journal->agentCalled('Reviewer')->id, ...$lines])
            ->reply(StartChatCommand::class, strtolower((string) Str::ulid()))
            ->expects(StartChatCommand::class, [
                'title' => null,
                'firstMessage' => "Please give me feedback on {$section}doc {$document->number}.",
            ]);
    }
}
