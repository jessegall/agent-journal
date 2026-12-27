<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Support\PrintedText;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PrintedText::class)]
final class PrintedTextTest extends EngineTestCase
{
    #[TestWith(["caf\u{e9} \u{20ac}5\n", "caf\u{e9} \u{20ac}5\n"], 'text stays as it is')]
    #[TestWith(["cut \xe2", 'cut ?'], 'half a character')]
    #[TestWith(["a\xff\xfeb", 'a??b'], 'bytes that are no character')]
    #[TestWith(["a\0b", 'ab'], 'a null byte')]
    public function test_what_a_program_printed_is_text_a_database_takes(string $printed, string $kept): void
    {
        $this->assertSame($kept, PrintedText::clean($printed));
    }
}
