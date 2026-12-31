<?php

declare(strict_types=1);

namespace Domain\Artifacts\Release;

/**
 * The classes and ids the styles and elements of a screen name, so the others can go.
 */
final class Named
{
    /**
     * @var array<string, true>
     */
    private array $ids = [];

    /**
     * @var array<string, true>
     */
    private array $classes = [];

    /**
     * @var array<string, true>
     */
    private array $asked = [];

    /**
     * Notes the id as named.
     */
    public function id(string $id): void
    {
        $this->ids[$id] = true;
    }

    /**
     * Notes a class that a selector may match.
     */
    public function class(string $name): void
    {
        $this->classes[$name] = true;
    }

    /**
     * Notes an attribute a selector asks by its value, which every value of it may answer.
     */
    public function attributeAsked(string $attribute): void
    {
        $this->asked[$attribute] = true;
    }

    /**
     * Whether a selector may match the id.
     */
    public function isId(string $id): bool
    {
        return isset($this->ids[$id]) || $this->isAsked('id');
    }

    /**
     * Whether a selector may match the class.
     */
    public function isClass(string $name): bool
    {
        return isset($this->classes[$name]) || $this->isAsked('class');
    }

    /**
     * Whether a selector asks the attribute by its value.
     */
    private function isAsked(string $attribute): bool
    {
        return isset($this->asked[$attribute]);
    }
}
