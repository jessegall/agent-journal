<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\ImportRuleProposals\ImportRuleProposalsCommand;
use App\Deprecated\Shell\Data\RuleExample;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Enums\ProposalStatus;
use App\Deprecated\Shell\Enums\ShellClass;
use App\Deprecated\Shell\Exceptions\DeclarationInvalid;
use App\Deprecated\Shell\Models\ClassificationRule;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Shell\Models\RuleRevision;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Importing a declaration file makes proposals only; an invalid file is refused naming its fields.
 */
#[TestsCommand(ImportRuleProposalsCommand::class)]
final class ImportRuleProposalsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_importing_a_declaration_file_creates_only_proposals(): void
    {
        $file = json_encode(['declarations' => [[
            'request_id' => 'import-1',
            'evidence' => 'acme --help documents verify',
            'examples' => [RuleExample::positive('acme verify', ShellClassSet::of(ShellClass::Read))->toArray()],
            'rule' => AcmeDeclaration::verify()->toArray(),
        ]]], JSON_THROW_ON_ERROR);

        $receipts = $this->journal->runAsAgentId($this->journal->localAgentId('agent-1'), new ImportRuleProposalsCommand($file, projectSelectionKey: ProjectSelection::all()->key()))->receipts;

        $this->assertCount(1, $receipts);
        $this->assertSame(ProposalStatus::Pending, $receipts[0]->status);
        $proposal = RuleProposal::query()->findOrFail($receipts[0]->proposalId);
        $this->assertEquals(AcmeDeclaration::verify(), $proposal->revisions()->firstOrFail()->payload);
        $this->assertSame(0, ClassificationRule::query()->count());
        $this->assertSame(0, RuleRevision::query()->count());
    }

    public function test_an_invalid_declaration_file_is_refused_naming_its_fields(): void
    {
        $rule = AcmeDeclaration::verify()->toArray();
        $rule['purpose'] = 'harmless';
        $rule['contracts'][0]['exits']['branches'][0]['status'] = 300;
        $declaration = ['request_id' => 'import-1', 'evidence' => '', 'examples' => [], 'rule' => $rule];
        $file = json_encode(['declarations' => [$declaration]]);

        try {
            $this->journal->runAsAgentId($this->journal->localAgentId('agent-1'), new ImportRuleProposalsCommand((string) $file, projectSelectionKey: ProjectSelection::all()->key()));
            $this->fail('The broken file was imported.');
        } catch (DeclarationInvalid $refusal) {
            $this->assertCount(2, $refusal->fields);
            $this->assertStringContainsString('declarations.0.rule.purpose', implode(' ', $refusal->fields));
        }

        $this->assertSame(0, RuleProposal::query()->count());
    }
}
