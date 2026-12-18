<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelConstructorArgumentValidator;

use App\Engine\Data\JournalData;

final class ShadeData extends JournalData
{
    public function __construct(public readonly string $name) {}
}
