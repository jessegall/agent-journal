<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

/**
 * What a file of one domain names a model or a resource of another domain: the contract its API gives back, or else the
 * resource.
 */
final readonly class ForeignResourceNameReader
{
    /**
     * @param  ResourceTypeMap  $resources
     * @param  array<string, string|null>  $domains  the domain folder of each model and resource, by its full name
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
     * The class the file names in place of the model or resource; null for one of its own domain and for any other class.
     */
    public function resourceOf(string $model): string|null
    {
        $modelDomain = $this->domains[$model] ?? null;

        if ($modelDomain === null || $modelDomain === $this->domain) {
            return null;
        }

        return $this->resources->foreignNameOf($model)->getOrElse(null);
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
