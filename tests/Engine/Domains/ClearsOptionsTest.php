<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\Concerns\ClearsOptions;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Database\Eloquent\Model;
use Override;

#[EngineTest(ClearsOptions::class)]
final class ClearsOptionsTest extends EngineTestCase
{
    public function test_a_new_record_starts_with_its_none_columns_empty(): void
    {
        $lamp = self::lamp();

        $this->assertTrue($lamp->room->isEmpty());
        $this->assertArrayNotHasKey('room', $lamp->getAttributes());
    }

    /**
     * A lamp whose $attributes declares is_lit and room.
     */
    private static function lamp(): Model
    {
        return new class extends Model
        {
            use ClearsOptions;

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
                ];
            }
        };
    }
}
