<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationRefused;
use BackedEnum;

/**
 * One JSON object of an integration manifest, read member by member: each read checks the member's type and refuses
 * the module with the member's path, and an object may hold only the members its declaration reads.
 */
final readonly class ManifestFields
{
    /**
     * @param  array<string, mixed>  $members
     */
    private function __construct(public string $module, public string $path, private array $members) {}

    /**
     * @param  array<array-key, mixed>  $members
     */
    public static function of(string $module, array $members, string $path = ''): self
    {
        if (array_is_list($members) && $members !== []) {
            throw IntegrationRefused::field($module, $path === '' ? '/' : $path, 'it is a list, not an object');
        }

        /**
         * @var array<string, mixed> $members
         */
        return new self($module, $path, $members);
    }

    /**
     * Refuses a member the declaration does not know, so a misspelled member never passes unread.
     *
     * @param  list<string>  $known
     */
    public function onlyMembers(array $known): void
    {
        foreach (array_keys($this->members) as $name) {
            if (! in_array($name, $known, true)) {
                throw $this->refusal((string) $name, 'it is not a member of this declaration');
            }
        }
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, $this->members);
    }

    public function string(string $name): string
    {
        $value = $this->members[$name] ?? throw $this->refusal($name, 'it is missing');

        if (! is_string($value) || $value === '') {
            throw $this->refusal($name, 'it is not a text');
        }

        return $value;
    }

    public function matching(string $name, string $pattern, string $shape): string
    {
        $value = $this->string($name);

        if (preg_match($pattern, $value) !== 1) {
            throw $this->refusal($name, "it is not {$shape}");
        }

        return $value;
    }

    public function integer(string $name): int
    {
        $value = $this->members[$name] ?? throw $this->refusal($name, 'it is missing');

        if (! is_int($value)) {
            throw $this->refusal($name, 'it is not a whole number');
        }

        return $value;
    }

    public function boolean(string $name): bool
    {
        $value = $this->members[$name] ?? throw $this->refusal($name, 'it is missing');

        if (! is_bool($value)) {
            throw $this->refusal($name, 'it is not true or false');
        }

        return $value;
    }

    /**
     * @template T of BackedEnum
     *
     * @param  class-string<T>  $type
     * @return T
     */
    public function oneOf(string $name, string $type): BackedEnum
    {
        return $type::tryFrom($this->string($name)) ?? throw $this->refusal($name, 'it names no supported profile');
    }

    public function object(string $name): self
    {
        $value = $this->members[$name] ?? throw $this->refusal($name, 'it is missing');

        if (! is_array($value)) {
            throw $this->refusal($name, 'it is not an object');
        }

        return self::of($this->module, $value, $this->pathOf($name));
    }

    /**
     * @return list<string>
     */
    public function texts(string $name): array
    {
        $value = $this->members[$name] ?? throw $this->refusal($name, 'it is missing');

        if (! is_array($value) || ! array_is_list($value)) {
            throw $this->refusal($name, 'it is not a list');
        }

        foreach ($value as $index => $item) {
            if (! is_string($item) || $item === '') {
                throw $this->refusal("{$name}/{$index}", 'it is not a text');
            }
        }

        /**
         * @var list<non-empty-string> $value
         */
        return $value;
    }

    /**
     * Each object of a list member; an optional list that is absent holds none.
     *
     * @return list<self>
     */
    public function objects(string $name): array
    {
        if (! $this->has($name)) {
            return [];
        }

        $value = $this->members[$name];

        if (! is_array($value) || ! array_is_list($value)) {
            throw $this->refusal($name, 'it is not a list');
        }

        $objects = [];

        foreach ($value as $index => $item) {
            if (! is_array($item)) {
                throw $this->refusal("{$name}/{$index}", 'it is not an object');
            }

            $objects[] = self::of($this->module, $item, $this->pathOf("{$name}/{$index}"));
        }

        return $objects;
    }

    /**
     * The texts of an object member by name, such as an address set or a route set.
     *
     * @return array<string, string>
     */
    public function textsByName(string $name): array
    {
        $object = $this->object($name);
        $texts = [];

        foreach (array_keys($object->members) as $member) {
            $texts[(string) $member] = $object->string((string) $member);
        }

        return $texts;
    }

    /**
     * The names of this object's members, for a declaration keyed by its member names, such as an action's outputs.
     *
     * @return list<string>
     */
    public function names(): array
    {
        return array_map(strval(...), array_keys($this->members));
    }

    /**
     * The member as it was written, for a declaration that keeps a JSON value as data, such as a request body.
     *
     * @return array<array-key, mixed>
     */
    public function data(string $name): array
    {
        $value = $this->members[$name] ?? throw $this->refusal($name, 'it is missing');

        if (! is_array($value)) {
            throw $this->refusal($name, 'it is not an object or a list');
        }

        return $value;
    }

    public function refusal(string $name, string $reason): IntegrationRefused
    {
        return IntegrationRefused::field($this->module, $this->pathOf($name), $reason);
    }

    private function pathOf(string $name): string
    {
        return "{$this->path}/{$name}";
    }
}
