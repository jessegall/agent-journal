<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

/**
 * Which models a file of one domain names as their resources: every model of another domain that has a resource.
 */
final readonly class ForeignResourceNameReader
{
    /**
     * @param  ResourceTypeMap  $resources
     * @param  array<string, string|null>  $domains  the domain folder of each model, by the model's full name
     * @param  TreeFile  $file
     * @param  string  $domain  the domain folder of the file
     */
    public function __construct(
        private ResourceTypeMap $resources,
        private array $domains,
        private TreeFile $file,
        private string $domain,
    ) {}

    /**
     * The resource the file names in place of the model; null for a model of its own domain or a class that is no model.
     */
    public function resourceOf(string $model): string|null
    {
        $modelDomain = $this->domains[$model] ?? null;

        if ($modelDomain === null || $modelDomain === $this->domain) {
            return null;
        }

        return $this->resources->resources[$model];
    }

    /**
     * The short name a doc comment of the file writes for the short name it wrote, importing the resource it names.
     */
    public function documentNameOf(string $name): string
    {
        $resource = $this->resourceOf($this->file->fullNameOf($name));

        if ($resource === null) {
            return $name;
        }

        if (! $this->file->sharesNamespaceWith($resource)) {
            $this->file->import($resource);
        }

        return ClassNameText::shortName($resource);
    }
}
