<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignSubjects\Domain\Zebras;

use App\Engine\Settings\Contracts\Settings;
use Illuminate\Support\Facades\DB;

/**
 * Knows where a zebra sleeps.
 */
final class ZebraReader
{
    public function addressOf(string $stableId): string
    {
        return route('stables.show', 'one');
    }

    public function stableIdOf(): string
    {
        return __('stables.title');
    }

    public function mostIn(Settings $settings): int
    {
        return $settings->numberOf('stables.most');
    }

    public function count(): int
    {
        return DB::table('stables')->count();
    }
}
