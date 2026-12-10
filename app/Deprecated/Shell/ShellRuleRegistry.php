<?php

declare(strict_types=1);

namespace App\Deprecated\Shell;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Processes\Dtos\ProgramIdentity;
use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Shell\Data\ProgramSpelling;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Dtos\RuleBundle;
use App\Deprecated\Shell\Dtos\UnresolvedFact;
use App\Deprecated\Shell\Enums\UnresolvedType;
use App\Deprecated\Shell\Exceptions\ShellRuleConflict;
use PhpOption\Option;

/**
 * Every declared command rule, keyed by program family and checked once when built: one id has one owner unless a
 * project rule replaces that revision, and rules for the same program and subcommands are disjoint. Rules are kept in
 * id order, and a module's rules match nothing until reviewed.
 *
 * @deprecated
 */
final readonly class ShellRuleRegistry
{
    /**
     * @param  array<string, list<ShellRule>>  $active  family => active rules
     * @param  list<ShellRule>  $held  module rules waiting for review
     */
    private function __construct(private array $active, private array $held) {}

    /**
     * @param  list<ShellRule>  $rules
     * @param  list<ShellRule>  $approved  module rules whose bundle the project owner activated
     *
     * @throws ShellRuleConflict
     */
    public static function from(array $rules, array $approved = []): self
    {
        usort(
            $rules,
            fn (ShellRule $first, ShellRule $second) => [
                $first->id,
                $first->scope->name(),
            ]
                <=> [
                    $second->id,
                    $second->scope->name(),
                ],
        );

        $standing = self::withoutReplaced($rules);
        self::validateIds($standing);
        self::assertDisjoint($standing);

        return self::partitionRules($standing, $approved);
    }

    /**
     * This registry with more rules, checked as every rule is: a rule that overlaps an active one fails, while a
     * rule that is another revision of an active one takes its place, as a proposal for it does.
     *
     * @throws ShellRuleConflict
     */
    public function withRules(ShellRule ...$rules): self
    {
        $activeRules = array_filter(
            $this->activeRules(),
            fn (ShellRule $kept) => $this->isNotRedefined($kept, $rules),
        );

        $active = array_values($activeRules);

        return self::from([...$active, ...$this->held, ...array_values($rules)], $active);
    }

    /**
     * This registry with the rules of the bundles the project owner activated taken out of review.
     *
     * @throws ShellRuleConflict
     */
    public function withApprovedBundles(RuleBundle ...$bundles): self
    {
        $active = $this->activeRules();
        $rulesByBundle = array_map(fn (RuleBundle $bundle) => $bundle->rules, $bundles);
        $approved = array_merge([], ...$rulesByBundle);

        return self::from([...$active, ...$this->held], [...$active, ...$approved]);
    }

    /**
     * The rules waiting for review, one bundle per module and version.
     *
     * @return list<RuleBundle>
     */
    public function bundles(): array
    {
        $rules = [];

        foreach ($this->held as $rule) {
            $rules[$rule->scope->name()][] = $rule;
        }

        $bundles = array_map(
            fn (array $owned) => new RuleBundle($owned[0]->scope->owner, $owned[0]->scope->version, $owned),
            $rules,
        );

        return array_values($bundles);
    }

    /**
     * The digest of every active rule, which an admission records so a later change of the rules is seen.
     */
    public function revision(): string
    {
        $digests = array_map(fn (ShellRule $rule) => $rule->digest(), $this->activeRules());
        sort($digests);

        return hash('sha256', implode("\n", $digests));
    }

    /**
     * Every rule an owner declares, active or waiting for review.
     *
     * @return list<ShellRule>
     */
    public function declaredRules(): array
    {
        return [
            ...$this->activeRules(),
            ...$this->held,
        ];
    }

    /**
     * The one active rule that accepts the words after the program, or why none does.
     *
     * @param  list<Word>  $words
     */
    public function match(ProgramIdentity $program, array $words, int $node): ShellRule|UnresolvedFact
    {
        $rules = Option::fromArraysValue($this->active, $program->family)->getOrElse([]);

        if (! $this->hasRules($rules)) {
            $problem = AgentText::of('core.shell.no_rule_for_program', ['program' => $program->family]);

            return new UnresolvedFact(UnresolvedType::UnknownProgram, $node, $problem);
        }

        return $this->matchRules($rules, $program, $words, $node);
    }

    /**
     * Whether a declared rule of the operation is a test, check or build whose output a reader reads.
     */
    public function needsReader(string $operation): bool
    {
        return array_any(
            $this->declaredRules(),
            fn (ShellRule $rule) => $rule->operation() === $operation && $rule->hasContract(),
        );
    }

    /**
     * The declared spellings of every program with an active rule, one per family.
     *
     * @return list<ProgramSpelling>
     */
    public function spellings(): array
    {
        $spellings = array_map(fn (array $rules): ProgramSpelling => $rules[0]->program, $this->active);

        return array_values($spellings);
    }

    /**
     * Whether an active rule with a verification contract already covers the same program and subcommands.
     */
    public function coversAsInspection(ShellRule $rule): bool
    {
        $known = Option::fromArraysValue($this->active, $rule->program->family)->getOrElse([]);

        return array_any(
            $known,
            fn (ShellRule $other) => $other->coversSameCommand($rule) && $other->hasContract(),
        );
    }

    /**
     * @return list<ShellRule>
     */
    public function awaitingReview(): array
    {
        return $this->held;
    }

    /**
     * @return list<ShellRule>
     */
    private function activeRules(): array
    {
        return array_merge([], ...array_values($this->active));
    }

    /**
     * @param  list<ShellRule>  $rules
     * @return list<ShellRule>
     */
    private function bySubcommandLength(array $rules): array
    {
        usort(
            $rules,
            fn (ShellRule $first, ShellRule $second) => count($second->subcommands)
                <=> count($first->subcommands),
        );

        return $rules;
    }

    /**
     * @param  list<ShellRule>  $rules
     * @return list<ShellRule>
     */
    private static function withoutReplaced(array $rules): array
    {
        $kept = array_filter(
            $rules,
            static fn (ShellRule $rule) => self::isNotReplaced($rule, $rules),
        );

        return array_values($kept);
    }

    /**
     * @param  list<ShellRule>  $rules
     *
     * @throws ShellRuleConflict
     */
    private static function validateIds(array $rules): void
    {
        $byId = [];

        foreach ($rules as $rule) {
            $sameId = $byId[$rule->id] ?? null;

            if ($sameId !== null) {
                throw ShellRuleConflict::sameId($sameId, $rule);
            }

            $byId[$rule->id] = $rule;
        }
    }

    /**
     * @param  list<ShellRule>  $rules
     *
     * @throws ShellRuleConflict
     */
    private static function assertDisjoint(array $rules): void
    {
        foreach ($rules as $index => $rule) {
            foreach (array_slice($rules, $index + 1) as $other) {
                if (self::hasOverlappingArguments($rule, $other)) {
                    throw ShellRuleConflict::overlapping($rule, $other);
                }
            }
        }
    }

    /**
     * @param  list<ShellRule>  $rules
     */
    private static function isNotReplaced(ShellRule $rule, array $rules): bool
    {
        return ! array_any(
            $rules,
            fn (ShellRule $other) => $other->replaces($rule),
        );
    }

    /**
     * @param  array<int<0, max>|string, ShellRule>  $rules
     */
    private function isNotRedefined(ShellRule $kept, array $rules): bool
    {
        return ! array_any($rules, fn (ShellRule $rule) => $rule->isSameRuleAs($kept));
    }

    /**
     * @param  list<ShellRule>  $standing
     * @param  list<ShellRule>  $approved
     */
    private static function partitionRules(array $standing, array $approved): self
    {
        $active = [];
        $held = [];

        foreach ($standing as $rule) {
            if (self::canUseRule($rule, $approved)) {
                $active[$rule->program->family][] = $rule;
            } else {
                $held[] = $rule;
            }
        }

        return new self($active, $held);
    }

    /**
     * @param  list<ShellRule>  $rules
     * @param  list<Word>  $words
     */
    private function matchRules(array $rules, ProgramIdentity $program, array $words, int $node): ShellRule|UnresolvedFact
    {
        $problem = AgentText::of('core.shell.no_rule_accepts', ['program' => $program->family]);
        $closest = new UnresolvedFact(UnresolvedType::UnknownSubcommand, $node, $problem);
        $closestLength = -1;

        foreach ($this->bySubcommandLength($rules) as $rule) {
            $length = $rule->subcommandLength($words);

            if ($this->hasInvalidLength($length)) {
                continue;
            }

            $refusals = $rule->arguments->validateWords(array_slice($words, $length), $node);

            if ($this->hasNoRefusals($refusals)) {
                return $rule;
            }

            if ($this->isLongerMatch($length, $closestLength)) {
                [$closest, $closestLength] = [
                    $refusals[0],
                    $length,
                ];
            }
        }

        return $closest;
    }

    /** @phpstan-assert-if-true !array{} $rules */
    private function hasRules(mixed $rules): bool
    {
        return $rules !== [];
    }

    private function isLongerMatch(int $length, int $closestLength): bool
    {
        return $length > $closestLength;
    }

    private static function hasOverlappingArguments(
        ShellRule $rule,
        ShellRule $other,
    ): bool {
        return $rule->coversSameCommand($other) && ! $rule->arguments->isDisjointFrom($other->arguments);
    }

    /** @param  array<array-key, mixed>  $approved */
    private static function canUseRule(ShellRule $rule, array $approved): bool
    {
        return $rule->scope->type->isActiveUnreviewed() || in_array($rule, $approved, true);
    }

    private function hasInvalidLength(int $length): bool
    {
        return $length < 0;
    }

    /**
     * @param  array<array-key, mixed>  $refusals
     *
     * @phpstan-assert-if-true array{} $refusals
     */
    private function hasNoRefusals(array $refusals): bool
    {
        return $refusals === [];
    }
}
