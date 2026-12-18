<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Records\Attributes\DecodesAnyJson;
use Domain\Integrations\Enums\ManifestProblem;
use Domain\Integrations\Exceptions\ManifestRefused;
use stdClass;

/**
 * Checks the JSON of a service file before it is read into its Data: every name written plainly and once, none
 * unknown or missing, and every value of its exact type.
 */
final readonly class IntegrationManifestShape
{
    /**
     * The deepest the JSON of a service file nests.
     */
    public const int DEPTH_LIMIT = 8;

    /**
     * The fields of a service's sign-in and their types.
     */
    private const array SIGN_IN = [
        'format' => 'string',
        'identity' => 'string',
        'subject' => 'string',
        'login' => 'string',
        'cli' => 'boolean',
    ];

    /**
     * The fields of a read a service declares and their types.
     */
    private const array TOOL = [
        'key' => 'string',
        'type' => 'string',
        'purpose' => 'string',
        'source' => 'string',
        'title' => 'string',
        'detail' => 'string',
    ];

    /**
     * The fields of a service's pages and their types.
     */
    private const array PAGES = [
        'connect' => 'string',
        'lists' => [
            'string',
        ],
    ];

    /**
     * The fields of a service file and their types: a type name, an object's fields, or a list of one type.
     */
    private const array SERVICE = [
        'version' => 'integer',
        'key' => 'string',
        'name' => 'string',
        'host' => 'string',
        'signIn' => self::SIGN_IN,
        'tools' => [
            self::TOOL,
        ],
        'pages' => self::PAGES,
    ];

    /**
     * Refuses the text at its first fault.
     */
    #[DecodesAnyJson]
    public function validate(string $text): void
    {
        if (! json_validate($text, self::DEPTH_LIMIT)) {
            throw ManifestRefused::at('document', ManifestProblem::Syntax);
        }

        new ManifestNameScanner($text)->scan();

        $decoded = json_decode($text, false, self::DEPTH_LIMIT, JSON_THROW_ON_ERROR);

        $this->assertValue($decoded, self::SERVICE, 'document');
    }

    /**
     * Refuses a value that is not of the shape at the field.
     *
     * @param  mixed  $value
     * @param  string|array<int|string, mixed>  $shape
     * @param  string  $field
     */
    private function assertValue(mixed $value, string|array $shape, string $field): void
    {
        if (is_string($shape)) {
            $this->assertType($value, $shape, $field);
        } elseif (array_is_list($shape)) {
            $this->assertList($value, $shape[0], $field);
        } else {
            $this->assertObject($value, $shape, $field);
        }
    }

    /**
     * Refuses a value that is not of the named type.
     */
    private function assertType(mixed $value, string $type, string $field): void
    {
        if (gettype($value) !== $type) {
            throw ManifestRefused::at($field, ManifestProblem::WrongType);
        }
    }

    /**
     * Refuses a value that is not a list, or holds an item not of the shape.
     *
     * @param  mixed  $value
     * @param  string|array<int|string, mixed>  $itemShape
     * @param  string  $field
     */
    private function assertList(mixed $value, string|array $itemShape, string $field): void
    {
        if (! is_array($value) || ! array_is_list($value)) {
            throw ManifestRefused::at($field, ManifestProblem::WrongType);
        }

        foreach ($value as $index => $item) {
            $this->assertValue($item, $itemShape, "{$field}.{$index}");
        }
    }

    /**
     * Refuses a value that is not an object with exactly the shape's fields, each of its type.
     *
     * @param  mixed  $value
     * @param  array<int|string, mixed>  $fields
     * @param  string  $field
     */
    private function assertObject(mixed $value, array $fields, string $field): void
    {
        if (! $value instanceof stdClass) {
            throw ManifestRefused::at($field, ManifestProblem::WrongType);
        }

        $given = get_object_vars($value);
        $unknown = array_diff_key($given, $fields);
        $missing = array_diff_key($fields, $given);

        $firstUnknown = array_key_first($unknown);
        $firstMissing = array_key_first($missing);

        if ($firstUnknown !== null) {
            throw ManifestRefused::at(self::fieldIn($field, $firstUnknown), ManifestProblem::UnknownName);
        }

        if ($firstMissing !== null) {
            throw ManifestRefused::at(self::fieldIn($field, $firstMissing), ManifestProblem::MissingName);
        }

        foreach ($fields as $name => $shape) {
            $this->assertValue($given[$name], $shape, self::fieldIn($field, $name));
        }
    }

    /**
     * The path of a field inside another; a field of the document is named alone.
     */
    private static function fieldIn(string $field, int|string $name): string
    {
        if ($field === 'document') {
            return "{$name}";
        }

        return "{$field}.{$name}";
    }
}
