<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Notifications;

use App\Deprecated\Notifications\Dtos\NotificationWatermark;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Deprecated\TestCase;

/**
 * A receipt boundary is read as a canonical nonnegative decimal within PHP_INT_MAX before it becomes a number.
 */
final class NotificationWatermarkTest extends TestCase
{
    public function test_a_decimal_past_the_float_range_is_read_exactly(): void
    {
        $this->assertSame(9007199254740993, NotificationWatermark::parseThrough('9007199254740993'));
        $this->assertSame(PHP_INT_MAX, NotificationWatermark::parseThrough((string) PHP_INT_MAX));
    }

    public function test_an_integer_stays_the_same_number(): void
    {
        $this->assertSame(7, NotificationWatermark::parseThrough(7));
        $this->assertSame(0, NotificationWatermark::parseThrough('0'));
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function refusedBoundaries(): array
    {
        return [
            'past the largest integer' => ['9223372036854775808'],
            'a float' => [7.0],
            'an exponent' => ['1e3'],
            'a leading zero' => ['07'],
            'a negative number' => ['-1'],
            'blank' => [''],
            'null' => [null],
            'a number with a line break' => ["7\n"],
        ];
    }

    #[DataProvider('refusedBoundaries')]
    public function test_a_boundary_that_is_no_canonical_decimal_is_refused_on_its_field(mixed $through): void
    {
        try {
            NotificationWatermark::parseThrough($through);
            $this->fail('The boundary was taken.');
        } catch (ValidationException $refusal) {
            $this->assertArrayHasKey('through', $refusal->errors());
        }
    }
}
