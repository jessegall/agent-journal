<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Sessions;

use App\Deprecated\Sessions\Exceptions\ProfileKeyInvalid;
use App\Deprecated\Sessions\Support\StartProfileKey;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class StartProfileKeyTest extends TestCase
{
    public function test_a_lowercase_hyphenated_key_is_kept_as_written(): void
    {
        $this->assertSame('journal-reviewer', StartProfileKey::fromString('journal-reviewer')->key);
        $this->assertSame('a', StartProfileKey::fromString('a')->key);
        $this->assertSame(str_repeat('a', 64), StartProfileKey::fromString(str_repeat('a', 64))->key);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidKeys(): iterable
    {
        yield 'empty' => [''];
        yield 'too long' => [str_repeat('a', 65)];
        yield 'uppercase' => ['Journal-reviewer'];
        yield 'leading hyphen' => ['-journal'];
        yield 'trailing hyphen' => ['journal-'];
        yield 'double hyphen' => ['journal--reviewer'];
        yield 'underscore' => ['journal_reviewer'];
        yield 'space' => ['journal reviewer'];
        yield 'not ascii' => ['journal-révieweur'];
        yield 'trailing newline' => ["journal\n"];
    }

    #[DataProvider('invalidKeys')]
    public function test_a_key_outside_the_pattern_is_refused_by_name(string $text): void
    {
        $this->expectException(ProfileKeyInvalid::class);

        StartProfileKey::fromString($text);
    }
}
