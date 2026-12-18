<?php

declare(strict_types=1);

namespace Domain\Toolkits\Attributes;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Attribute;
use Closure;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Override;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * An entry definition holds exactly the keys of its type at every depth: none left out, none added, so a definition
 * can never carry a trust, a reader, a path, a recipe, a tag or an origin of its own.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class ValidEntryDefinition extends CustomValidationAttribute implements DataAwareRule, ValidationRule
{
    /**
     * The keys a reference to an entry holds.
     */
    private const array REFERENCE_KEYS = [
        'key',
        'version',
    ];

    /**
     * The keys of each type's value, and which of them hold a list of references, one reference, a
     * list of texts or a map of texts.
     */
    private const array SHAPES = [
        'toolkit' => [
            'keys' => [
                'tools',
                'includes',
            ],
            'referenceLists' => [
                'tools',
                'includes',
            ],
            'references' => [],
            'textLists' => [],
            'textMaps' => [],
        ],
        'tool' => [
            'keys' => [
                'step',
                'programs',
                'arguments',
                'group',
            ],
            'referenceLists' => [],
            'references' => [
                'step',
            ],
            'textLists' => [
                'arguments',
            ],
            'textMaps' => [
                'programs',
            ],
        ],
        'step' => [
            'keys' => [
                'requires',
                'platforms',
                'source',
                'recipeDigest',
                'inputs',
            ],
            'referenceLists' => [
                'requires',
            ],
            'references' => [],
            'textLists' => [
                'platforms',
            ],
            'textMaps' => [],
        ],
    ];

    /**
     * @var array<string, mixed>
     */
    private array $data = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getRules(ValidationPath $path): array
    {
        return [
            'array',
            $this,
        ];
    }

    /**
     * {@inheritDoc}
     *
     * @param  array<string, mixed>  $data
     * @return static
     */
    #[Override]
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $hasShape = $this->typeBeside($attribute)->filter(
            static fn (EntryType $type): bool => is_array($value) && self::hasShape($type, $value),
        );

        if ($hasShape->isEmpty()) {
            $fail(__('toolkits.refused.definition_keys'));
        }
    }

    /**
     * The type given beside the checked value, as text or as its case.
     *
     * @param  string  $attribute
     * @return Option<EntryType>
     */
    private function typeBeside(string $attribute): Option
    {
        $typePath = preg_replace('/value$/', 'type', $attribute);
        $type = data_get($this->data, $typePath);

        if ($type instanceof EntryType) {
            return new Some($type);
        }

        return Option::fromValue($type)->filter(is_string(...))->flatMap(self::typeNamed(...));
    }

    /**
     * The type the text names; none for a text that names no type.
     *
     * @param  string  $text
     * @return Option<EntryType>
     */
    private static function typeNamed(string $text): Option
    {
        return Option::fromValue(EntryType::tryFrom($text));
    }

    /**
     * Refuses a value that does not hold exactly the keys of the type.
     *
     * @param  EntryType  $type
     * @param  array<string, mixed>  $value
     * @return void
     *
     * @throws ToolkitRefused
     */
    public static function assertKeys(EntryType $type, array $value): void
    {
        if (! self::hasShape($type, $value)) {
            throw ToolkitRefused::definitionKeys();
        }
    }

    /**
     * Whether the value holds exactly the keys of the type, and each reference in it exactly a key and a version.
     *
     * @param  EntryType  $type
     * @param  array<string, mixed>  $value
     * @return bool
     */
    private static function hasShape(EntryType $type, array $value): bool
    {
        $shape = self::SHAPES[$type->value];

        if (! self::hasExactly($value, $shape['keys'])) {
            return false;
        }

        foreach ($shape['references'] as $key) {
            if (! self::isReference($value[$key])) {
                return false;
            }
        }

        foreach ($shape['referenceLists'] as $key) {
            if (! self::isListOf($value[$key], self::isReference(...))) {
                return false;
            }
        }

        foreach ($shape['textLists'] as $key) {
            if (! self::isListOf($value[$key], self::isText(...))) {
                return false;
            }
        }

        foreach ($shape['textMaps'] as $key) {
            if (! self::isTextMap($value[$key])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the value is a list whose every item passes the test.
     *
     * @param  mixed  $value
     * @param  callable(mixed): bool  $test
     * @return bool
     */
    private static function isListOf(mixed $value, callable $test): bool
    {
        return is_array($value) && array_is_list($value) && array_all($value, $test);
    }

    /**
     * Whether the value is a map of texts by name.
     */
    private static function isTextMap(mixed $value): bool
    {
        return is_array($value) && array_all($value, self::isNamedText(...));
    }

    /**
     * Whether an item of a map is a text under a name.
     */
    private static function isNamedText(mixed $text, mixed $name): bool
    {
        return is_string($name) && is_string($text);
    }

    /**
     * Whether the value is a text.
     */
    private static function isText(mixed $value): bool
    {
        return is_string($value);
    }

    /**
     * Whether the value is a reference: a map of exactly a key and a version.
     */
    private static function isReference(mixed $value): bool
    {
        return is_array($value) && self::hasExactly($value, self::REFERENCE_KEYS);
    }

    /**
     * Whether the map holds exactly these keys.
     *
     * @param  array<array-key, mixed>  $value
     * @param  list<string>  $keys
     * @return bool
     */
    private static function hasExactly(array $value, array $keys): bool
    {
        $held = array_keys($value);

        sort($held);
        sort($keys);

        return $held === $keys;
    }
}
