<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data\Pages;

use App\Deprecated\Processes\Declarations\Data\VerificationContract;
use App\Deprecated\Shell\Data\RuleExample;
use App\Deprecated\Shell\Data\RuleReference;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Models\RuleProposalRevision;
use App\Deprecated\Shell\Resources\RuleProposalRevisionResource;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One revision of a proposed declaration as the owner reviews it: canonical and original names, owner, purpose and
 * full-output requirement, effects with what it adds and removes against the active rule, binding, replacement,
 * contract, examples, evidence and the fields a draft still lacks.
 *
 * @deprecated
 */
#[TypeScript]
final class DeclarationData extends Data
{
    /**
     * @param  list<string>  $spellings
     * @param  list<string>  $classes
     * @param  list<string>  $addedClasses
     * @param  list<string>  $removedClasses
     * @param  list<string>  $replaces
     * @param  list<string>  $contract
     * @param  list<string>  $examples
     * @param  list<string>  $missingFields
     */
    public function __construct(
        public readonly int $revision,
        public readonly string $operation,
        public readonly array $spellings,
        public readonly string $owner,
        public readonly string $purpose,
        public readonly string $outputRequirement,
        public readonly array $classes,
        public readonly array $addedClasses,
        public readonly array $removedClasses,
        public readonly string $binding,
        public readonly array $replaces,
        public readonly array $contract,
        public readonly array $examples,
        public readonly string $evidence,
        public readonly array $missingFields,
    ) {}

    public static function fromRevision(RuleProposalRevision $revision, ShellClassSet $active): self
    {
        $revisionResource = $revision->asResource();

        $rule = $revision->payload;
        $replaces = array_map(fn (RuleReference $replaced) => $replaced->label(), $rule->replaces);

        $contract = self::contractDescriptions($rule);

        $examples = array_map(fn (RuleExample $example) => $example->label(), $revision->examples->items());

        return self::describeRule(
            $rule,
            $active,
            $revisionResource,
            $replaces,
            $contract,
            $examples,
            $revision->proposed_rule->missingFields(),
        );
    }

    /** @return list<string> */
    private static function contractDescriptions(ShellRule $rule): array
    {
        $descriptions = array_map(
            fn (VerificationContract $contract) => $contract->description(),
            $rule->contracts,
        );

        return array_merge([], ...$descriptions);
    }

    /**
     * @param  list<string>  $replaces
     * @param  list<string>  $contract
     * @param  list<string>  $examples
     * @param  list<string>  $missingFields
     */
    private static function describeRule(
        ShellRule $rule,
        ShellClassSet $active,
        RuleProposalRevisionResource $revisionResource,
        array $replaces,
        array $contract,
        array $examples,
        array $missingFields,
    ): self {
        $operation = $rule->operation();
        $owner = $rule->scope->name();
        $purpose = $rule->purpose->label();
        $classes = $rule->classes->values();
        $addedClasses = $rule->classes->missingFrom($active)->values();
        $removedClasses = $active->missingFrom($rule->classes)->values();
        $binding = $rule->binding->type->value.' '.implode(', ', $rule->binding->locations);

        return new self(
            $revisionResource->revision,
            $operation,
            $rule->program->spellings,
            $owner,
            $purpose,
            $rule->outputRequirement->value,
            $classes,
            $addedClasses,
            $removedClasses,
            $binding,
            $replaces,
            $contract,
            $examples,
            $revisionResource->evidence,
            $missingFields,
        );
    }
}
