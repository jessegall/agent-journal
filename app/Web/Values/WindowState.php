<?php

declare(strict_types=1);

namespace App\Web\Values;

final readonly class WindowState
{
    /**
     * @param  array<string, mixed>  $fields
     * @param  array<string, array<string, mixed>>  $slots
     */
    public function __construct(public array $fields, private array $slots) {}

    /** @return array<string, mixed> */
    public function fieldsFor(string $path): array
    {
        return $this->slots[$path] ?? [];
    }
}
