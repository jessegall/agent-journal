<?php

declare(strict_types=1);

namespace App\Shell\Dtos;

use App\Processes\Declarations\Data\VerificationContract;
use App\Shell\Data\ExitPolicy;
use App\Shell\Data\OutputContract;
use App\Shell\Data\ProgressPolicy;
use App\Shell\Data\ReaderDefinition;
use App\Shell\Data\ReaderReference;
use App\Shell\Data\RuleExample;
use App\Shell\Data\RuleReference;
use App\Shell\Data\RuleScope;
use App\Shell\Data\ShellRule;
use App\Shell\Exceptions\ShippedReaderUnmatched;
use App\Shell\ShellRuleRegistry;
use App\Support\ProjectCode;
use Spatie\LaravelData\Dto;

/**
 * A reader Core ships for one tool, bound to the version its samples came from: the core rule it approves, where that
 * version is read, the invocation it reads, its reader, its output contract and its exit map; the samples sit in
 * Rules/BuiltIn/Proofs/<tool>/<version>.
 *
 * @deprecated
 */
final class ShippedReader extends Dto
{
    public function __construct(
        public readonly string $tool,
        public readonly string $operation,
        public readonly string $version,
        public readonly string $versionSource,
        public readonly string $invocation,
        public readonly ReaderDefinition $reader,
        public readonly OutputContract $contract,
        public readonly ExitPolicy $exits,
    ) {}

    public function proofFolder(): string
    {
        return dirname(__DIR__)."/Rules/BuiltIn/Proofs/{$this->tool}/{$this->version}";
    }

    /**
     * The samples its manifest lists, in order.
     *
     * @return list<ProofSample>
     */
    public function samples(): array
    {
        return ProofManifest::from(
            json_decode($this->proofFile('manifest.json'), true, 512, JSON_THROW_ON_ERROR),
        )->samples();
    }

    /**
     * The core rule this reader approves.
     *
     * @throws ShippedReaderUnmatched
     */
    public function coreRuleIn(ShellRuleRegistry $registry): ShellRule
    {
        $rules = array_filter($registry->declaredRules(), $this->isItsCoreRule(...));

        return array_values($rules)[0] ?? throw ShippedReaderUnmatched::forRule($this->operation);
    }

    /**
     * The core rule with this reader's contract, proposed as the project rule that replaces it.
     */
    public function proposalReplacing(ShellRule $core): ProposedRule
    {
        $reason = "Core ships a reader proven on {$this->tool} {$this->version} ({$this->versionSource}).";

        $example = RuleExample::positive($this->invocation, $core->classes);

        return new ProposedRule($this->replacingRule($core), $reason, [$example]);
    }

    /**
     * The bytes a sample's run printed.
     */
    public function outputOf(ProofSample $sample): string
    {
        return $this->proofFile($sample->file);
    }

    private function isItsCoreRule(ShellRule $rule): bool
    {
        return $rule->id === $this->operation;
    }

    private function replacingRule(ShellRule $core): ShellRule
    {
        $contract = new VerificationContract(
            $core->operation(),
            $core->contracts[0]->tool,
            $core->binding,
            $this->contract,
            $this->exits,
            ProgressPolicy::indeterminate(),
            ReaderReference::required(),
        );

        $replaced = RuleReference::from([
            'scope' => RuleScope::core(),
            'id' => $core->id,
            'revision' => $core->revision,
        ]);

        return $core->verifiedBy($contract)
            ->ownedBy(RuleScope::project(), 1)
            ->replacing($replaced);
    }

    /**
     * A file of the shipped proof folder, segment of the project's code and read once per process.
     */
    private function proofFile(string $name): string
    {
        $code = ProjectCode::current();

        $projectPath = $code->projectPathOf("{$this->proofFolder()}/{$name}");

        return $code->file($projectPath);
    }
}
