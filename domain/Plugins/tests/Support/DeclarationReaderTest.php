<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use Domain\Plugins\Support\DeclarationReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeclarationReader::class)]
final class DeclarationReaderTest extends EngineTestCase
{
    /**
     * A file with a comment above a class, a constant and a method.
     */
    private const string CODE = <<<'PHP'
        <?php
        // A price.
        final readonly class Price
        {
            /** The most. */
            private const ?int MOST = 3;

            #[Override]
            public static function of(int $cents): self
            {
                return new self($cents);
            }
        }
        PHP;

    public function test_a_line_goes_by_what_a_comment_stands_above_or_by_what_it_is_in(): void
    {
        $names = new DeclarationReader()->namesAt(self::CODE, [1, 2, 5, 6, 8, 11, 11, 99]);

        $this->assertSame([
            2 => 'Price',
            5 => 'MOST',
            6 => 'MOST',
            8 => 'of()',
            11 => 'of()',
            99 => 'of()',
        ], $names);
    }
}
