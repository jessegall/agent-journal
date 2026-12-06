<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Policies;

use App\Access\Contracts\Policy;
use Tests\Fixtures\Modules\DispatchFixture\Models\DispatchRecord;

/**
 * Who may run the decks commands: every granted actor, so the grants decide.
 */
final readonly class DispatchFixturePolicy implements Policy
{
    public static function model(): string
    {
        return DispatchRecord::class;
    }
}
