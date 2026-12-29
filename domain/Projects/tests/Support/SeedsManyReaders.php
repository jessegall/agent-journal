<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use Domain\Projects\Enums\CheckoutRole;
use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Has more agents read a folder than one query may give.
 */
trait SeedsManyReaders
{
    /**
     * Has so many other agents read the folder of the checkout.
     */
    #[WritesRecords('more checkouts than a command makes in the time of a test')]
    private function fillWithReaders(ProjectCheckout $checkout, int $count): void
    {
        $actors = array_map(static fn (): array => [
            'id' => strtolower((string) Str::ulid()),
            'created_at' => now(),
            'updated_at' => now(),
        ], range(1, $count));

        $readers = array_map(static fn (array $actor): array => [
            ...$checkout->getAttributes(),
            'id' => strtolower((string) Str::ulid()),
            'actor_id' => $actor['id'],
            'shared_from_id' => $checkout->id,
            'role' => CheckoutRole::Reader->value,
        ], $actors);

        DB::table('actors')->insert($actors);
        DB::table('project_checkouts')->insert($readers);
    }
}
