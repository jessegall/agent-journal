<?php

declare(strict_types=1);

namespace Tests\Unit\Processes;

use App\Sessions\Data\ProcessGrants;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellPattern;
use App\Shell\Dtos\ShellPermissions;
use App\Shell\Enums\ShellClass;
use Tests\TestCase;

/**
 * Each role runs only what its permissions and ceiling allow; denies heartbeat allows and revocations narrow the next
 * admission.
 */
final class ShellPermissionsTest extends TestCase
{
    public function test_a_read_only_helper_reads_and_uses_git_but_never_writes_or_checks(): void
    {
        $helper = ShellPermissions::granted('role:read-only', ProcessGrants::readingOnly());

        $this->assertTrue(
            $helper->admits(ShellClassSet::of(ShellClass::Read, ShellClass::VersionControl), ['git', 'status']),
        );
        $this->assertFalse($helper->admits(ShellClassSet::of(ShellClass::Write), ['touch', 'a']));
        $this->assertFalse(
            $helper->admits(
                ShellClassSet::of(ShellClass::Read, ShellClass::Verification),
                ['phpstan', 'analyse'],
            ),
        );
    }

    public function test_an_exact_allow_admits_only_that_invocation(): void
    {
        $helper = ShellPermissions::granted('role:read-only', ProcessGrants::readingOnly())->allowing(
            ShellPattern::exact('curl', '--head', 'https://example.org/'),
        );
        $network = ShellClassSet::of(ShellClass::Network);

        $this->assertTrue($helper->admits($network, ['curl', '--head', 'https://example.org/']));
        $this->assertFalse($helper->admits($network, ['curl', '--head', 'https://example.com/']));
        $this->assertFalse(
            $helper->admits(
                ShellClassSet::of(ShellClass::Network, ShellClass::Write),
                ['curl', '-o', 'page', 'https://example.org/'],
            ),
        );
    }

    public function test_an_allow_never_lifts_the_read_only_ceiling(): void
    {
        $helper = ShellPermissions::granted(
            'role:read-only',
            ProcessGrants::readingOnly(),
        )->allowing(ShellPattern::exact('touch', 'notes.txt'));

        $this->assertFalse($helper->admits(ShellClassSet::of(ShellClass::Write), ['touch', 'notes.txt']));
    }
}
