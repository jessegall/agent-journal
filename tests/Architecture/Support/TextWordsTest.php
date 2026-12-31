<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TextWords::class)]
final class TextWordsTest extends EngineTestCase
{
    public function test_a_phrase_counts_only_when_its_words_stand_in_a_row(): void
    {
        $words = TextWords::of('Time ran out. Try the “crate” again, or close it');

        $this->assertTrue($words->holdsPhrase(['time', 'ran', 'out']));
        $this->assertTrue($words->holdsPhrase(['the', 'crate', 'again', 'or']));
        $this->assertFalse($words->holdsPhrase(['ran', 'out', 'try']));
        $this->assertFalse($words->holdsPhrase(['time', 'out']));
    }

    public function test_a_phrase_can_ask_for_the_end_of_its_sentence(): void
    {
        $phrase = ['as', 'it', 'was', TextWords::END];

        $this->assertTrue(TextWords::of('Everything is as it was')->holdsPhrase($phrase));
        $this->assertTrue(TextWords::of('It is as it was. Try again')->holdsPhrase($phrase));
        $this->assertFalse(TextWords::of('Works as long as it was sealed')->holdsPhrase($phrase));
    }

    public function test_a_word_is_found_whole_and_with_a_capital_but_not_as_a_keyword(): void
    {
        $this->assertTrue(TextWords::of('Local time')->holdsWord(['local']));
        $this->assertFalse(TextWords::of('Locale of the crate')->holdsWord(['local']));
        $this->assertFalse(TextWords::of('Put LOCAL above it')->holdsWord(['local']));
    }

    public function test_values_and_ends_are_no_words_of_the_count(): void
    {
        $this->assertSame(2, TextWords::of('Move :name to :place.')->count());
    }
}
