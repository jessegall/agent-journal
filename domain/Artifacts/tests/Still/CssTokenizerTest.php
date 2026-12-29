<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Still;

use Domain\Artifacts\Still\CssTokenizer;
use Domain\Artifacts\Still\NotShownReason;
use Domain\Artifacts\Still\ScreenNotShown;
use Domain\Artifacts\System\SystemTokens;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CssTokenizer::class)]
final class CssTokenizerTest extends EngineTestCase
{
    private const int MEGABYTE = 1024 * 1024;

    public function test_a_text_is_read_up_to_a_fixed_number_of_pieces_in_a_bounded_memory(): void
    {
        $tokenizer = new CssTokenizer();

        memory_reset_peak_usage();

        $before = memory_get_usage();
        $pieces = $tokenizer->pieces(str_repeat(';', CssTokenizer::PIECE_LIMIT));

        $this->assertCount(CssTokenizer::PIECE_LIMIT, $pieces);
        $this->assertLessThan(160 * self::MEGABYTE, memory_get_peak_usage() - $before);

        try {
            $tokenizer->pieces(str_repeat(';', CssTokenizer::PIECE_LIMIT + 1));

            $this->fail('The text was read.');
        } catch (ScreenNotShown $refusal) {
            $this->assertSame(NotShownReason::TooManyPieces, $refusal->reason);
        }
    }

    public function test_the_values_at_their_limits_are_written_as_css_of_a_bounded_size(): void
    {
        $themes = array_map(static fn (int $at): array => ['id' => "t{$at}"], range(1, SystemTokens::THEME_LIMIT));
        $tokens = [];

        for ($at = 0; $at < 400; $at++) {
            $tokens[] = [
                'name' => "n{$at}",
                'value' => ['t1' => str_repeat('a', 300)],
            ];
        }

        $json = json_encode(['color' => ['themes' => $themes, 'tokens' => $tokens]], JSON_THROW_ON_ERROR);

        $this->assertLessThan(SystemTokens::BYTE_LIMIT, strlen($json));

        $css = SystemTokens::read($json)->map(static fn (SystemTokens $read): string => $read->css())->getOrElse('');

        $this->assertLessThan(2 * self::MEGABYTE, strlen($css));
    }
}
