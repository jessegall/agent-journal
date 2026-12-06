<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

enum NumberedName: string
{
    case Agent = 'Agent';
    case Chat = 'Chat';

    public function withNumber(int $number): string
    {
        return "{$this->value} {$number}";
    }
}
