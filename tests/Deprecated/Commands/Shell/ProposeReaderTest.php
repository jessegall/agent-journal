<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Processes\Models\ReaderRevision;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Deprecated\Shell\Commands\ProposeReader\ProposeReaderCommand;
use App\Deprecated\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Deprecated\Shell\Data\ReaderDefinition;
use App\Deprecated\Shell\Enums\RequestPauseReason;
use App\Deprecated\Shell\Enums\RequestStatus;
use App\Deprecated\Shell\Exceptions\ReaderDefinitionInvalid;
use App\Deprecated\Shell\Exceptions\ReaderProposalRefused;
use App\Deprecated\Shell\Models\ShellRequest;
use Tests\Fixtures\Agents\TestStart;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\ProcessOutputDisk;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An agent proposes a reader for its request, which is a draft that unlocks nothing; a definition without the summary
 * rule the contract requires, or for a declaration revision that is missing, is refused.
 */
#[TestsCommand(ProposeReaderCommand::class)]
final class ProposeReaderTest extends TestCase
{
    use RefreshHookDatabase;

    private TestStart $start;

    private const string OPERATION = 'acme verify';

    private const string SUMMARY_RULE = 'summary rule';

    private ShellRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->idleAgent('Test agent')->startSession('Test agent', 'Test agent');
        $this->start = $this->journal->testStartCalled('Test agent');

        ProcessOutputDisk::fake();
        $requestId = $this->journal->actAs('Test agent')->run(new OpenShellRequestCommand(
            operation: self::OPERATION,
            bindingDigest: str_repeat('a', 64),
            line: self::OPERATION,
            workingFolder: '/projects/acme',
            reason: RequestPauseReason::UnknownCommand,
            projectSelectionKey: ProjectSelection::all()->key(),
        ))->get()->id;
        $this->journal->actAs('Test agent')->run(
            new ProposeShellRuleCommand($requestId, 'request-1', AcmeDeclaration::proposedVerify()),
        );
        $this->request = ShellRequest::query()->findOrFail($requestId);
    }

    public function test_a_proposed_reader_is_a_draft_that_unlocks_nothing(): void
    {
        $revision = ReaderRevision::query()->findOrFail($this->proposeReader(1, $this->definition(hasSummary: true)));
        $this->assertFalse($revision->isProven());
        $this->assertSame($this->request->id, $revision->shell_request_id);
        $this->assertSame(1, $revision->declaration_revision);
        $this->assertSame(self::OPERATION, $revision->operation);
        $this->assertSame(RequestStatus::AwaitingSampleApproval, $this->request->refresh()->status);
    }

    public function test_a_definition_without_the_summary_rule_the_contract_requires_is_refused(): void
    {
        $this->journal->assertRefused(
            ReaderDefinitionInvalid::class,
            fn () => $this->proposeReader(1, $this->definition(hasSummary: false)),
            fn (ReaderDefinitionInvalid $refusal) => $this->assertStringContainsString(self::SUMMARY_RULE, $refusal->getMessage()),
        );
        $this->assertSame(0, ReaderRevision::query()->count());
    }

    public function test_a_reader_for_a_missing_declaration_revision_is_refused(): void
    {
        $this->journal->assertRefused(
            ReaderProposalRefused::class,
            fn () => $this->proposeReader(2, $this->definition(hasSummary: true)),
        );
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function proposeReader(int $declarationRevision, array $definition): string
    {
        $readerDefinition = ReaderDefinition::from($definition);

        return $this->journal->runAsStart($this->start, new ProposeReaderCommand(
            $this->request->id,
            declarationRevision: $declarationRevision,
            definition: $readerDefinition,
        ))->get()->id;
    }

    /**
     * @return array<string, mixed>
     */
    private function definition(bool $hasSummary): array
    {
        $rules = [['role' => 'outcome', 'pattern' => '^ok {name:rest}$']];

        if ($hasSummary) {
            $rules[] = ['role' => 'summary', 'pattern' => '^done {passed:int} {failed:int}$'];
        }

        return [
            'rules' => $rules,
            'count_fields' => [],
            'total_field' => null,
            'failure_field' => null,
            'max_record_bytes' => 65_536,
            'millisecond_budget' => 2_000,
        ];
    }
}
