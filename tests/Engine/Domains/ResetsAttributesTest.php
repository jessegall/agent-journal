<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\Concerns\ClearsOptions;
use App\Engine\Domains\Concerns\ResetsAttributes;
use App\Engine\Domains\Contracts\Resettable;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Database\Eloquent\Model;
use Override;

#[EngineTest(ResetsAttributes::class)]
final class ResetsAttributesTest extends EngineTestCase
{
    public function test_reset_puts_every_declared_column_back_and_keeps_the_others(): void
    {
        $lamp = self::lamp();

        $lamp->is_lit = true;
        $lamp->room = 'Hall';
        $lamp->serial = 'L-7';

        $lamp->reset();

        $this->assertFalse($lamp->is_lit);
        $this->assertTrue($lamp->room->isEmpty());
        $this->assertSame('L-7', $lamp->serial->get());
    }

    public function test_a_new_record_starts_with_its_none_columns_empty(): void
    {
        $lamp = self::lamp();

        $this->assertTrue($lamp->room->isEmpty());
        $this->assertArrayNotHasKey('room', $lamp->getAttributes());
    }

    /**
     * A lamp whose $attributes declares is_lit and room, and not serial.
     */
    private static function lamp(): Model&Resettable
    {
        return new class extends Model implements Resettable
        {
            use ClearsOptions;
            use ResetsAttributes;

            /**
             * @var array<string, mixed>
             */
            protected $attributes = [
                'is_lit' => false,
                'room' => Option::NONE,
            ];

            /**
             * @return array<string, string>
             */
            #[Override]
            protected function casts(): array
            {
                return [
                    'is_lit' => 'boolean',
                    'room' => ClearableOption::class,
                    'serial' => ClearableOption::class,
                ];
            }
        };
    }
}
