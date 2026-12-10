<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use Domain\Documents\Commands\BeginUpload\BeginUploadCommand;
use Domain\Documents\Commands\CommitUpload\CommitUploadCommand;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\Commands\DiscardUpload\DiscardUploadCommand;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Exceptions\UploadExpired;
use Domain\Documents\Exceptions\UploadIncomplete;
use Domain\Documents\Exceptions\UploadLimitReached;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Support\DocumentSource;
use Domain\Documents\Support\ReportSource;
use Domain\Documents\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TestProjectFactory;

#[TestsCommand(DiscardUploadCommand::class)]
final class DiscardUploadTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'text_upload_chunks',
        'text_uploads',
        'links',
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'shell_receipts',
    ];

    public function test_the_limit_and_incomplete_recovery_are_private_to_each_session(): void
    {
        $author = $this->journal->signedStart('Test agent');
        $other = $this->journal->signedStart('Test agent 2');
        $author->startRequest($this->app);

        $ids = [
            $this->begin('a'),
            $this->begin('b'),
            $this->begin('c'),
            $this->begin('d'),
        ];

        $bus = $this->app->make(CommandBus::class);

        $this->assertThrows(fn () => $this->begin('e'), UploadLimitReached::class);
        $this->assertThrows(fn () => $bus->run(new CommitUploadCommand($ids[0])), UploadIncomplete::class);
        $this->assertThrows(fn () => $this->consume($ids[0], UploadType::DocumentBody), UploadIncomplete::class);

        $other->startRequest($this->app);
        $textUpload = TextUpload::query()->whereKey($ids[0])->exists();
        $this->assertFalse($textUpload);
        $this->begin('e');
        $this->assertThrows(fn () => $bus->run(new DiscardUploadCommand($ids[0])), UploadExpired::class);

        $author->startRequest($this->app);
        $bus->run(new DiscardUploadCommand($ids[0]));
        $this->begin('f');
    }

    private function begin(string $text): string
    {
        return $this->app->make(CommandBus::class)->run(
            new BeginUploadCommand(
                type: UploadType::DocumentBody,
                bytes: strlen($text),
                digest: hash('sha256', $text),
                projectId: TestProjectFactory::local()->id,
            ),
        )->get()->id;
    }

    /**
     * The text an upload hands over when a command files it as its declared type: a document's body or a report's.
     */
    private function consume(string $id, UploadType $type): string
    {
        $bus = $this->app->make(CommandBus::class);
        $projectId = TestProjectFactory::local()->id;

        if ($type === UploadType::ReportBody) {
            $created = $bus->run(
                new CreateReportCommand(title: 'Findings', abstract: 'What was found', body: null, projectId: $projectId, relatedRecords: [], uploadId: $id),
            )->get();

            return $this->app->make(ReportSource::class)->show($created->number)->body;
        }

        $created = $bus->run(new CreateDocumentCommand('Design', 'What we build', null, $projectId, [], $id))->get();

        return $this->app->make(DocumentSource::class)->show($created->number)->body;
    }
}
