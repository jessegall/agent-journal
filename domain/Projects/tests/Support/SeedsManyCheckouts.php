<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Seeds more worktree checkouts than a test has time to make, each a copy of one for an actor of its own.
 */
trait SeedsManyCheckouts
{
    /**
     * Writes that many copies of the checkout, due to be measured now, and gives back their actors.
     *
     * @return list<string>
     */
    #[WritesRecords('more copies than a test has time to make')]
    private function copiesOf(ProjectCheckout $checkout, int $count): array
    {
        $row = (array) DB::table('project_checkouts')->where('id', $checkout->id)->first();
        $rows = [];

        foreach (range(1, $count) as $ignored) {
            $rows[] = [...$row, 'id' => self::newId(), 'actor_id' => self::newId(), 'measure_due_at' => now()];
        }

        DB::table('project_checkouts')->insert($rows);

        return array_column($rows, 'actor_id');
    }

    private static function newId(): string
    {
        return strtolower((string) Str::ulid());
    }
}
