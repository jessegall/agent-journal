<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Commands\CommandRules;

use App\Bus\Contracts\CommandClassifier;
use App\CommandRules\CommandRuleRegistry;
use App\CommandRules\Commands\ApproveRuleBundle\ApproveRuleBundleCommand;
use App\CommandRules\Data\CommandRule;
use App\CommandRules\Data\RuleBundle;
use App\CommandRules\Exceptions\ApprovalRefused;
use App\Processes\Data\ExecutionContext;
use App\Processes\Enums\ShellDialect;
use App\Support\DomainEntry;
use App\Support\Syntax\TreeParser;
use Domain\Rules\RulesDomain;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A module's rule bundle classifies commands only once the owner activates its exact digest; a changed bundle cannot
 * be activated with the old digest.
 */
#[TestsCommand(ApproveRuleBundleCommand::class)]
final class ApproveRuleBundleTest extends TestCase
{
    use RefreshHookDatabase;

    /**
     * Rules, which the Notes test module requires.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(RulesDomain::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        // A bundle is approved in the local project, which the owner's every-project view writes to.
        $this->journal->owner();
        $this->localProject();
    }

    public function test_a_module_bundle_classifies_only_after_the_owner_activates_its_exact_digest(): void
    {
        $bundle = $this->installNotes(1);
        $this->assertFalse($this->isKnown('notes-cli list'));

        $this->journal->asOwner(new ApproveRuleBundleCommand($bundle->module, $bundle->version, $bundle->digest()));
        $this->assertTrue($this->isKnown('notes-cli list'));

        $this->installNotes(2);
        $this->assertFalse($this->isKnown('notes-cli list'));
    }

    public function test_a_changed_bundle_cannot_be_activated_with_the_old_digest(): void
    {
        $old = $this->installNotes(1);
        $this->installNotes(2);

        $this->assertThrows(
            fn () => $this->journal->asOwner(new ApproveRuleBundleCommand($old->module, $old->version, $old->digest())),
            ApprovalRefused::class,
        );
    }

    /**
     * Installs the notes test module's bundle, its rules at the given revision, as the start-up registry.
     */
    private function installNotes(int $revision): RuleBundle
    {
        $rules = array_map(
            fn (CommandRule $rule): CommandRule => $rule->ownedBy($rule->scope, $revision),
            DomainEntry::fromClass(NotesDomain::class)->commandRules(),
        );

        $registry = CommandRuleRegistry::from($rules);
        $this->app->instance(CommandRuleRegistry::class, $registry);

        return $registry->bundles()[0];
    }

    private function isKnown(string $line): bool
    {
        // A fresh classifier reads the approvals anew, as the owner who reads the local project's rules.
        $this->app->forgetScopedInstances();
        $this->journal->reselect();
        $tree = $this->app->make(TreeParser::class)->parse($line, ShellDialect::Bash);

        $classifier = $this->app->make(CommandClassifier::class);

        return $classifier->classify($tree, ExecutionContext::inFolder(base_path()))->isKnown();
    }
}
