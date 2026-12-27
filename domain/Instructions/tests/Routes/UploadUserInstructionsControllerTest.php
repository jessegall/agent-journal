<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Routes;

use Domain\Instructions\Http\Controllers\UploadUserInstructionsController;
use Illuminate\Http\UploadedFile;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UploadUserInstructionsController::class)]
final class UploadUserInstructionsControllerTest extends EngineTestCase
{
    public function test_each_markdown_file_becomes_a_piece(): void
    {
        $this->actor();

        $this->post(route('instructions.upload'), ['files' => [
            UploadedFile::fake()->createWithContent('tone.md', 'Answer in short sentences.'),
            UploadedFile::fake()->createWithContent('voice.md', 'Write in English.'),
        ]])->assertRedirect();

        $this->assertDatabaseHas('user_instructions', ['name' => 'tone']);
        $this->assertDatabaseHas('user_instructions', ['name' => 'voice']);
    }

    public function test_a_file_that_is_no_markdown_is_named_and_the_others_stay(): void
    {
        $this->actor();

        $this->withExceptionHandling();

        $this->post(route('instructions.upload'), ['files' => [
            UploadedFile::fake()->createWithContent('tone.md', 'Answer in short sentences.'),
            UploadedFile::fake()->createWithContent('notes.txt', 'Plain text.'),
        ]])->assertSessionHasErrors('files');

        $this->assertDatabaseHas('user_instructions', ['name' => 'tone']);
        $this->assertDatabaseMissing('user_instructions', ['name' => 'notes']);
    }
}
