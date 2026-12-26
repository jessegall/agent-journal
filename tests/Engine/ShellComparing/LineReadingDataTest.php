<?php

declare(strict_types=1);

namespace Tests\Engine\ShellComparing;

use App\Engine\Shell\Comparing\Data\LineReadingData;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(LineReadingData::class)]
final class LineReadingDataTest extends EngineTestCase
{
    public function test_two_readings_that_only_took_another_time_are_the_same(): void
    {
        $this->assertSame([], self::reading()->differencesFrom(self::reading(['microseconds' => 900])));
    }

    public function test_the_values_that_differ_are_named(): void
    {
        $segment = [...self::segment(), 'join' => 'pipe'];
        $wrong = self::reading(['outcome' => 'invalid', 'segments' => [$segment]]);

        $this->assertSame(['outcome', 'segments.0.join'], self::reading()->differencesFrom($wrong));
    }

    public function test_a_command_only_one_of_them_read_is_a_difference(): void
    {
        $names = self::reading()->differencesFrom(self::reading(['segments' => []]));

        $this->assertContains('segments.0.program', $names);
    }

    /**
     * A reading of the line "cat a", with these values in the place of its own.
     *
     * @param  array<string, mixed>  $values
     * @return LineReadingData
     */
    private static function reading(array $values = []): LineReadingData
    {
        return LineReadingData::from([
            'outcome' => 'complete',
            'segments' => [self::segment()],
            'actions' => ['read'],
            'isKnown' => true,
            'isReadOnly' => true,
            'wrapped' => '<1> cat a',
            'microseconds' => 5,
            ...$values,
        ]);
    }

    /**
     * The one command of that line.
     *
     * @return array<string, mixed>
     */
    private static function segment(): array
    {
        return [
            'start' => 0,
            'end' => 5,
            'program' => 'cat',
            'arguments' => ['a'],
            'dynamicArguments' => [],
            'join' => 'end',
            'shape' => 'cat a',
            'does' => [
                'actions' => ['read'],
                'unresolved' => [],
                'tools' => [],
                'isReadOnly' => true,
            ],
        ];
    }
}
