<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Unit\Validation;

use App\Deprecated\Data\Validation\Rules\TextListRule;
use Domain\Chat\Data\Validation\Rules\FileListRule;
use Domain\Chat\Data\Validation\Rules\UlidListRule;
use Domain\Chat\Tests\TestCase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * The list rules pass a list whose every item is allowed, and fail a map or a list with one item that is not.
 */
final class ListRulesTest extends TestCase
{
    private const string ULID = '01JD7Q4ZQK0B6V1N4T3W2X8Y9Z';

    public function test_a_text_list_passes_texts_within_the_limit_only(): void
    {
        $rule = new TextListRule(5);

        $this->assertTrue(self::passes($rule, ['one', 'two']));
        $this->assertFalse(self::passes($rule, ['one', 3]));
        $this->assertFalse(self::passes($rule, ['one', '']));
        $this->assertFalse(self::passes($rule, ['longer']));
        $this->assertFalse(self::passes($rule, ['first' => 'one']));
    }

    public function test_a_ulid_list_passes_ulids_only(): void
    {
        $rule = new UlidListRule();

        $this->assertTrue(self::passes($rule, [self::ULID]));
        $this->assertFalse(self::passes($rule, [self::ULID, 'agent']));
    }

    public function test_a_file_list_passes_uploads_within_the_limit_only(): void
    {
        $rule = new FileListRule(1);
        $small = UploadedFile::fake()->create('small.txt', 1);
        $large = UploadedFile::fake()->create('large.txt', 2);

        $this->assertTrue(self::passes($rule, [$small]));
        $this->assertFalse(self::passes($rule, [$small, $large]));
        $this->assertFalse(self::passes($rule, ['small.txt']));
    }

    private static function passes(ValidationRule $rule, mixed $value): bool
    {
        $passed = true;
        $rule->validate('items', $value, function (string $message) use (&$passed): PotentiallyTranslatedString {
            $passed = false;

            return new PotentiallyTranslatedString($message, app('translator'));
        });

        return $passed;
    }
}
