<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use Domain\Documents\Commands\AppendUpload\AppendUploadCommand;
use Domain\Documents\Commands\BeginUpload\BeginUploadCommand;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Exceptions\UploadChunkConflict;
use Domain\Documents\Models\TextUploadChunk;
use Domain\Documents\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * A chunk is appended to an upload once by its index: sending the same chunk again keeps one, and other text at a
 * taken index is a conflict.
 */
#[TestsCommand(AppendUploadCommand::class)]
final class AppendUploadTest extends TestCase
{
    use CommitsHookRecords;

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

    public function test_a_chunk_is_kept_once_and_other_text_at_its_index_conflicts(): void
    {
        $this->journal->signedStart('Test agent')->startRequest($this->app);
        $piece = str_repeat('a', AppendUploadCommand::CHUNK_BYTE_LIMIT);
        $text = str_repeat($piece, 2);
        $bus = $this->app->make(CommandBus::class);
        $digest = hash('sha256', $text);
        $projectId = TestProjectFactory::local()->id;
        $bytes = strlen($text);
        $begin = new BeginUploadCommand(
            type: UploadType::DocumentBody,
            bytes: $bytes,
            digest: $digest,
            projectId: $projectId,
        );
        $id = $bus->run($begin)->get()->id;
        $append = new AppendUploadCommand($id, 0, $piece, hash('sha256', $piece));

        $bus->run($append);
        $bus->run($append);
        $other = new AppendUploadCommand($id, 0, 'different', hash('sha256', 'different'));

        $this->assertSame(1, TextUploadChunk::query()->count());
        $this->assertThrows(fn () => $bus->run($other), UploadChunkConflict::class);
    }
}
