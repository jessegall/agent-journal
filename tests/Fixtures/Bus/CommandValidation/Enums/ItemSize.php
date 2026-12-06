<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\CommandValidation\Enums;

enum ItemSize: string
{
    case Small = 'small';
    case Large = 'large';
}
