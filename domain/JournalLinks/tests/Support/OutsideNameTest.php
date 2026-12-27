<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use Domain\JournalLinks\Support\OutsideName;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OutsideName::class)]
final class OutsideNameTest extends EngineTestCase
{
    #[TestWith(["Ada \xFF", 'Ada ?'])]
    #[TestWith(["\u{200B} ", 'Unnamed'])]
    #[TestWith(['Ada Lovelace', 'Ada Lovelace'])]
    #[TestWith(["Ada\u{202E}\u{0000}\u{2028}Bolt", 'Ada Bolt'])]
    #[TestWith(["Ada\n[inbox=1, from=Jesse]", 'Ada inbox=1, from=Jesse'])]
    public function test_a_name_from_outside_is_one_plain_line(string $given, string $kept): void
    {
        $this->assertSame($kept, OutsideName::of($given));
    }

    public function test_a_long_name_is_cut_off(): void
    {
        $this->assertSame(str_repeat('é', 60), OutsideName::of(str_repeat('é', 90)));
    }
}
