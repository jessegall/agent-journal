<?php

declare(strict_types=1);

namespace Tests\Fixtures\LiteralSentences;

use PHPUnit\Framework\Assert;

/**
 * Assertions the literal sentence scan reads: a sentence on its own, sentences wrapped in a list and in a nested list,
 * and a list of single words it lets through.
 */
final class SentenceAssertions
{
    public function sentenceAlone(string $text): void
    {
        Assert::assertSame('The task was closed.', $text);
    }

    /**
     * @param  list<string>  $texts
     */
    public function listedSentences(array $texts): void
    {
        Assert::assertSame(['The task was closed.', ['The plan was started.']], $texts);
    }

    /**
     * @param  list<string>  $names
     */
    public function wordsInAList(array $names): void
    {
        Assert::assertSame(['closed', 'started'], $names);
    }
}
