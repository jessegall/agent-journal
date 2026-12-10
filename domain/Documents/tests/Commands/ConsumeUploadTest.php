<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use Domain\Documents\Commands\AppendUpload\AppendUploadCommand;
use Domain\Documents\Commands\BeginUpload\BeginUploadCommand;
use Domain\Documents\Commands\CommitUpload\CommitUploadCommand;
use Domain\Documents\Commands\ConsumeUpload\ConsumeUploadCommand;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Exceptions\UploadExpired;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * A sealed upload is used up once, as the text it was made for; it cannot be used again.
 */
#[TestsCommand(ConsumeUploadCommand::class)]
final class ConsumeUploadTest extends TestCase
{
    use CommitsHookRecords;

    private const string TEXT = 'The whole body.';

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

    public function test_a_sealed_upload_is_used_up_once(): void
    {
        $this->journal->signedStart('Test agent')->startRequest($this->app);
        $bus = $this->app->make(CommandBus::class);
        $digest = hash('sha256', self::TEXT);
        $begin = new BeginUploadCommand(UploadType::DocumentBody, strlen(self::TEXT), $digest, TestProjectFactory::local()->id);
        $id = $bus->run($begin)->get()->id;
        $bus->run(new AppendUploadCommand($id, 0, self::TEXT, $digest));
        $bus->run(new CommitUploadCommand($id));

        $bus->run(new ConsumeUploadCommand($id, UploadType::DocumentBody));

        $this->assertNotNull(TextUpload::query()->acrossSessions()->whereKey($id)->sole()->consumed_at);
        $this->assertThrows(fn () => $bus->run(new ConsumeUploadCommand($id, UploadType::DocumentBody)), UploadExpired::class);
    }
}
