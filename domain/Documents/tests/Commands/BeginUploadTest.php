<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use Domain\Documents\Commands\BeginUpload\BeginUploadCommand;
use Domain\Documents\Enums\UploadType;
use Domain\Documents\Exceptions\UploadInvalid;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * An agent begins an upload in its session of a declared type, size and digest, which waits for its parts; a size past the upload
 * limit is refused and begins nothing.
 */
#[TestsCommand(BeginUploadCommand::class)]
final class BeginUploadTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_upload_begins_with_its_type_size_and_digest(): void
    {
        $this->journal->owner()->agent('Writer', 'writing-subagent')->actAs('Writer');
        $text = "# Goal\nShip it.\n";

        $bytes = strlen($text);
        $digest = hash('sha256', $text);
        $uploadId = $this->journal->run(new BeginUploadCommand(
            type: UploadType::DocumentBody,
            bytes: $bytes,
            digest: $digest,
            projectId: TestProjectFactory::local()->id,
        ))->get()->id;

        $upload = TextUpload::query()->findOrFail($uploadId);

        $this->assertSame([
            UploadType::DocumentBody,
            strlen($text),
            0,
        ], [
            $upload->type,
            $upload->bytes,
            $upload->received_bytes,
        ]);
    }

    public function test_a_size_past_the_limit_is_refused_and_begins_nothing(): void
    {
        $this->journal->owner()->agent('Writer', 'writing-subagent')->actAs('Writer');

        $this->assertThrows(
            fn () => $this->journal->run(
                new BeginUploadCommand(
                    type: UploadType::DocumentBody,
                    bytes: BeginUploadCommand::BYTE_LIMIT + 1,
                    digest: hash('sha256', ''),
                    projectId: TestProjectFactory::local()->id,
                ),
            ),
            UploadInvalid::class,
        );

        $textUpload = TextUpload::query()->count();
        $this->assertSame(0, $textUpload);
    }
}
