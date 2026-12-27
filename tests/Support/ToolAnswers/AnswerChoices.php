<?php

declare(strict_types=1);

namespace Tests\Support\ToolAnswers;

use App\Engine\Options\Option;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use ReflectionNamedType;
use stdClass;

/**
 * Which values a field of an answer may hold: those of the enum the record behind it keeps there. The records are the ones
 * that were read or saved since it began to listen.
 */
final class AnswerChoices
{
    /**
     * The class of each record seen, by its id.
     *
     * @var array<string, class-string<Model>>
     */
    private array $modelsById = [];

    /**
     * Notes every record from now on.
     */
    public function listen(): void
    {
        Event::listen(['eloquent.retrieved: *', 'eloquent.saved: *'], function (string $event, array $payload): void {
            $record = $payload[0];

            $this->modelsById[(string) $record->getKey()] = $record::class;
        });
    }

    /**
     * The values the field of the object may hold; none for one that is no choice.
     *
     * @param  stdClass  $object
     * @param  string  $name
     * @param  mixed  $value
     * @return list<string>
     */
    public function of(stdClass $object, string $name, mixed $value): array
    {
        $model = $this->modelsById[$object->id ?? ''] ?? null;

        if ($model === null || ! is_string($value)) {
            return [];
        }

        foreach ([...self::enumOfResource($model, $name), ...self::enumOfColumn($model, $name)] as $enum) {
            if ($enum::tryFrom($value) !== null) {
                return array_column($enum::cases(), 'value');
            }
        }

        return [];
    }

    /**
     * The enum of the field on the Resource of the record; none for another type.
     *
     * @param  class-string<Model>  $model
     * @param  string  $name
     * @return Option<class-string<BackedEnum>>
     */
    private static function enumOfResource(string $model, string $name): Option
    {
        $resource = method_exists($model, 'asResource')
            ? new \ReflectionMethod($model, 'asResource')->getReturnType()
            : null;

        if (! $resource instanceof ReflectionNamedType || ! property_exists($resource->getName(), $name)) {
            return Option::fromValue(null);
        }

        $type = new \ReflectionProperty($resource->getName(), $name)->getType();

        return Option::fromValue($type instanceof ReflectionNamedType ? $type->getName() : null)
            ->filter(static fn (string $class): bool => enum_exists($class) && is_a($class, BackedEnum::class, true));
    }

    /**
     * The enum the column of the field is cast to; none for another cast.
     *
     * @param  class-string<Model>  $model
     * @param  string  $name
     * @return Option<class-string<BackedEnum>>
     */
    private static function enumOfColumn(string $model, string $name): Option
    {
        return Option::fromArraysValue(new $model()->getCasts(), Str::snake($name))
            ->filter(static fn (string $class): bool => enum_exists($class) && is_a($class, BackedEnum::class, true));
    }
}
