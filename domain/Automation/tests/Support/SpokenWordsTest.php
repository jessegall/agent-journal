<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use Domain\Automation\Support\SpokenWords;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[CoversClass(SpokenWords::class)]
#[TestSubject(SpokenWords::class)]
final class SpokenWordsTest extends EngineTestCase
{
    #[DataProvider('texts')]
    public function test_a_phrase_is_found_as_whole_words_whatever_their_capitals(
        string $text,
        string $phrase,
        bool $isFound,
    ): void {
        $this->assertSame($isFound, SpokenWords::of($text)->hold(SpokenWords::of($phrase)));
    }

    /**
     * A text, what is looked for and whether the text holds that.
     *
     * @return array<string, array{string, string, bool}>
     */
    public static function texts(): array
    {
        return [
            'with a mark after it' => ['Blocked!', 'blocked', true],
            'inside another word' => ['It is unblocked', 'blocked', false],
            'in other capitals' => ['We are BLOCKED now', 'Blocked', true],
            'with an accent written in two parts' => ["Cafe\u{301} is open", 'café', true],
            'in letters of another width' => ["\u{FF22}\u{FF2C}\u{FF2F}\u{FF23}\u{FF2B}", 'block', true],
            'a few words in a row' => ['The release  is, at last, done', 'release is', true],
            'a few words apart' => ['The release that is done', 'release is', false],
            'in a line that quotes' => ["> It is blocked\nNo longer", 'blocked', false],
            'after a line that quotes' => ["> It is open\nIt is blocked", 'blocked', true],
            'nothing to look for' => ['Anything', '...', false],
        ];
    }

    public function test_the_longest_word_is_the_one_a_text_is_looked_up_by(): void
    {
        $this->assertSame('release', SpokenWords::of('the Release is out')->longest()->get());
        $this->assertTrue(SpokenWords::of('?!')->longest()->isEmpty());
        $this->assertSame(['yes', '12'], SpokenWords::of('Yes, yes: 12')->distinct());
    }
}
