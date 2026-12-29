<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Texts\Dto\ComparedLine;
use App\Engine\Texts\LineComparer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LineComparer::class)]
final class LineComparerTest extends EngineTestCase
{
    /**
     * @return array<string, array{string, string, list<string>, list<string>}>
     */
    public static function texts(): array
    {
        return [
            'nothing changed' => ["a\nb", "a\nb", [], []],
            'a line added' => ["a\nc", "a\nb\nc", [], ['b']],
            'a line taken away' => ["a\nb\nc", "a\nc", ['b'], []],
            'changed in the middle' => ["a\nb\nc", "a\nx\nc", ['b'], ['x']],
            'all different' => ["a\nb", "x\ny", ['a', 'b'], ['x', 'y']],
            'an empty first side' => ['', "a\nb", [], ['a', 'b']],
            'an empty second side' => ['a', '', ['a'], []],
        ];
    }

    /**
     * @param  string  $first
     * @param  string  $second
     * @param  list<string>  $onlyFirst
     * @param  list<string>  $onlySecond
     */
    #[DataProvider('texts')]
    public function test_it_marks_the_lines_the_other_text_lacks(
        string $first,
        string $second,
        array $onlyFirst,
        array $onlySecond,
    ): void {
        $compared = new LineComparer()->compare($first, $second);

        $this->assertSame($onlyFirst, self::differentIn($compared->first));
        $this->assertSame($onlySecond, self::differentIn($compared->second));
    }

    public function test_a_text_over_the_limit_is_given_whole_with_nothing_marked(): void
    {
        $long = implode("\n", range(1, LineComparer::MOST_LINES + 1));

        $compared = new LineComparer()->compare($long, 'x');

        $this->assertCount(LineComparer::MOST_LINES + 1, $compared->first);
        $this->assertSame([], self::differentIn($compared->first));
        $this->assertSame([], self::differentIn($compared->second));
    }

    /**
     * @param  list<ComparedLine>  $lines
     * @return list<string>
     */
    private static function differentIn(array $lines): array
    {
        $different = array_filter($lines, static fn (ComparedLine $line): bool => $line->isDifferent);

        return array_values(array_map(static fn (ComparedLine $line): string => $line->text, $different));
    }
}
