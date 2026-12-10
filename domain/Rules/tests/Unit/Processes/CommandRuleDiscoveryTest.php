<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Unit\Processes;

use App\Domains\DomainEntry;
use App\Shell\Data\ShellRule;
use App\Shell\Enums\ScopeType;
use App\Shell\ShellRuleRegistry;
use Domain\Rules\RulesDomain;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Deprecated\TestCase;

/**
 * A module declares its own programs through CommandRuleProvider; the domain foundation hands them to Core without
 * Core importing the module, and Core holds them for review.
 */
final class CommandRuleDiscoveryTest extends TestCase
{
    protected static function bootedDomains(): array
    {
        // The notes module requires the rules domain, which its entry checks as it is read.
        return [RulesDomain::class];
    }

    public function test_a_test_module_declares_its_program_and_it_waits_for_review(): void
    {
        $held = ShellRuleRegistry::from(DomainEntry::fromClass(NotesDomain::class)->commandRules())->awaitingReview();

        $notes = array_values(
            array_filter($held, fn (ShellRule $rule): bool => $rule->id === 'notes.notes-cli.list'),
        );

        $this->assertCount(1, $notes);
        $this->assertSame(ScopeType::Module, $notes[0]->scope->type);
        $this->assertSame('notes-cli', $notes[0]->program->family);
    }
}
