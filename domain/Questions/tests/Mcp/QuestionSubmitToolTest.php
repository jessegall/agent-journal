<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Mcp;

use Domain\Questions\Commands\SubmitQuestion\SubmitQuestionCommand;
use Domain\Questions\Enums\QuestionType;
use Domain\Questions\Mcp\Tools\QuestionSubmitTool;
use Domain\Questions\QuestionsDomain;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent asks the owner a choice in their shared inbox.
 */
#[TestsMcpTool(QuestionSubmitTool::class)]
final class QuestionSubmitToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(QuestionsDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Planner');
        $inbox = $journal->sharedInbox('Owner', 'Planner')->sharedInboxOf('Owner', 'Planner');

        return ToolCall::by($start)
            ->arguments([
                'inbox_id' => $inbox->id,
                'target_type' => 'user',
                'target_id' => $journal->ownerUser()->id,
                'text' => 'Which database?',
                'type' => 'choice',
                'options' => ['Postgres', 'SQLite'],
                'request_key' => 'write-1',
            ])
            ->reply(SubmitQuestionCommand::class, Str::ulid())
            ->expects(SubmitQuestionCommand::class, [
                'inboxId' => $inbox->id,
                'text' => 'Which database?',
                'type' => QuestionType::Choice,
                'options' => ['Postgres', 'SQLite'],
            ]);
    }
}
