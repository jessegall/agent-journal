<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\Models\RemovedText;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('database/migrations/2027_02_12_112304_keep_the_latest_removal_of_each_text.php')]
final class KeepLatestRemovedTextMigrationTest extends EngineTestCase
{
    #[WritesRecords('repeated removals of a text from the previous schema')]
    public function test_the_upgrade_keeps_each_keys_last_removal_and_its_actor(): void
    {
        $actor = $this->actor();
        $other = $this->newActor();
        $path = 'database/migrations/2027_02_12_112304_keep_the_latest_removal_of_each_text.php';
        $migration = require base_path($path);

        $migration->down();
        $old = (string) Str::ulid();
        $new = (string) Str::ulid();

        DB::table('removed_texts')->insert([
            [
                'id' => $old,
                'key' => 'rules/one',
                'actor_id' => $actor->actorId(),
            ],
            [
                'id' => $new,
                'key' => 'rules/one',
                'actor_id' => $other->actorId(),
            ],
            [
                'id' => (string) Str::ulid(),
                'key' => 'rules/two',
                'actor_id' => $actor->actorId(),
            ],
        ]);
        $migration->up();

        $removals = RemovedText::query()->orderBy('key')->get();

        $this->assertSame(['rules/one', 'rules/two'], $removals->pluck('key')->all());
        $this->assertSame([$other->actorId(), $actor->actorId()], $removals->pluck('actor_id')->all());
        $this->assertSame($new, $removals->firstOrFail()->id);
    }
}
