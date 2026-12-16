<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\ImageKeyCalculator;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;

#[Tests(ImageKeyCalculator::class)]
final class ImageKeyCalculatorTest extends EngineTestCase
{
    private const array STEP = [
        'platform' => 'linux/arm64',
        'recipe' => "FROM scratch\nCOPY rg /opt/programs/search-tools/bin/rg\n",
        'base' => 'scratch',
        'prefix' => '/opt/programs/search-tools',
        'files' => [
            'rg' => 'a3f1',
        ],
        'prerequisites' => [],
    ];

    public function test_the_same_inputs_in_another_order_give_the_same_full_key(): void
    {
        $calculator = new ImageKeyCalculator();
        $reordered = array_reverse(self::STEP, true);

        $this->assertSame($calculator->step(self::STEP), $calculator->step($reordered));
        $this->assertSame(64, strlen($calculator->step(self::STEP)));
    }

    public function test_one_changed_byte_gives_another_key(): void
    {
        $calculator = new ImageKeyCalculator();

        $changed = [
            ...self::STEP,
            'recipe' => self::STEP['recipe'].' ',
        ];

        $this->assertNotSame($calculator->step(self::STEP), $calculator->step($changed));
    }

    public function test_the_steps_of_a_final_image_count_by_key_not_by_their_order(): void
    {
        $calculator = new ImageKeyCalculator();

        $first = [
            'key' => 'aaa',
            'id' => 'sha256:1',
            'prefix' => '/opt/programs/a',
        ];

        $second = [
            'key' => 'bbb',
            'id' => 'sha256:2',
            'prefix' => '/opt/programs/b',
        ];

        $inputs = [
            'provider' => 'sha256:0',
            'steps' => [
                $first,
                $second,
            ],
            'exports' => [],
            'path' => '/usr/bin',
        ];

        $swapped = [
            ...$inputs,
            'steps' => [
                $second,
                $first,
            ],
        ];

        $this->assertSame($calculator->final($inputs), $calculator->final($swapped));
        $this->assertNotSame($calculator->final($inputs), $calculator->step(self::STEP));
    }
}
