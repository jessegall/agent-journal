<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos;

use App\Deprecated\Processes\Declarations\Data\VerificationContract;
use App\Deprecated\Shell\Data\RuleExample;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Models\ClassificationRule;
use Spatie\LaravelData\Dto;

/**
 * What one proposal revision submits for review: the validated rule, the evidence for its behaviour and its examples.
 * It is complete only with evidence, a line the rule must match and each contract's exit policy; until then the
 * proposal stays a draft.
 *
 * @deprecated
 */
final class ProposedRule extends Dto
{
    /**
     * @param  list<RuleExample>  $examples
     */
    public function __construct(
        public readonly ShellRule $rule,
        public readonly string $evidence,
        public readonly array $examples,
    ) {}

    public function isComplete(): bool
    {
        return $this->missingFields() === [];
    }

    /**
     * The fields review still needs: evidence, a line the rule must match, and the exit policy of each contract.
     *
     * @return list<string>
     */
    public function missingFields(): array
    {
        $missing = [];

        if ($this->hasBlankEvidence()) {
            $missing[] = 'evidence';
        }

        if (! $this->hasPositiveExample()) {
            $missing[] = 'examples';
        }

        $missingExits = $this->missingContractExits();

        return [
            ...$missing,
            ...$missingExits,
        ];
    }

    /**
     * The digest a proposal's request id is bound to: the rule, its evidence and its examples together.
     */
    public function digest(): string
    {
        $examples = array_map(fn (RuleExample $example) => $example->toArray(), $this->examples);

        return hash('sha256', json_encode([$this->rule->toArray(), $this->evidence, $examples], JSON_THROW_ON_ERROR));
    }

    /** @return list<string> */
    private function missingContractExits(): array
    {
        $missing = [];

        foreach ($this->rule->contracts as $index => $contract) {
            if ($this->hasNoExitBranches($contract)) {
                $missing[] = "contracts.{$index}.exits";
            }
        }

        return $missing;
    }

    private function hasPositiveExample(): bool
    {
        return array_any($this->examples, fn (RuleExample $example) => $example->isPositive());
    }

    private function hasBlankEvidence(): bool
    {
        return trim($this->evidence) === '';
    }

    private function hasNoExitBranches(VerificationContract $contract): bool
    {
        return $contract->exits->branches === [];
    }

    public static function proposalForRevision(ClassificationRule $rule, int $revision): self
    {
        $restoredRevision = $rule->revisionNumbered($revision)->firstOrFail();
        $declaration = $restoredRevision->proposalRevision;
        $evidence = "Restore of approved revision {$restoredRevision->revision}: {$declaration->evidence}";

        return new self($declaration->payload, $evidence, $declaration->examples->items());
    }
}
