<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Support\ScanCache\DomainFileReader;

/**
 * One write of a model method outside its own row: where it is, what it does and the call that does it.
 */
final readonly class ModelWrite
{
    public function __construct(
        public string $path,
        public int $line,
        public string $type,
        public string $method,
        public string $form,
        public string $evidence,
    ) {}

    /**
     * The frozen lists' name for its method, Class::method.
     */
    public function key(): string
    {
        return "{$this->type}::{$this->method}";
    }

    /**
     * The owner of the code it is in: Core for app, or the package's folder under domain.
     */
    public function area(): string
    {
        $domainFolder = DomainFileReader::domainFolderOf($this->path);

        if (str_starts_with($this->path, 'app/')) {
            return 'Core';
        }

        if ($domainFolder === '') {
            return $this->path;
        }

        return $domainFolder;
    }

    /**
     * Its file and line, for sorting.
     *
     * @return array{string, int}
     */
    public function location(): array
    {
        return [
            $this->path,
            $this->line,
        ];
    }

    /**
     * @return string
     */
    public function line(): string
    {
        return "{$this->path}:{$this->line} {$this->key()} {$this->form}: {$this->evidence}";
    }
}
