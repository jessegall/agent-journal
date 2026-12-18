<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * One attribute of an element of a Vue template, as it is written: its name with any : @ # or v- in front, and its value,
 * none for an attribute without one.
 */
final readonly class VueAttribute
{
    public function __construct(
        public string $name,
        public string|null $value,
        public int $start,
        public int $end,
    ) {}

    /**
     * Whether the value is code: a bound value, a listener or a directive.
     */
    public function isBound(): bool
    {
        return preg_match('/^(?::|@|#|v-)/', $this->name) === 1;
    }

    /**
     * Whether the attribute listens to an event.
     */
    public function isListener(): bool
    {
        return str_starts_with($this->name, '@') || str_starts_with($this->name, 'v-on:');
    }

    /**
     * Whether the attribute is a directive that is no plain bound value or listener, such as v-if, v-model or a slot's name.
     */
    public function isDirective(): bool
    {
        return ! $this->isLongForm() && preg_match('/^(?:v-|#)/', $this->name) === 1;
    }

    /**
     * Whether it is long form.
     */
    private function isLongForm(): bool
    {
        return str_starts_with($this->name, 'v-bind:') || str_starts_with($this->name, 'v-on:');
    }

    /**
     * The attribute's name without what binds it and without its modifiers: class for :class, click for @click.stop.
     */
    public function plainName(): string
    {
        $withoutPrefix = (string) preg_replace('/^(?:v-bind:|v-on:|:|@|#)/', '', $this->name);

        return explode('.', $withoutPrefix)[0];
    }

    /**
     * The style classes the value names, one per word; none for an attribute without a value.
     *
     * @return list<string>
     */
    public function classes(): array
    {
        if ($this->value === null) {
            return [];
        }

        return StyleClassReader::split($this->value);
    }

    /**
     * The attribute as it stands in a template.
     */
    public function written(): string
    {
        if ($this->value === null) {
            return $this->name;
        }

        $quote = str_contains($this->value, '"') ? "'" : '"';

        return "{$this->name}={$quote}{$this->value}{$quote}";
    }
}
