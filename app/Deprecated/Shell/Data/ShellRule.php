<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data;

use App\Deprecated\Processes\Data\ExecutableBinding;
use App\Deprecated\Processes\Declarations\Data\VerificationContract;
use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Shell\Enums\OutputRequirement;
use App\Deprecated\Shell\Enums\ScopeType;
use App\Deprecated\Shell\Enums\ShellType;
use App\Deprecated\Shell\Enums\ToolType;
use App\Deprecated\Shell\Enums\WaitPolicy;
use App\Deprecated\Shell\Exceptions\ShellRuleInvalid;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use App\Deprecated\Shell\Data\RuleScope;
use App\Deprecated\Shell\Data\ProgramSpelling;
use App\Deprecated\Shell\Data\ArgumentGrammar;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Data\RuleReference;

/**
 * One declared behaviour of a program: which program and subcommands it
 * covers, the words it accepts, the classes it emits, its purpose and output requirement, the executable it trusts,
 * and who owns it at which revision. A project rule may replace exactly one other rule revision.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ShellRule extends Data
{
    /**
     * @param  list<string>  $subcommands
     * @param  list<RuleReference>  $replaces  the one rule revision this rule replaces, or none
     * @param  list<VerificationContract>  $contracts  exactly one for a check or build, none otherwise
     * @param  WaitPolicy  $wait  whether its run may go on past the foreground deadline, which only a one-shot check
     *                            or build does
     */
    public function __construct(
        public readonly string $id,
        public readonly RuleScope $scope,
        public readonly ProgramSpelling $program,
        public readonly array $subcommands,
        public readonly ArgumentGrammar $arguments,
        public readonly ShellClassSet $classes,
        public readonly ShellType $purpose,
        public readonly OutputRequirement $outputRequirement,
        public readonly ExecutableBinding $binding,
        public readonly int $revision,
        #[DataCollectionOf(RuleReference::class)]
        public readonly array $replaces,
        #[DataCollectionOf(VerificationContract::class)]
        public readonly array $contracts = [],
        public readonly WaitPolicy $wait = WaitPolicy::Foreground,
    ) {}

    /**
     * A Core rule at revision 1, trusting the program in the usual install folders.
     *
     * @param  list<string>  $subcommands
     *
     * @throws ShellRuleInvalid
     */
    public static function forProgram(
        string $id,
        ProgramSpelling $program,
        array $subcommands,
        ArgumentGrammar $arguments,
        ShellClassSet $classes,
        ShellType $purpose = ShellType::Ordinary,
    ): self {
        if (self::hasValidRuleId($id)) {
            throw ShellRuleInvalid::id($id);
        }

        if ($purpose->outputRequirement() === OutputRequirement::Full) {
            throw ShellRuleInvalid::contractMissing($id);
        }

        $scope = RuleScope::core();
        $outputRequirement = $purpose->outputRequirement();
        $binding = self::usualBinding($program);

        return new self(
            $id,
            $scope,
            $program,
            $subcommands,
            $arguments,
            $classes,
            $purpose,
            $outputRequirement,
            $binding,
            1,
            [],
        );
    }

    /**
     * A Core test, check or build rule at revision 1, with the one contract its runs are judged by.
     *
     * @param  list<string>  $subcommands
     *
     * @throws ShellRuleInvalid
     */
    public static function forInspection(
        string $id,
        ProgramSpelling $program,
        array $subcommands,
        ArgumentGrammar $arguments,
        ShellClassSet $classes,
        ShellType $purpose,
        ToolType $tool,
    ): self {
        if (self::hasValidRuleId($id)) {
            throw ShellRuleInvalid::id($id);
        }

        if ($purpose->outputRequirement() !== OutputRequirement::Full) {
            throw ShellRuleInvalid::contractWithoutInspection($id);
        }

        $binding = self::usualBinding($program);

        $contract = VerificationContract::unproven(implode(' ', [$program->family, ...$subcommands]), $tool, $binding);

        return new self(
            $id,
            RuleScope::core(),
            $program,
            $subcommands,
            $arguments,
            $classes,
            $purpose,
            OutputRequirement::Full,
            $binding,
            1,
            [],
            [$contract],
        );
    }

    /**
     * Whether the other rule lets run exactly what this one does: the same program, words, classes, purpose, binding
     * and wait; only how its output is read may differ.
     */
    public function admitsTheSameAs(self $other): bool
    {
        return $this->program->toArray() === $other->program->toArray()
            && $this->subcommands === $other->subcommands
            && $this->arguments->toArray() === $other->arguments->toArray()
            && $this->classes->values() === $other->classes->values()
            && $this->purpose === $other->purpose
            && $this->outputRequirement === $other->outputRequirement
            && $this->binding->toArray() === $other->binding->toArray()
            && $this->wait === $other->wait;
    }

    public function digest(): string
    {
        return hash('sha256', json_encode($this->toArray(), JSON_THROW_ON_ERROR));
    }

    /**
     * The canonical operation the rule covers: its program family and subcommands, such as git branch.
     */
    public function programFamily(): string
    {
        return $this->program->family;
    }

    public function operation(): string
    {
        return implode(' ', [$this->program->family, ...$this->subcommands]);
    }

    /**
     * Whether the rule's purpose carries a verification contract, so its approval names a proven reader.
     */
    public function hasContract(): bool
    {
        return $this->outputRequirement === OutputRequirement::Full;
    }

    private static function usualBinding(ProgramSpelling $program): ExecutableBinding
    {
        return ExecutableBinding::builtin($program->family, ['/usr/bin', '/bin', '/usr/local/bin']);
    }

    public function ownedBy(RuleScope $scope, int $revision): self
    {
        return $this->changed($scope, $this->binding, $revision, $this->replaces);
    }

    /**
     * The same rule, whose run may go on past the foreground deadline: a one-shot check or build.
     */
    public function timed(): self
    {
        return clone ($this, ['wait' => WaitPolicy::Timed]);
    }

    public function boundTo(ExecutableBinding $binding): self
    {
        return $this->changed($this->scope, $binding, $this->revision, $this->replaces);
    }

    /**
     * @throws ShellRuleInvalid
     */
    public function replacing(RuleReference $replaced): self
    {
        if ($this->scope->type !== ScopeType::Project) {
            throw ShellRuleInvalid::replacementOutsideProject($this->id);
        }

        return $this->changed($this->scope, $this->binding, $this->revision, [$replaced]);
    }

    /**
     * This rule with this one contract in place of its own, and everything else the same.
     */
    public function verifiedBy(VerificationContract $contract): self
    {
        return clone ($this, ['contracts' => [$contract]]);
    }

    /**
     * This rule with another owner, binding, revision or replacement, and everything else the same.
     *
     * @param  list<RuleReference>  $replaces
     */
    private function changed(RuleScope $scope, ExecutableBinding $binding, int $revision, array $replaces): self
    {
        return clone ($this, [
            'scope' => $scope,
            'binding' => $binding,
            'revision' => $revision,
            'replaces' => $replaces,
        ]);
    }

    /**
     * Whether the other rule is a revision of this one: the same id under the same owner.
     */
    public function isSameRuleAs(self $other): bool
    {
        return $this->id === $other->id && $this->scope->isSameOwner($other->scope);
    }

    public function reference(): RuleReference
    {
        return new RuleReference($this->scope, $this->id, $this->revision);
    }

    public function replaces(self $other): bool
    {
        return array_any($this->replaces, fn (RuleReference $replaced) => $replaced->names($other));
    }

    /**
     * Whether this rule and the other cover the same program and subcommands, so their grammars must not overlap.
     */
    public function coversSameCommand(self $other): bool
    {
        return $this->program->family === $other->program->family && $this->subcommands === $other->subcommands;
    }

    /**
     * How many leading words the subcommands take, when the words start with them; -1 when they do not.
     *
     * @param  list<Word>  $words
     */
    public function subcommandLength(array $words): int
    {
        foreach ($this->subcommands as $index => $subcommand) {
            if (! $this->matchesSubcommand($subcommand, $words[$index] ?? null)) {
                return -1;
            }
        }

        return count($this->subcommands);
    }

    private function matchesSubcommand(string $subcommand, Word|null $word = null): bool
    {
        return $word?->literal() === $subcommand;
    }

    private static function hasValidRuleId(string $id): bool
    {
        return preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $id) !== 1;
    }
}
