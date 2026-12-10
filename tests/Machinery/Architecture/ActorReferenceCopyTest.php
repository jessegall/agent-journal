<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ActorReferenceCopyScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * ActorReference::of is given an actor, never a reference: a reference passed to it only comes back as a copy of
 * itself, so the reference is used as it is.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the app and the domains.')]
final class ActorReferenceCopyTest extends TestCase
{
    public function test_a_reference_given_to_of_is_found_whether_a_variable_or_a_commands_dispatcher_and_an_actor_passes(): void
    {
        $found = ArchitectureTester::findings(ActorReferenceCopyScan::class,
            [dirname(__DIR__).'/Fixtures/ActorReferenceCopies/ActorReferenceCopy.php'],
        );

        $this->assertSame([18, 26], array_column($found, 'line'));
    }

    public function test_no_code_copies_a_reference(): void
    {
        $copies = [];

        foreach (ArchitectureTester::findingsInFolders(ActorReferenceCopyScan::class, [app_path(), ...DomainFileReader::domainCode()]) as $path => $findings) {
            foreach ($findings as $finding) {
                $copies[] = substr($path, strlen(base_path()) + 1).":{$finding['line']}";
            }
        }

        $this->assertNoResults($copies, "ActorReference::of is given an ActorReference; use the reference as it is:\n"
            .implode("\n", $copies));
    }
}
