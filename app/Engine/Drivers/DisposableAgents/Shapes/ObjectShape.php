<?php

declare(strict_types=1);

namespace App\Engine\Drivers\DisposableAgents\Shapes;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Contracts\ReplyValueShape;
use App\Engine\Drivers\DisposableAgents\Attributes\MayBeEmpty;
use App\Engine\Drivers\Exceptions\ReplyPropertyUnsupported;
use App\Engine\Options\None;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Reflection\Reflector;
use Illuminate\Container\Container;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Override;
use Spatie\LaravelData\Support\DataConfig;

/**
 * The public properties of a reply, or of a class in one of its lists, each with its own shape.
 */
final readonly class ObjectShape implements ReplyValueShape
{
    /**
     * How many lists may stand inside each other.
     */
    private const int LISTS_LIMIT = 3;

    /**
     * @param  class-string<JournalDto>  $class
     * @param  array<string, ReplyValueShape>  $fields
     */
    private function __construct(private string $class, private array $fields) {}

    /**
     * The shape of the class, which stands inside as many lists as given.
     *
     * @param  class-string<JournalDto>  $class
     * @param  int  $lists
     * @return self
     */
    public static function of(string $class, int $lists = 0): self
    {
        $fields = [];

        foreach (Reflector::of($class)->declaredProperties() as $property) {
            $fields[$property->name()] = self::shapeOf($class, $property, $lists);
        }

        return new self($class, $fields);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(): Type
    {
        $types = [];

        foreach ($this->fields as $name => $field) {
            $types[$name] = $field->schema()->required();
        }

        return JsonSchema::object($types)->withoutAdditionalProperties();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accepts(mixed $value): bool
    {
        if (! is_array($value) || count($value) !== count($this->fields)) {
            return false;
        }

        foreach ($this->fields as $name => $field) {
            if (! array_key_exists($name, $value) || ! $field->accepts($value[$name])) {
                return false;
            }
        }

        return $this->passesValidation($value);
    }

    /**
     * Whether the values pass the validation of the class, apart from being required: an empty text or list is judged
     * by its shape.
     *
     * @param  array<array-key, mixed>  $values
     * @return bool
     */
    private function passesValidation(array $values): bool
    {
        $rules = array_map(self::withoutRequired(...), array_intersect_key(
            $this->class::getValidationRules($values),
            $this->fields,
        ));

        return Container::getInstance()->make(Factory::class)->make($values, $rules)->passes();
    }

    /**
     * The rules of one property without the one that refuses an empty value.
     *
     * @param  array<array-key, mixed>  $rules
     * @return array<array-key, mixed>
     */
    private static function withoutRequired(array $rules): array
    {
        return array_filter($rules, static fn (mixed $rule): bool => $rule !== 'required');
    }

    /**
     * The shape of one property.
     *
     * @param  class-string<JournalDto>  $class
     * @param  ReflectedProperty  $property
     * @param  int  $lists
     * @return ReplyValueShape
     */
    private static function shapeOf(string $class, ReflectedProperty $property, int $lists): ReplyValueShape
    {
        $range = Range::of($property);

        return match ($property->namedType()->getOrElse('mixed')) {
            'string' => self::textOf($property, $range),
            'int' => new NumberShape($range),
            'bool' => new SwitchShape(),
            'array' => new ListShape(self::itemOf($class, $property, $lists + 1), $range),
            default => throw ReplyPropertyUnsupported::of($property),
        };
    }

    /**
     * The shape of a text property.
     */
    private static function textOf(ReflectedProperty $property, Range $length): TextShape
    {
        if ($property->isMarkedWith(MayBeEmpty::class)) {
            return TextShape::mayBeEmpty($length);
        }

        return TextShape::withWords($length);
    }

    /**
     * The shape of one item of a list property, of the type its doc comment names.
     *
     * @param  class-string<JournalDto>  $class
     * @param  ReflectedProperty  $property
     * @param  int  $lists
     * @return ReplyValueShape
     */
    private static function itemOf(string $class, ReflectedProperty $property, int $lists): ReplyValueShape
    {
        if ($lists > self::LISTS_LIMIT) {
            throw ReplyPropertyUnsupported::tooDeep($property, self::LISTS_LIMIT);
        }

        $data = Container::getInstance()->make(DataConfig::class)->getDataClass($class);
        $item = $data->properties[$property->name()]->type->iterableItemType;

        if ($item === 'string') {
            return TextShape::withWords(new Range(new None(), new None()));
        }

        if ($item !== null && Reflector::isStrictSubtype($item, JournalDto::class)) {
            return self::of($item, $lists);
        }

        throw ReplyPropertyUnsupported::of($property);
    }
}
