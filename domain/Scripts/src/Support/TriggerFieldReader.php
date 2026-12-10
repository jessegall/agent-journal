<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Deprecated\Domains\ScriptCatalogue;
use App\Engine\Reflection\DeclaredType;
use Domain\Scripts\Data\BooleanOperand;
use Domain\Scripts\Dtos\ObjectRead;
use Spatie\LaravelData\Optional;

/**
 * @deprecated
 */
final readonly class TriggerFieldReader
{
    /**
     * @param  array<string, DeclaredType>  $fields
     */
    public function __construct(private object $input, private array $fields) {}

    public function read(BooleanOperand $field): ObjectRead
    {
        if (! $this->hasTriggerField($field)) {
            return ObjectRead::failed("The field {$field->member} no longer exists.");
        }

        $value = ScriptCatalogue::field($this->input, $field->member);

        if ($this->isOptional($value)) {
            return ObjectRead::failed("The trigger supplies no value for {$field->member}.");
        }

        return ObjectRead::value($value);
    }

    /** @phpstan-assert-if-true Optional $value */
    private function isOptional(mixed $value): bool
    {
        return $value instanceof Optional;
    }

    private function hasTriggerField(BooleanOperand $field): bool
    {
        return isset($this->fields[$field->member]);
    }
}
