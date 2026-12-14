<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelMutationArgumentValidator;

use App\Engine\Data\JournalData;

final class LampData extends JournalData
{
    public function __construct(public readonly string $name) {}
}
