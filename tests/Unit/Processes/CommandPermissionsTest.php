<?php

declare(strict_types=1);

namespace Tests\Unit\Processes;

use App\CommandRules\Data\CommandClassSet;
use App\CommandRules\Data\CommandPattern;
use App\CommandRules\Data\CommandPermissions;
use App\CommandRules\Enums\CommandClass;
use App\Sessions\Data\ProcessGrants;
use Tests\TestCase;

/**
 * Each role runs only what its permissions and ceiling allow; denies heartbeat allows and revocations narrow the next
 * admission.
 */
final class CommandPermissionsTest extends TestCase
{
    public function test_a_read_only_helper_reads_and_uses_git_but_never_writes_or_checks(): void
    {
        $helper = CommandPermissions::granted('role:read-only', ProcessGrants::readingOnly());

        $this->assertTrue(
            $helper->admits(CommandClassSet::of(CommandClass::Read, CommandClass::VersionControl), ['git', 'status']),
        );
        $this->assertFalse($helper->admits(CommandClassSet::of(CommandClass::Write), ['touch', 'a']));
        $this->assertFalse(
            $helper->admits(
                CommandClassSet::of(CommandClass::Read, CommandClass::Verification),
                ['phpstan', 'analyse'],
            ),
        );
    }

    public function test_an_exact_allow_admits_only_that_invocation(): void
    {
        $helper = CommandPermissions::granted('role:read-only', ProcessGrants::readingOnly())->allowing(
            CommandPattern::exact('curl', '--head', 'https://example.org/'),
        );
        $network = CommandClassSet::of(CommandClass::Network);

        $this->assertTrue($helper->admits($network, ['curl', '--head', 'https://example.org/']));
        $this->assertFalse($helper->admits($network, ['curl', '--head', 'https://example.com/']));
        $this->assertFalse(
            $helper->admits(
                CommandClassSet::of(CommandClass::Network, CommandClass::Write),
                ['curl', '-o', 'page', 'https://example.org/'],
            ),
        );
    }

    public function test_an_allow_never_lifts_the_read_only_ceiling(): void
    {
        $helper = CommandPermissions::granted(
            'role:read-only',
            ProcessGrants::readingOnly(),
        )->allowing(CommandPattern::exact('touch', 'notes.txt'));

        $this->assertFalse($helper->admits(CommandClassSet::of(CommandClass::Write), ['touch', 'notes.txt']));
    }
}
