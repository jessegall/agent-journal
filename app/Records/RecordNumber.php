<?php

declare(strict_types=1);

namespace App\Records;

final readonly class RecordNumber
{
    public function __construct(public string $groupId, public int $number) {}
}
