<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Classification;

use App\Deprecated\Access\Dtos\ClassFact;
use App\Deprecated\Access\Dtos\ShellNode;
use App\Agents\Dtos\AgentText;
use App\Deprecated\Bus\Contracts\CommandClassifier as CommandClassifierContract;
use App\Deprecated\Bus\Dtos\RuleOrigin;
use App\Deprecated\Bus\Dtos\ScriptOrigin;
use App\Deprecated\Bus\Dtos\SyntaxOrigin;
use App\Deprecated\Bus\Dtos\WrapperRule;
use App\Deprecated\Processes\Dtos\ExecutionContext;
use App\Deprecated\Processes\Dtos\ProgramIdentity;
use App\Deprecated\Processes\Dtos\ShellTree;
use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\Grammar\Dtos\WordSegment;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Dtos\Classification;
use App\Deprecated\Shell\Dtos\ScriptBody;
use App\Deprecated\Shell\Dtos\SegmentClassification;
use App\Deprecated\Shell\Dtos\UnresolvedFact;
use App\Deprecated\Shell\Enums\AnalysisLimit;
use App\Deprecated\Shell\Enums\NodeType;
use App\Deprecated\Shell\Enums\ShellClass;
use App\Deprecated\Shell\Enums\ShellType;
use App\Deprecated\Shell\Enums\UnresolvedType;
use App\Deprecated\Shell\Enums\WordSegmentType;
use App\Deprecated\Shell\PackageScriptFinder;
use App\Deprecated\Shell\ProgramClassifierRegistry;
use App\Deprecated\Shell\ProgramNameNormalizer;
use App\Deprecated\Shell\Rules\BuiltIn\WrapperShellRuleSet;
use App\Deprecated\Shell\ShellRuleRegistry;
use App\Deprecated\Support\Syntax\TreeParser;
use App\Deprecated\Bus\Classification\RedirectFact;

/**
 * Classifies every node of a shell tree: each simple command by its program's rule, a wrapper with the child it runs, a
 * literal sh -c source as a tree of its own, redirects and background jobs by their syntax, and the rest as unresolved.
 * A line that could not be read is unknown as a whole.
 *
 * @deprecated
 */
final readonly class CommandClassifier implements CommandClassifierContract
{
    /**
     * Assignments that change which program runs or how a shell starts; any of them leaves the segment unresolved.
     */
    private const array CONTEXT_ASSIGNMENTS = [
        'PATH',
        'BASH_ENV',
        'ENV',
        'IFS',
        'SHELLOPTS',
        'BASHOPTS',
        'PROMPT_COMMAND',
        'LD_PRELOAD',
        'LD_LIBRARY_PATH',
        'LD_AUDIT',
        'DYLD_INSERT_LIBRARIES',
        'DYLD_LIBRARY_PATH',
        'GIT_EXEC_PATH',
        'GIT_DIR',
        'GIT_CONFIG',
        'GIT_CONFIG_GLOBAL',
        'PERL5LIB',
        'PYTHONPATH',
        'NODE_OPTIONS',
    ];

    private const array SHELL_DIALECTS = [
        'sh' => ShellDialect::Sh,
        'dash' => ShellDialect::Sh,
        'bash' => ShellDialect::Bash,
        'zsh' => ShellDialect::Zsh,
    ];

    /**
     * Shell options that change nothing about which commands run.
     */
    private const array PLAIN_SHELL_OPTIONS = [
        '-e',
        '-u',
        '-x',
        '-eu',
        '-ex',
        '-eux',
        '-o',
    ];

    private const array SOURCE_READERS = [
        'eval',
        'source',
        '.',
        'ksh',
        'fish',
    ];

    private const array FIND_CHILD_STARTS = [
        '-exec',
        '-execdir',
        '-ok',
        '-okdir',
    ];

    public function __construct(
        private ShellRuleRegistry $rules,
        private ProgramNameNormalizer $names,
        private RedirectFact $redirects,
        private WrapperShellRuleSet $wrappers,
        private TreeParser $syntax,
        private ProgramClassifierRegistry $programClassifiers,
        private PackageScriptFinder $scripts,
    ) {}

    public function classify(ShellTree $tree, ExecutionContext $context): Classification
    {
        return $this->classifyTree($tree, 0, $context);
    }

    public function withCandidate(ShellRule $rule): self
    {
        return clone ($this, ['rules' => $this->rules->withRules($rule)]);
    }

    private function classifyTree(ShellTree $tree, int $depth, ExecutionContext $context): Classification
    {
        if ($tree->outcome->isUnreadable()) {
            $reason = $tree->diagnostic->reason ?? AgentText::of('core.shell.unreadable');

            return new Classification(
                $tree,
                [
                    new SegmentClassification(
                        $tree->root,
                        [],
                        [new UnresolvedFact(UnresolvedType::UnsupportedSyntax, $tree->root, $reason)],
                        ShellType::Unknown,
                    ),
                ],
                [],
            );
        }

        $segments = [];
        $syntaxFacts = [];

        foreach ($tree->nodes as $node) {
            $syntaxFacts = [
                ...$syntaxFacts,
                ...$this->redirects->factsOf($node),
                ...$this->backgroundFacts($node),
            ];

            $segments = [
                ...$segments,
                ...$this->segmentOf($tree, $node, $depth, $context),
            ];
        }

        return new Classification($tree, $segments, $syntaxFacts);
    }

    /**
     * The segment a node stands for: a simple command, an unsupported construct, or another node whose redirects are
     * unresolved; none for a node that only joins its children.
     *
     * @return list<SegmentClassification>
     */
    private function segmentOf(ShellTree $tree, ShellNode $node, int $depth, ExecutionContext $context): array
    {
        $unresolvedRedirects = $this->redirects->unresolvedOf($node);

        return match (true) {
            $node->type === NodeType::SimpleCommand => [
                $this->commandSegment($tree, $node, $unresolvedRedirects, $depth, $context),
            ],
            $node->type === NodeType::Unsupported => [
                new SegmentClassification(
                    $node->id,
                    [],
                    [
                        new UnresolvedFact(
                            UnresolvedType::UnsupportedSyntax,
                            $node->id,
                            AgentText::of('core.shell.construct_unknown_effect'),
                        ),
                        ...$unresolvedRedirects,
                    ],
                    ShellType::Unknown,
                ),
            ],
            $unresolvedRedirects !== [] => [
                new SegmentClassification($node->id, [], $unresolvedRedirects, ShellType::Unknown),
            ],
            default => [],
        };
    }

    /**
     * @param  list<UnresolvedFact>  $unresolvedRedirects
     */
    private function commandSegment(
        ShellTree $tree,
        ShellNode $node,
        array $unresolvedRedirects,
        int $depth,
        ExecutionContext $context,
    ): SegmentClassification {
        $unresolved = [
            ...$this->assignmentFacts($tree, $node),
            ...$unresolvedRedirects,
        ];

        if (! $this->hasWords($node)) {
            return new SegmentClassification(
                $node->id,
                [],
                $unresolved,
                $unresolved === [] ? ShellType::Ordinary : ShellType::Unknown,
            );
        }

        $segment = $this->classifyWords($node->words, $node->id, $depth, $context);

        return new SegmentClassification(
            $node->id,
            $segment->facts,
            [...$segment->unresolved, ...$unresolved],
            $unresolved === [] ? $segment->purpose : ShellType::Unknown,
            $segment->program,
            $segment->contracts,
            $segment->wait,
        );
    }

    /**
     * One command given as its words, the program first: by its rule, or as a wrapper, a shell, find, or a reader of
     * source this analysis cannot see.
     *
     * @param  list<Word>  $words
     */
    private function classifyWords(
        array $words,
        int $node,
        int $depth,
        ExecutionContext $context,
    ): SegmentClassification {
        if (! self::hasParsedWords($words)) {
            return new SegmentClassification($node, [], [], ShellType::Ordinary);
        }

        if (AnalysisLimit::Depth->isPassedBy($depth)) {
            return new SegmentClassification(
                $node,
                [],
                [
                    new UnresolvedFact(
                        UnresolvedType::UnsupportedSyntax,
                        $node,
                        AgentText::of('core.shell.too_deep'),
                    ),
                ],
                ShellType::Unknown,
            );
        }

        $boundWords = array_map(fn (Word $word) => $word->boundTo($context->positional), $words);
        $program = $this->names->canonical($boundWords[0], $node, $this->rules->spellings());

        if ($this->isUnresolvedFact($program)) {
            return new SegmentClassification($node, [], [$program], ShellType::Unknown);
        }

        $programClassifiers = $this->programClassifiers->for($program);

        if ($this->hasProgramClassifiers($programClassifiers)) {
            return $programClassifiers[0]->classify($boundWords, $node, $program, $context);
        }

        $scripts = $this->scripts->scriptOf(
            $program->family,
            $boundWords,
            $context->workingFolder,
            $context->projectRoot,
        );

        if ($this->hasScripts($scripts)) {
            return $this->scriptSegment($program, $scripts[0], $node, $depth, $context);
        }

        $wrapper = $this->wrappers->byFamily()[$program->family] ?? null;

        return match (true) {
            in_array($program->family, self::SOURCE_READERS, true) => $this->unseenSource($node, $program),
            array_key_exists($program->family, self::SHELL_DIALECTS) => $this->shellSegment(
                $program,
                $boundWords,
                $node,
                $depth,
                $context,
            ),
            $program->family === 'find' => $this->findSegment($program, $boundWords, $node, $depth, $context),
            $program->family === 'git' => $this->gitSegment($program, $boundWords, $node),
            $wrapper !== null => $this->wrapperSegment($wrapper, $program, $boundWords, $node, $depth, $context),
            default => $this->ruleSegment($program, $boundWords, $node),
        };
    }

    /**
     * @param  list<Word>  $words
     */
    private function ruleSegment(ProgramIdentity $program, array $words, int $node): SegmentClassification
    {
        $rule = $this->rules->match($program, array_slice($words, 1), $node);

        if ($this->isUnresolvedRule($rule)) {
            return new SegmentClassification($node, [], [$rule], ShellType::Unknown, $program);
        }

        $facts = $this->ruleFacts($rule, $node);

        return new SegmentClassification(
            $node,
            $facts,
            [],
            $rule->purpose,
            $program,
            $rule->contracts,
            $rule->wait,
        );
    }

    /**
     * Git with its global options read first: -C, --git-dir, --work-tree, --no-pager and
     * --no-optional-locks are passed over; options that change configuration, the executable path or the pager leave
     * the segment unresolved, and an unknown global option never shifts the subcommand.
     *
     * @param  list<Word>  $words
     */
    private function gitSegment(ProgramIdentity $program, array $words, int $node): SegmentClassification
    {
        $index = 1;

        while ($index < count($words) && str_starts_with((string) $words[$index]->literal(), '-')) {
            $option = (string) $words[$index]->literal();

            if ($this->takesGitOptionValue($option)) {
                $index += 2;
            } elseif ($this->isGitFlag($option)) {
                $index++;
            } else {
                $agentText = AgentText::of('core.shell.git_option', ['option' => $option]);

                return SegmentClassification::unknown(
                    $node,
                    $program,
                    UnresolvedType::UnknownOption,
                    $agentText,
                );
            }
        }

        return $this->ruleSegment($program, [$words[0], ...array_slice($words, $index)], $node);
    }

    /**
     * A package script: each body line is read as a command of its own, an
     *
     * @-reference as the command it names, and the script's segment is the union of its children with the purpose of the
     * first child that has one, never a purpose taken from the script's name. A Composer callback that is not declared
     * harmless is unknown.
     */
    private function scriptSegment(
        ProgramIdentity $program,
        ScriptBody $script,
        int $node,
        int $depth,
        ExecutionContext $context,
    ): SegmentClassification {
        $children = [];

        foreach ($script->lines as $line) {
            if ($this->scripts->isHarmlessCallback($line)) {
                continue;
            }

            if ($this->isStaticMethodName($line)) {
                $agentText = AgentText::of(
                    'core.shell.composer_callback',
                    ['callback' => $line, 'binding' => $script->binding->reference()],
                );

                $children[] = SegmentClassification::unknown(
                    $node,
                    $program,
                    UnresolvedType::UnknownProgram,
                    $agentText,
                );

                continue;
            }

            $source = $this->source($line, $program);

            $inner = $this->classifyTree($this->syntax->parse($source, ShellDialect::Bash), $depth + 1, $context);

            $facts = array_map(
                fn (ClassFact $fact) => new ClassFact(
                    $fact->class,
                    $node,
                    new ScriptOrigin($script->binding, $fact->origin),
                    $fact->reason,
                ),
                $inner->facts(),
            );

            $contracts = array_merge(
                ...array_map(fn (SegmentClassification $segment) => $segment->contracts, $inner->segments),
            );

            $unresolved = $inner->unresolved();
            $purpose = $this->purposeOf($inner->segments);

            $children[] = new SegmentClassification(
                $node,
                $facts,
                $unresolved,
                $purpose,
                $program,
                $contracts,
            );
        }

        return SegmentClassification::ofWrapperChild($node, $program, [], [], $children);
    }

    /**
     * What a find action word adds: -delete removes what it matches, the -fprint family writes a file.
     *
     * @return list<ClassFact>
     */
    private function findActionFacts(string $text, int $node, RuleOrigin $origin): array
    {
        return match (true) {
            $text === '-delete' => [
                new ClassFact(ShellClass::Delete, $node, $origin, 'find -delete removes what it matches.'),
            ],
            in_array($text, ['-fprint', '-fprint0', '-fprintf', '-fls'], true) => [
                new ClassFact(ShellClass::Write, $node, $origin, "find {$text} writes a file."),
            ],
            default => [],
        };
    }

    /**
     * The command a Composer @-reference names: @php and @composer run those programs, any other name another script.
     */
    private function referencedCommand(string $packageTool, string $reference): string
    {
        $first = strtok($reference, ' ');

        if ($this->usesPhpLauncher($first)) {
            return $reference;
        }

        return "{$packageTool} {$reference}";
    }

    /**
     * A wrapper's own options and NAME=value words, then its child, classified as a command of its own.
     *
     * @param  list<Word>  $words
     */
    private function wrapperSegment(
        WrapperRule $wrapper,
        ProgramIdentity $program,
        array $words,
        int $node,
        int $depth,
        ExecutionContext $context,
    ): SegmentClassification {
        $wrapperFacts = array_map(
            fn (ShellClass $class) => new ClassFact(
                $class,
                $node,
                new RuleOrigin("core.wrapper.{$wrapper->family}", 1),
                "{$wrapper->family} itself does it.",
            ),
            $wrapper->classes->classes,
        );

        $unresolved = [];
        $index = 1;

        while ($index < count($words)) {
            $text = $words[$index]->literal();

            if ($text === '--') {
                $index++;

                break;
            }

            $hasAssignment = $wrapper->takesAssignments
                && $text !== null
                && preg_match('/^([A-Za-z_][A-Za-z0-9_]*)=/', $text, $match) === 1;

            if ($hasAssignment) {
                $unresolved = [
                    ...$unresolved,
                    ...$this->contextAssignment($match[1], $node),
                ];

                $index++;

                continue;
            }

            if ($this->isWrapperArgument($text)) {
                break;
            }

            $option = $wrapper->optionFor($text);

            $hasOption = $option !== [];

            if (! $hasOption) {
                $agentText = AgentText::of('core.shell.wrapper_option', [
                    'wrapper' => $wrapper->family,
                    'option' => $text,
                ]);

                return SegmentClassification::unknown(
                    $node,
                    $program,
                    UnresolvedType::UnknownWrapperOption,
                    $agentText,
                );
            }

            $index += $option[0]->takesValue() && ! $option[0]->carriesValue($text) ? 2 : 1;
        }

        $child = array_slice($words, $index + $wrapper->leadingOperands);

        if (! $this->hasChild($child)) {
            return $this->defaultChildOf(
                $wrapper,
                $program,
                $words[0],
                $node,
                $wrapperFacts,
                $unresolved,
                $depth,
                $context,
            );
        }

        if ($this->isXargsShellInvocation($wrapper, $child)) {
            return SegmentClassification::unknown(
                $node,
                $program,
                UnresolvedType::InterpretedSource,
                AgentText::of('core.shell.xargs_source'),
            );
        }

        return SegmentClassification::ofWrapperChild(
            $node,
            $program,
            $wrapperFacts,
            $unresolved,
            [$this->classifyWords($child, $node, $depth + 1, $context)],
        );
    }

    /**
     * A wrapper with no child: xargs runs echo when echo is declared; any other wrapper only does its own segment.
     *
     * @param  list<ClassFact>  $wrapperFacts
     * @param  list<UnresolvedFact>  $unresolved
     */
    private function defaultChildOf(
        WrapperRule $wrapper,
        ProgramIdentity $program,
        Word $programWord,
        int $node,
        array $wrapperFacts,
        array $unresolved,
        int $depth,
        ExecutionContext $context,
    ): SegmentClassification {
        if ($this->isNotXargsWrapper($wrapper)) {
            return SegmentClassification::ofWrapperChild($node, $program, $wrapperFacts, $unresolved, []);
        }

        $echo = new Word([new WordSegment(WordSegmentType::Literal, 'echo', $programWord->range)], $programWord->range);

        return SegmentClassification::ofWrapperChild(
            $node,
            $program,
            $wrapperFacts,
            $unresolved,
            [$this->classifyWords([$echo], $node, $depth + 1, $context)],
        );
    }

    /**
     * sh, bash or zsh -c with a literal source: the source is read as a tree of its own in that dialect and its segments
     * join the shell's segment. A shell without -c runs a script or its input, which this analysis cannot see.
     *
     * @param  list<Word>  $words
     */
    private function shellSegment(
        ProgramIdentity $program,
        array $words,
        int $node,
        int $depth,
        ExecutionContext $context,
    ): SegmentClassification {
        $index = 1;

        while ($index < count($words) && in_array($words[$index]->literal(), self::PLAIN_SHELL_OPTIONS, true)) {
            $index += $words[$index]->literal() === '-o' ? 2 : 1;
        }

        if ($this->hasNoShellCommandFlag($words, $index)) {
            $agentText = AgentText::of('core.shell.script_unread', ['program' => $program->family]);

            return SegmentClassification::unknown(
                $node,
                $program,
                UnresolvedType::InterpretedSource,
                $agentText,
            );
        }

        $source = ($words[$index + 1] ?? null)?->literal();

        if ($source === null) {
            $agentText = AgentText::of('core.shell.inline_source_dynamic', ['program' => $program->family]);

            return SegmentClassification::unknown(
                $node,
                $program,
                UnresolvedType::DynamicWord,
                $agentText,
            );
        }

        $tree = $this->syntax->parse($source, self::SHELL_DIALECTS[$program->family]);

        $inner = $this->classifyTree(
            $tree,
            $depth + 1,
            $context,
        );

        $facts = $inner->facts();
        $unresolved = $inner->unresolved();
        $purpose = $this->purposeOf($inner->segments);

        $source = new SegmentClassification(
            $node,
            $facts,
            $unresolved,
            $purpose,
            $program,
        );

        return SegmentClassification::ofWrapperChild($node, $program, [], [], [$source]);
    }

    /**
     * find reads the tree it walks; -delete deletes, -fprint writes, and each -exec, -execdir, -ok or -okdir runs a
     * child up to its ; or + terminator, with {} as a forwarded operand.
     *
     * @param  list<Word>  $words
     */
    private function findSegment(
        ProgramIdentity $program,
        array $words,
        int $node,
        int $depth,
        ExecutionContext $context,
    ): SegmentClassification {
        $origin = new RuleOrigin('core.find', 1);
        $wrapperFacts = [new ClassFact(ShellClass::Read, $node, $origin, 'find reads the folders it walks.')];
        $children = [];

        for ($index = 1; $index < count($words); $index++) {
            $text = (string) $words[$index]->literal();

            if ($this->startsFindChild($text)) {
                $end = $this->findChildEnd($words, $index + 1);

                $hasCompleteChild = $end >= 0 && $end !== $index + 1;

                if (! $hasCompleteChild) {
                    $agentText = AgentText::of('core.shell.find_without_end', ['option' => $text]);

                    return SegmentClassification::unknown(
                        $node,
                        $program,
                        UnresolvedType::UnknownWrapperOption,
                        $agentText,
                    );
                }

                $wrappedWords = array_slice($words, $index + 1, $end - $index - 1);

                $children[] = $this->classifyWords(
                    $wrappedWords,
                    $node,
                    $depth + 1,
                    $context,
                );

                $index = $end;

                continue;
            }

            $wrapperFacts = [
                ...$wrapperFacts,
                ...$this->findActionFacts($text, $node, $origin),
            ];
        }

        return SegmentClassification::ofWrapperChild($node, $program, $wrapperFacts, [], $children);
    }

    /**
     * The index of the ; or + that ends a find child, or -1 when none does.
     *
     * @param  list<Word>  $words
     */
    private function findChildEnd(array $words, int $from): int
    {
        for ($index = $from; $index < count($words); $index++) {
            if ($this->endsFindChild($words[$index])) {
                return $index;
            }
        }

        return -1;
    }

    /**
     * The purpose a group of segments serves together: the first purpose that is not ordinary.
     *
     * @param  list<SegmentClassification>  $segments
     */
    private function purposeOf(array $segments): ShellType
    {
        $special = array_values(
            array_filter($segments, fn (SegmentClassification $segment) => $segment->purpose !== ShellType::Ordinary),
        );

        if (! $this->hasSpecial($special)) {
            return ShellType::Ordinary;
        }

        return $special[0]->purpose;
    }

    private function unseenSource(int $node, ProgramIdentity $program): SegmentClassification
    {
        $agentText = AgentText::of('core.shell.source_unseen', ['program' => $program->family]);

        return SegmentClassification::unknown($node, $program, UnresolvedType::InterpretedSource, $agentText);
    }

    /**
     * @return list<ClassFact>
     */
    private function ruleFacts(ShellRule $rule, int $node): array
    {
        return array_map(
            fn (ShellClass $class) => new ClassFact(
                $class,
                $node,
                new RuleOrigin($rule->id, $rule->revision),
                "The rule {$rule->id} declares it.",
            ),
            $rule->classes->classes,
        );
    }

    /**
     * @return list<UnresolvedFact>
     */
    private function assignmentFacts(ShellTree $tree, ShellNode $node): array
    {
        $unresolved = [];

        foreach ($tree->children($node->id) as $child) {
            $name = $this->name($child);

            $unresolved = $this->unresolved($name, $unresolved, $node);
        }

        return $unresolved;
    }

    /**
     * @return list<UnresolvedFact>
     */
    private function contextAssignment(string $name, int $node): array
    {
        if ($this->isOrdinaryAssignment($name)) {
            return [];
        }

        $agentText = AgentText::of('core.shell.setting_changes_program', ['name' => $name]);

        return [
            new UnresolvedFact(
                UnresolvedType::UnresolvedExecutable,
                $node,
                $agentText,
            ),
        ];
    }

    /**
     * @return list<ClassFact>
     */
    private function backgroundFacts(ShellNode $node): array
    {
        if ($node->type === NodeType::Background) {
            return [
                new ClassFact(
                    ShellClass::ProcessControl,
                    $node->id,
                    new SyntaxOrigin('background'),
                    'A background job keeps running after the line ends.',
                ),
            ];
        }

        return [];
    }

    private function source(string $line, ProgramIdentity $program): string
    {
        if (! $this->isAnnotationLine($line)) {
            return $line;
        }

        return $this->referencedCommand($program->family, substr($line, 1));
    }

    /**
     * The name an assignment child sets, the text before its =; none for any other child or a word without =.
     */
    private function name(ShellNode $child): string|null
    {
        if ($child->type !== NodeType::Assignment) {
            return null;
        }

        $name = strstr((string) $child->words[0]->literal(), '=', true);

        if ($name === false) {
            return null;
        }

        return $name;
    }

    /**
     * @param  list<UnresolvedFact>  $unresolved
     * @return list<UnresolvedFact>
     */
    private function unresolved(string|null $name, array $unresolved, ShellNode $node): array
    {
        if ($name === null) {
            return $unresolved;
        }

        return [
            ...$unresolved,
            ...$this->contextAssignment(rtrim($name, '+'), $node->id),
        ];
    }

    /** @phpstan-assert-if-true UnresolvedFact $program */
    private function isUnresolvedFact(ProgramIdentity|UnresolvedFact $program): bool
    {
        return $program instanceof UnresolvedFact;
    }

    private function hasWords(ShellNode $node): bool
    {
        return $node->words !== [];
    }

    /**
     * @param  array<array-key, mixed>  $classifiers
     *
     * @phpstan-assert-if-true !array{} $classifiers
     */
    private function hasProgramClassifiers(array $classifiers): bool
    {
        return $classifiers !== [];
    }

    /**
     * @param  array<array-key, mixed>  $scripts
     *
     * @phpstan-assert-if-true !array{} $scripts
     */
    private function hasScripts(array $scripts): bool
    {
        return $scripts !== [];
    }

    /** @phpstan-assert-if-true !array{} $child */
    private function hasChild(mixed $child): bool
    {
        return $child !== [];
    }

    /** @phpstan-assert-if-true !array{} $special */
    private function hasSpecial(mixed $special): bool
    {
        return $special !== [];
    }

    private function isAnnotationLine(string $line): bool
    {
        return str_starts_with($line, '@');
    }

    /**
     * @param  array<array-key, mixed>  $words
     *
     * @phpstan-assert-if-true !array{} $words
     */
    private static function hasParsedWords(array $words): bool
    {
        return $words !== [];
    }

    private function usesPhpLauncher(string|false $first): bool
    {
        return in_array($first, ['php', 'composer'], true);
    }

    /** @phpstan-assert-if-true UnresolvedFact $rule */
    private function isUnresolvedRule(ShellRule|UnresolvedFact $rule): bool
    {
        return $rule instanceof UnresolvedFact;
    }

    private function takesGitOptionValue(string $option): bool
    {
        return in_array($option, ['-C', '--git-dir', '--work-tree', '--namespace'], true);
    }

    private function isGitFlag(string $option): bool
    {
        return in_array(
            $option,
            ['--no-pager', '--no-optional-locks', '--bare', '--literal-pathspecs', '-P'],
            true,
        )
                || preg_match('/^--(git-dir|work-tree|namespace)=/', $option) === 1;
    }

    private function isStaticMethodName(string $line): bool
    {
        return preg_match('/^[A-Za-z_\\\\]+::[A-Za-z_]+$/', $line) === 1;
    }

    /** @param  array<array-key, mixed>  $child */
    private function isXargsShellInvocation(WrapperRule $wrapper, array $child): bool
    {
        return $wrapper->family === 'xargs' && array_key_exists((string) $child[0]->literal(), self::SHELL_DIALECTS);
    }

    private function isNotXargsWrapper(WrapperRule $wrapper): bool
    {
        return $wrapper->family !== 'xargs';
    }

    /** @param  array<array-key, mixed>  $words */
    private function hasNoShellCommandFlag(array $words, int $index): bool
    {
        return ($words[$index] ?? null)?->literal() !== '-c';
    }

    private function isOrdinaryAssignment(string $name): bool
    {
        return ! in_array($name, self::CONTEXT_ASSIGNMENTS, true) && ! str_starts_with($name, 'BASH_FUNC_');
    }

    private function isWrapperArgument(string|null $text = null): bool
    {
        return $text === null || ! str_starts_with($text, '-') || $text === '-';
    }

    private function startsFindChild(string|null $text = null): bool
    {
        return in_array($text, self::FIND_CHILD_STARTS, true);
    }

    private function endsFindChild(Word $word): bool
    {
        return in_array($word->literal(), [';', '+'], true);
    }
}
