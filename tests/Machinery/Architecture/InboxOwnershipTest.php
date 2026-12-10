<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\InboxOwnershipScan;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

#[TimeLimit(seconds: 5, reason: 'It parses the inbox models and commands.')]
final class InboxOwnershipTest extends TestCase
{
    public function test_inboxes_do_not_name_an_owner_or_an_actors_default(): void
    {
        $folders = [app_path('Inboxes/Models'), app_path('Inboxes/Commands')];
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(InboxOwnershipScan::class, $folders) as $path => $lines) {
            foreach ($lines as $line) {
                $found[] = "{$path}:{$line}";
            }
        }

        $this->assertNoResults($found);
    }

    public function test_actor_specific_names_are_found_and_the_label_passes(): void
    {
        $fixture = base_path('tests/Fixtures/InboxOwnership/InboxName.php');

        $actual = ArchitectureTester::findingsByFile(InboxOwnershipScan::class, [$fixture]);
        $this->assertSame(
            [$fixture => [9, 11]],
            $actual,
        );
    }
}
