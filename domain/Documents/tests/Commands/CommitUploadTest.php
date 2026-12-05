<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandTransaction;
use App\Projects\Dtos\ProjectOwner;
use Domain\Documents\Commands\AppendUpload\AppendUploadCommand;
use Domain\Documents\Commands\BeginUpload\BeginUploadCommand;
use Domain\Documents\Commands\CommitUpload\CommitUploadCommand;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Exceptions\UploadChunkConflict;
use Domain\Documents\Exceptions\UploadExpired;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Models\TextUploadChunk;
use Domain\Documents\Support\UploadStore;
use Domain\Documents\Tests\TestCase;
use Illuminate\Database\DatabaseManager;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestProjects;

#[TestsCommand(CommitUploadCommand::class)]
final class CommitUploadTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = [
        'text_upload_chunks',
        'text_uploads',
        'projects',
        'links',
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'shell_receipts',
    ];

    public function test_a_large_upload_seals_and_is_consumed_once_as_its_declared_type(): void
    {
        $this->journal->signedStart('Test agent')->startRequest($this->app);
        $piece = str_repeat('a', TextUpload::CHUNK_BYTES);
        $text = str_repeat($piece, 32);
        $id = $this->begin($text);
        $bus = $this->app->make(CommandBus::class);

        $chunkDigest = hash('sha256', $piece);

        for ($index = 0; $index < 32; $index++) {
            $bus->run(new AppendUploadCommand($id, $index, $piece, $chunkDigest));
        }

        $bus->run(new AppendUploadCommand($id, 0, $piece, $chunkDigest));
        $textUploadChunk = TextUploadChunk::query()->count();
        $this->assertSame(32, $textUploadChunk);

        $this->assertThrows(
            fn () => $bus->run(new AppendUploadCommand($id, 0, 'different', hash('sha256', 'different'))),
            UploadChunkConflict::class,
        );

        $bus->run(new CommitUploadCommand($id));

        $this->assertThrows(fn () => $this->consume($id, UploadType::ReportBody), UploadExpired::class);
        $this->assertSame($text, $this->consume($id, UploadType::DocumentBody));
        $this->assertThrows(fn () => $this->consume($id, UploadType::DocumentBody), UploadExpired::class);
    }

    public function test_an_upload_of_another_project_is_missing_to_the_agent(): void
    {
        $this->journal->project('Shop');
        $this->journal->signedStart('Test agent')->startRequest($this->app);
        $shop = ProjectOwner::ofProject($this->journal->projectCalled('Shop')->id);
        $elsewhere = TextUpload::create(UploadType::DocumentBody, 4, hash('sha256', 'text'), $shop);

        $this->assertThrows(
            fn () => $this->app->make(CommandBus::class)->run(new CommitUploadCommand($elsewhere->id)),
            UploadExpired::class,
        );
    }

    private function begin(string $text): string
    {
        return $this->app->make(CommandBus::class)->run(
            new BeginUploadCommand(
                UploadType::DocumentBody,
                strlen($text),
                hash('sha256', $text),
                TestProjects::local()->id,
            ),
        );
    }

    private function consume(string $id, UploadType $type): string
    {
        $this->mock(CommandTransaction::class)->shouldReceive('assertRunning')->once();

        try {
            return $this->app->make(DatabaseManager::class)->connection()->transaction(
                fn () => $this->app->make(UploadStore::class)->consume($id, $type),
            );
        } finally {
            $this->app->forgetInstance(CommandTransaction::class);
        }
    }
}
