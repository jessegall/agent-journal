<?php

declare(strict_types=1);

namespace Tests\Install;

use Tests\Architecture\Support\AlikeCodeFinder;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AlikeCodeFinder::class)]
final class AlikeCodeFinderTest extends EngineTestCase
{
    /**
     * The steps of one made shape.
     */
    private const int STEPS = 150;

    public function test_the_groups_that_hold_a_wanted_shape_are_those_of_comparing_all_shapes(): void
    {
        $extension = self::shape('Extension', 1);
        $near = self::shape('Near', 1, changed: 10);
        $further = self::shape('Further', 1, changed: 20);
        $shapes = [
            $extension,
            self::shape('Unrelated', 2),
            $near,
            self::shape('Lamp', 3),
            $further,
            self::shape('Lamp again', 3, changed: 5),
        ];

        $expected = array_values(array_filter(
            AlikeCodeFinder::groupsOf($shapes),
            static fn (array $group): bool => in_array($extension, $group, true),
        ));

        $this->assertNotSame([], $expected);
        $this->assertSame($expected, AlikeCodeFinder::groupsHolding($shapes, [0]));
    }

    public function test_finding_what_is_alike_with_a_few_shapes_takes_a_fraction_of_the_memory_of_comparing_all(): void
    {
        $shapes = array_map(static fn (int $number): array => self::shape("Shape {$number}", $number), range(0, 2999));

        $ofAll = self::bytesAtTheMost(static fn (): array => AlikeCodeFinder::groupsOf($shapes));
        $ofAFew = self::bytesAtTheMost(static fn (): array => AlikeCodeFinder::groupsHolding($shapes, range(0, 29)));

        $this->assertLessThan(intdiv($ofAll, 4), $ofAFew);
    }

    /**
     * The most bytes the work holds beside what was held before it.
     *
     * @param  callable(): mixed  $work
     */
    private static function bytesAtTheMost(callable $work): int
    {
        memory_reset_peak_usage();

        $before = memory_get_usage();

        $work();

        return memory_get_peak_usage() - $before;
    }

    /**
     * A shape of steps of its own seed, with its last steps changed.
     *
     * @return array{name: string, location: string, least: float, steps: list<int>}
     */
    private static function shape(string $name, int $seed, int $changed = 0): array
    {
        $steps = array_map(
            static fn (int $step): int => crc32($step < self::STEPS - $changed ? "{$seed}:{$step}" : "{$name}:{$step}"),
            range(0, self::STEPS - 1),
        );

        return [
            'name' => $name,
            'location' => '1',
            'least' => 0.75,
            'steps' => $steps,
        ];
    }
}
