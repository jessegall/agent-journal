<?php

declare(strict_types=1);

namespace Tests\Engine\Help;

use App\Engine\Help\WordStartMatcher;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tests\Support\Attributes\EngineTest;

#[EngineTest(WordStartMatcher::class)]
final class WordStartMatcherTest extends TestCase
{
    #[TestWith(['proc', 'A process runs', true])]
    #[TestWith(['cess', 'A process runs', false])]
    #[TestWith(['runs proc', 'A process runs', true])]
    #[TestWith(['runs task', 'A process runs', false])]
    #[TestWith(['start', 'processes_start', true])]
    #[TestWith(['  ', 'A process runs', false])]
    public function test_every_word_is_found_only_at_the_start_of_a_word(string $words, string $text, bool $matches): void
    {
        $this->assertSame($matches, WordStartMatcher::of($words)->matches($text));
    }

    public function test_a_piece_of_a_long_text_starts_a_little_before_the_word(): void
    {
        $text = str_repeat('Something else stands here. ', 20).'Then the kingfisher comes.';
        $excerpt = WordStartMatcher::of('king')->excerptOf($text);

        $this->assertStringStartsWith('… ', $excerpt);
        $this->assertStringContainsString('kingfisher', $excerpt);
        $this->assertLessThan(strlen($text), strlen($excerpt));
        $this->assertSame('A short text.', WordStartMatcher::of('king')->excerptOf('A short text.'));
    }
}
