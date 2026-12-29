<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Still;

use Domain\Artifacts\Still\ScreenRun;
use Domain\Artifacts\Still\Utf8;
use Illuminate\Support\Facades\File;
use PhpToken;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScreenRun::class)]
final class ScreenRunTest extends EngineTestCase
{
    public function test_the_writer_calls_nothing_the_php_of_its_container_does_not_have(): void
    {
        $called = [];

        foreach (File::files(dirname((string) new \ReflectionClass(ScreenRun::class)->getFileName())) as $file) {
            foreach (PhpToken::tokenize((string) File::get($file->getPathname())) as $token) {
                if ($token->is([T_STRING, T_NAME_FULLY_QUALIFIED])) {
                    $called[] = ltrim($token->text, '\\');
                }
            }
        }

        $this->assertSame([], array_values(preg_grep('/^(mb_|iconv|ctype_|grapheme_|intl|normalizer_)/i', $called) ?: []));
    }

    public function test_characters_keep_their_numbers(): void
    {
        foreach ([
            'a' => 0x61,
            'é' => 0xE9,
            '€' => 0x20AC,
            '😀' => 0x1F600,
        ] as $character => $number) {
            $this->assertSame($number, Utf8::number($character));
            $this->assertSame($character, Utf8::character($number));
        }

        $this->assertSame('é', Utf8::start('é€', 4));
    }
}
