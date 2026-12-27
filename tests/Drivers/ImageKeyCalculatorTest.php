<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\ImageKeyCalculator;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ImageKeyCalculator::class)]
final class ImageKeyCalculatorTest extends EngineTestCase
{
    private const array STEP = [
        'platform' => 'linux/arm64',
        'recipe' => "FROM scratch\nCOPY rg /opt/programs/search-tools/bin/rg\n",
        'base' => 'scratch',
        'prefix' => '/opt/programs/search-tools',
        'files' => ['rg' => 'a3f1'],
        'prerequisites' => [],
    ];

    public function test_the_same_inputs_in_another_order_give_the_same_full_key(): void
    {
        $calculator = new ImageKeyCalculator();
        $reordered = array_reverse(self::STEP, true);

        $this->assertSame($calculator->keyOf('step', self::STEP), $calculator->keyOf('step', $reordered));
        $this->assertSame(64, strlen($calculator->keyOf('step', self::STEP)));
    }

    public function test_one_changed_byte_gives_another_key(): void
    {
        $calculator = new ImageKeyCalculator();

        $changed = [
            ...self::STEP,
            'recipe' => self::STEP['recipe'].' ',
        ];

        $this->assertNotSame($calculator->keyOf('step', self::STEP), $calculator->keyOf('step', $changed));
    }

    public function test_the_same_inputs_of_another_type_give_another_key(): void
    {
        $calculator = new ImageKeyCalculator();

        $this->assertNotSame($calculator->keyOf('step', self::STEP), $calculator->keyOf('final', self::STEP));
    }
}
