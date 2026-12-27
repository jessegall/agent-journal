<?php

declare(strict_types=1);

namespace Tests\Drivers\Claude;

use App\Drivers\Claude\BackgroundedResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BackgroundedResponse::class)]
final class BackgroundedResponseTest extends EngineTestCase
{
    #[TestWith(['Command running in background with ID: bstamy4gf. Output is being written to: /tmp/b.'])]
    #[TestWith(["12 files\nCommand did not complete in time and was moved to the background (ID: bs6d)."])]
    public function test_the_sentence_of_the_driver_says_a_command_moved(string $response): void
    {
        $this->assertTrue(BackgroundedResponse::isIn($response));
    }

    #[TestWith([" * A command its\n * driver moved to the background goes on as background work instead."])]
    #[TestWith(["    private const array MARKS = ['moved to the background', 'running in background with ID'];"])]
    #[TestWith(["41:    'Command did not complete in time and was moved to the background (ID: b1).',"])]
    #[TestWith([''])]
    public function test_output_that_only_holds_the_words_does_not(string $response): void
    {
        $this->assertFalse(BackgroundedResponse::isIn($response));
    }
}
