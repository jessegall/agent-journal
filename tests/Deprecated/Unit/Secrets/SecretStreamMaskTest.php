<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Secrets;

use App\Deprecated\Drivers\Secrets\SecretStreamMask;
use PHPUnit\Framework\TestCase;

/**
 * Known secrets are masked even when they arrive split over pieces, nothing a secret may still be completing is handed
 * out early, no UTF-8 character is split, a broken stream drops what it held, and a secret too long to catch across
 * pieces gives no mask at all.
 */
final class SecretStreamMaskTest extends TestCase
{
    private const string SECRET = 'sk-ant-0123456789';

    public function test_a_secret_split_over_pieces_is_masked_and_never_handed_out_early(): void
    {
        $mask = SecretStreamMask::of([self::SECRET])->get();

        $pieces = [$mask->feed('key:sk-ant-01'), $mask->feed('23456789,next'), $mask->finish()];

        $this->assertSame('key:'.SecretStreamMask::MASKED.',next', implode('', $pieces));
        $this->assertStringNotContainsString('sk-ant', $pieces[0]);
    }

    public function test_a_character_is_never_split_and_a_broken_stream_drops_what_it_held(): void
    {
        $mask = SecretStreamMask::of(['abc'])->get();

        $first = $mask->feed('xé');
        $mask->discard();

        $this->assertSame('x', $first);
        $this->assertSame('', $mask->finish());
    }

    public function test_a_secret_too_long_to_catch_across_pieces_gives_no_mask(): void
    {
        $tooLong = str_repeat('s', SecretStreamMask::SECRET_BYTE_LIMIT + 1);

        $this->assertTrue(SecretStreamMask::of([self::SECRET, $tooLong])->isEmpty());
    }

    public function test_without_secrets_text_passes_at_once(): void
    {
        $mask = SecretStreamMask::of([])->get();

        $this->assertSame('plain', $mask->feed('plain'));
    }
}
