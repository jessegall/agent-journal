<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * One property a model's Resource holds: a column or a relation of the model, as the Resource declares it.
 */
final readonly class ResourceProperty
{
    /**
     * @param  string  $name  the property's name, the column or relation in camel case
     * @param  string  $type  the declared type, a short class name or a PHP type
     * @param  string  $documentedType  the type its @param line gives, when it says more than the declared type
     * @param  list<string>  $imports  the full names of the classes its types and attributes name
     * @param  string|null  $collectionOf  the short name of the Resource a to-many relation holds
     * @param  string|null  $relatedModel  the full name of the model a relation holds, none for a column
     */
    public function __construct(
        public string $name,
        public string $type,
        public string $documentedType,
        public array $imports,
        public string|null $collectionOf = null,
        public string|null $relatedModel = null,
    ) {}

    /**
     * The short name of the model a relation holds; none for a column.
     */
    public function relatedModelName(): string|null
    {
        if ($this->relatedModel === null) {
            return null;
        }

        return class_basename($this->relatedModel);
    }
}
