<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Support;

use Domain\Machines\Support\FourWords;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FourWords::class)]
final class FourWordsTest extends EngineTestCase
{
    use ReadsSignedFixture;

    public function test_they_are_the_words_the_program_shows(): void
    {
        $fixture = $this->signedFixture();
        $words = $this->app->make(FourWords::class);
        $journal = $fixture['journal_key_digest'];
        $machine = $fixture['machine_key_digest'];

        $this->assertSame($fixture['words'], $words->of($journal, $machine, $fixture['meeting']));
        $this->assertNotSame($fixture['words'], $words->of($machine, $journal, $fixture['meeting']));
    }
}
