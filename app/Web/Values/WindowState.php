<?php

declare(strict_types=1);

namespace App\Web\Values;

final readonly class WindowState
{
    /**
     * @param  array<string, mixed>  $fields
     */
    public function __construct(public array $fields) {}
}
