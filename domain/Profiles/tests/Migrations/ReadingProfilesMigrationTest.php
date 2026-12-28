<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Migrations;

use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Profiles/database/migrations/2027_02_12_107500_let_the_built_in_readers_only_read.php')]
final class ReadingProfilesMigrationTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_the_kept_readers_only_read_unless_a_user_chose_their_tools(): void
    {
        $this->actor();

        $kept = $this->shippedAs('researcher', []);
        $chosen = $this->shippedAs('reviewer', ['tools' => ['read', 'write']]);
        $own = $this->profile([])->id;

        $path = 'domain/Profiles/database/migrations/2027_02_12_107500_let_the_built_in_readers_only_read.php';
        $migration = require base_path($path);

        $migration->up();

        $this->assertSame([true, false, false], [
            $this->onlyReads($kept),
            $this->onlyReads($chosen),
            $this->onlyReads($own),
        ]);

        $migration->down();

        $this->assertFalse($this->onlyReads($kept));
    }

    /**
     * A profile with the access that came with the journal under the key, by its id.
     *
     * @param  string  $key
     * @param  array<string, list<string>>  $access
     * @return string
     */
    #[WritesRecords('built-in profiles as an earlier version made them')]
    private function shippedAs(string $key, array $access): string
    {
        $id = $this->profile(['access' => $access])->id;

        Profile::query()->whereKey($id)->update(['shipped_key' => $key]);

        return $id;
    }

    /**
     * Whether the agents of the profile only read.
     */
    private function onlyReads(string $id): bool
    {
        return Profile::query()->findOrFail($id)->access->onlyReads;
    }
}
