<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Support\Data\RecordIdentity;
use Domain\Documents\Commands\AppendUpload\AppendUploadCommand;
use Domain\Documents\Commands\BeginUpload\BeginUploadCommand;
use Domain\Documents\Commands\CommitUpload\CommitUploadCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Mcp\Tools\CommitUploadTool;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * An agent commits its upload and is given the attachment.
 */
#[TestsMcpTool(CommitUploadTool::class)]
final class CommitUploadToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Writer');

        $upload = $journal->runAs(
            'Writer',
            new BeginUploadCommand(
                type: UploadType::DocumentBody,
                bytes: 5,
                digest: hash('sha256', 'notes'),
                projectId: TestProjectFactory::local()->id,
            ),
        )->get()->id;

        $journal->runAs('Writer', new AppendUploadCommand($upload, 0, 'notes', hash('sha256', 'notes')));

        return ToolCall::by($start)
            ->arguments(['upload_id' => $upload, 'request_key' => 'documents-1'])
            ->reply(CommitUploadCommand::class, new RecordIdentity('documents.text-upload', (string) Str::ulid()))
            ->expects(CommitUploadCommand::class, ['uploadId' => $upload]);
    }
}
