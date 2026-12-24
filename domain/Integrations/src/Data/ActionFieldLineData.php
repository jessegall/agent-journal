<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One argument of an action as a user reads it: its name, and what it holds in a few words.
 */
#[TypeScript]
final class ActionFieldLineData extends JournalData
{
    /**
     * The types of a schema that have words of their own.
     */
    private const array TYPES = ['string', 'integer', 'number', 'boolean', 'array', 'object'];

    public function __construct(
        public readonly string $name,
        public readonly string $type,
    ) {}

    /**
     * The argument with its type and its lowest and highest number.
     */
    public static function fromActionFieldData(ActionFieldData $field): self
    {
        $words = [self::typeOf($field)];

        foreach (['minimum', 'maximum'] as $limit) {
            foreach (Option::fromArraysValue($field->schema, $limit)->filter(is_numeric(...)) as $number) {
                $words[] = __("integrations.field_types.{$limit}", ['number' => $number]);
            }
        }

        return new self($field->name, implode(', ', $words));
    }

    /**
     * The type in words; any value for one the schema does not name.
     */
    private static function typeOf(ActionFieldData $field): string
    {
        $type = Option::fromArraysValue($field->schema, 'type')
            ->filter(static fn (mixed $named): bool => in_array($named, self::TYPES, true))
            ->getOrElse('any');

        return __("integrations.field_types.{$type}");
    }
}
