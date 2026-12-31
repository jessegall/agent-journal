<?php

declare(strict_types=1);

namespace Domain\Loans;

use App\Http\Doors\OnlyOpen;
use App\Engine\Marks\Attributes\Shown;

#[Shown]
final class Marked
{
    public const string DOOR = OnlyOpen::class;
}
