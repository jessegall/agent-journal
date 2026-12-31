<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Attributes\RawData;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalData;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Tool;

/**
 * What an agent reads about a record it just changed: its id, its status and what the server decided. The texts the agent
 * may write itself, long texts, related records and empty values are left out.
 */
final readonly class ToolReceipt
{
    /**
     * The fields every receipt keeps when the record has them.
     */
    private const array KEPT_FIELDS = ['id', 'number', 'status'];

    /**
     * The moments an agent has no use for right after its own change.
     */
    private const array MOMENTS = ['createdAt', 'updatedAt'];

    /**
     * The length from which a text of the record is left out, as a change of anything else did not write it.
     */
    private const int LONG_TEXT_LENGTH = 300;

    /**
     * @param  array<string, mixed>  $sent  the arguments of the call
     * @param  list<string>  $argumentNames  every argument the tool takes
     */
    private function __construct(#[RawData('the arguments of a tool call as the agent gave them')]
        private array $sent, private array $argumentNames) {}

    /**
     * The receipt of a call of the tool.
     */
    public static function ofCall(Tool $tool, Request $request): self
    {
        $properties = Arr::array($tool->toArray(), 'inputSchema.properties', []);

        return new self($request->all(), array_keys($properties));
    }

    /**
     * The fields of the record the agent does not know yet.
     *
     * @param  JournalResource  $record
     * @return array<string, mixed>
     */
    public function fieldsOf(JournalResource $record): array
    {
        $relatedNames = self::relatedNamesOf($record);
        $fields = self::filledFieldsOf($record->except(...$relatedNames));

        return array_filter(
            $fields,
            fn (mixed $value, string $name): bool => $this->isNew($record, $name, $value),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * The fields of what a tool gives back, each record in them as its own receipt.
     *
     * @param  JournalData  $output
     * @return array<string, mixed>
     */
    public function fieldsWithin(JournalData $output): array
    {
        $fields = $output->toArray();

        foreach (Reflector::of($output)->properties() as $property) {
            $value = Option::plainValueOf($property->readFrom($output));

            if ($value instanceof JournalResource && array_key_exists($property->name(), $fields)) {
                $fields[$property->name()] = $this->fieldsOf($value);
            }
        }

        return $fields;
    }

    /**
     * The fields of a record an agent reads, with its texts whole.
     *
     * @param  JournalResource  $record
     * @return array<string, mixed>
     */
    public static function whole(JournalResource $record): array
    {
        $fields = self::filledFieldsOf($record->except(...self::relatedNamesOf($record)));

        return array_diff_key($fields, array_flip(self::MOMENTS));
    }

    /**
     * The fields of the output of a tool, without the empty ones.
     *
     * @param  Arrayable<string, mixed>  $output
     * @return array<string, mixed>
     */
    public static function filledFieldsOf(Arrayable $output): array
    {
        return array_filter($output->toArray(), static fn (mixed $value): bool => $value !== null && $value !== []);
    }

    /**
     * Whether the agent does not know the field yet. A text it may write is its own, and any other value it sent is new only
     * when the server made something else of it.
     */
    private function isNew(JournalResource $record, string $name, mixed $value): bool
    {
        if (in_array($name, self::KEPT_FIELDS, true)) {
            return true;
        }

        if (in_array($name, self::MOMENTS, true) || self::isLongText($value) || $this->isSentBack($record, $name)) {
            return false;
        }

        return $value !== ($this->sent[$name] ?? null);
    }

    /**
     * Whether the record gives back a text that the caller sent.
     */
    private function isSentBack(JournalResource $record, string $name): bool
    {
        return in_array($name, $this->argumentNames, true) && self::isText($record->{$name});
    }

    /**
     * Whether the value is a text too long to stand in an answer.
     */
    private static function isLongText(mixed $value): bool
    {
        return is_string($value) && mb_strlen($value) >= self::LONG_TEXT_LENGTH;
    }

    /**
     * Whether the value is a text or a list, which an agent writes, and not a number, a switch or a choice.
     */
    private static function isText(mixed $value): bool
    {
        if ($value instanceof Option) {
            return $value->filter(self::isText(...))->isDefined();
        }

        return is_string($value) || is_iterable($value);
    }

    /**
     * The names of the fields that hold other records.
     *
     * @param  JournalResource  $record
     * @return list<string>
     */
    private static function relatedNamesOf(JournalResource $record): array
    {
        $names = [];

        foreach (Reflector::of($record)->properties() as $property) {
            if ($property->hasAttribute(RelatedResourceOf::class)) {
                $names[] = $property->name();
            }
        }

        return $names;
    }
}
