<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Validators\ColumnJsonValidator;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A model or an Eloquent cast never writes or reads a column's JSON by hand: a column holding an object or a list of
 * them is cast to its Laravel Data class, and Laravel Data reads and writes it.
 * ColumnJsonValidator lists every other.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of app and domain.')]
final class ColumnJsonTest extends TestCase
{
    private const string HOW_TO_FIX = 'Cast the column to its Data class instead of encoding it by hand: ';

    private const string FIXTURE = 'tests/Fixtures/ColumnJson';

    public function test_no_model_or_cast_writes_a_column_as_json_by_hand(): void
    {
        $output = $this->validateOutput('app', 'domain');

        $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
    }

    public function test_hand_json_is_listed_and_digests_and_plain_classes_are_not(): void
    {
        preg_match_all('#ColumnJson/(\w+)\.php:(\d+)\t#', $this->validateOutput(self::FIXTURE), $found, PREG_SET_ORDER);

        $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);
        $this->assertSame(
            ['Receipt:22', 'ReceiptLinesCast:23'],
            $actual,
        );
    }

    private function validateOutput(string ...$paths): string
    {
        return self::validatorFaults(ColumnJsonValidator::class, ...$paths);
    }
}
