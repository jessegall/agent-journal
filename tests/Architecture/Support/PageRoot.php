<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

/**
 * One top-level prop a page class declares: where it is written, the resolver that builds it and the Data classes its
 * type names.
 */
final readonly class PageRoot
{
    /**
     * @param  class-string|null  $resolver
     * @param  list<string>  $dataTypes
     */
    public function __construct(
        public string $name,
        public string $owner,
        public string $file,
        public int $line,
        public string|null $resolver,
        public array $dataTypes,
    ) {}

    public function location(): string
    {
        return PageSelectionScan::relative($this->file).":{$this->line}";
    }
}
