<?php

declare(strict_types=1);

namespace Tests\Fixtures\LiteralSentences;

use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Assert;

/**
 * Sentences an assertion compares through a construction, a local and a page's where, beside the test's own texts,
 * commands and keywords the scan lets through.
 */
final class HiddenSentences
{
    public function insideAConstruction(object $line): void
    {
        Assert::assertEquals(new Notice('The task was closed.'), $line);
    }

    public function throughALocal(string $text): void
    {
        $expected = 'The plan was started.';

        Assert::assertSame($expected, $text);
    }

    public function onAPage(Page $response): void
    {
        $response->assertInertia(fn (AssertableInertia $page) => $page->where('frame.title', 'Open tasks'));
    }

    public function theTestsOwnText(Runner $runner): void
    {
        $line = $runner->run("ON start\n  SEND \"Hello {name}\"\nEND");

        Assert::assertSame('Hello there', $line);
    }

    public function commandsAndKeywords(string $dockerfile): void
    {
        Assert::assertStringNotContainsString('npm install', $dockerfile);
        Assert::assertStringContainsString('FROM alpine', $dockerfile);
    }
}
