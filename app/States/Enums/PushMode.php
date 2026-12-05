<?php

declare(strict_types=1);

namespace App\States\Enums;

enum PushMode
{
    case Activate;
    case Focus;
    case Resume;
}
