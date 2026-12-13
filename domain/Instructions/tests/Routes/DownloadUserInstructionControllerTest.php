<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Instructions\Http\Controllers\DownloadUserInstructionController;
use Domain\Instructions\Tests\Support\SeedsInstructions;

#[Tests(DownloadUserInstructionController::class)]
final class DownloadUserInstructionControllerTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_the_piece_downloads_as_a_markdown_file_named_after_it(): void
    {
        $instruction = $this->instruction();

        $response = $this->get(route('instructions.download', $instruction->id));

        $response->assertOk();
        $this->assertStringContainsString('tone.md', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame(self::BODY, $response->getContent());
    }
}
