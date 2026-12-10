<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Dtos;

use App\Deprecated\Skills\Exceptions\SkillConditionInvalid;
use Spatie\LaravelData\Dto;

/**
 * One object of a condition document as written: its place in the document, its type and version, and its other
 * fields read by name. Reading it checks only that it is an object with a text type and a whole-number version.
 *
 * @deprecated
 */
final class ConditionNode extends Dto
{
    /**
     * @param  array<array-key, mixed>  $fields
     */
    private function __construct(
        public readonly string $path,
        public readonly string $type,
        public readonly int $version,
        private readonly array $fields,
    ) {}

    /**
     * @throws SkillConditionInvalid
     */
    public static function read(mixed $wire, string $path): self
    {
        self::assertObject($wire, $path);

        $type = $wire['type'] ?? null;
        $version = $wire['version'] ?? null;

        if (! self::isTypeText($type)) {
            throw SkillConditionInvalid::field("{$path}.type", 'is missing or not text');
        }

        if (! self::isVersionInteger($version)) {
            throw SkillConditionInvalid::field("{$path}.version", 'is missing or not a whole number');
        }

        return new self($path, $type, $version, $wire);
    }

    /**
     * Refuses a version other than the type's, and any field the type does not take.
     *
     * @param  list<string>  $fields
     *
     * @throws SkillConditionInvalid
     */
    public function assertShape(int $version, array $fields): void
    {
        if ($this->hasDifferentVersion($version)) {
            $problem = "is {$this->version}, which this type does not support";

            throw SkillConditionInvalid::field($this->at('version'), $problem);
        }

        foreach (array_keys($this->fields) as $field) {
            if (! $this->isAllowedField($field, $fields)) {
                throw SkillConditionInvalid::field($this->at((string) $field), 'is not a field of this type');
            }
        }
    }

    /**
     * Whether the node has the field at all.
     */
    public function hasField(string $name): bool
    {
        return array_key_exists($name, $this->fields);
    }

    /**
     * The field as written; a node without it is refused with the problem the caller names.
     *
     * @throws SkillConditionInvalid
     */
    public function field(string $name, string $missingProblem): mixed
    {
        if (! $this->hasField($name)) {
            throw SkillConditionInvalid::field($this->at($name), $missingProblem);
        }

        return $this->fields[$name];
    }

    /**
     * The place of one of the node's fields in the document, such as conditions.children[0].keys.
     */
    public function at(string $field): string
    {
        return "{$this->path}.{$field}";
    }

    /** @phpstan-assert array<array-key, mixed> $wire */
    private static function assertObject(mixed $wire, string $path): void
    {
        if (self::hasInvalidConditionObject($wire)) {
            throw SkillConditionInvalid::field($path, 'is not an object');
        }
    }

    /** @phpstan-assert-if-true string $type */
    private static function isTypeText(mixed $type): bool
    {
        return is_string($type);
    }

    /** @phpstan-assert-if-true int $version */
    private static function isVersionInteger(mixed $version): bool
    {
        return is_int($version);
    }

    private function hasDifferentVersion(int $version): bool
    {
        return $this->version !== $version;
    }

    /** @param  array<array-key, mixed>  $fields */
    private function isAllowedField(mixed $field, array $fields): bool
    {
        return in_array($field, ['type', 'version', ...$fields], true);
    }

    /** @phpstan-assert-if-false =array<array-key, mixed> $wire */
    private static function hasInvalidConditionObject(mixed $wire): bool
    {
        return ! is_array($wire) || array_is_list($wire) && $wire !== [];
    }
}
