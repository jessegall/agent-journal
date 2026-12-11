<?php

declare(strict_types=1);

namespace Tools\CodeStyle;

use PhpCsFixer\Fixer\FixerInterface;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Tokenizer\Tokens;
use PhpParser\Error;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\NodeFinder;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use SplFileInfo;

/**
 * Lays out an agent state's methods constructor, reference makers and own answers unmarked, then
 * Lifecycle, Hooks (in HookHandler's order, then the tick), Events and Internals, each opened by its marker. A state
 * with a member below its first method is left for its author.
 */
final class StateSectionsFixer implements FixerInterface
{
    private const array LIFECYCLE = [
        'onEnter',
        'onExit',
        'onResume',
    ];

    private const string TICK = 'onTick';

    private const string MARKER = '/^\s*\/\/ -+\[ (\w+) \]-+\s*$/';

    /**
     * The contract whose hook methods a state's Hooks section follows, in the order it declares them.
     */
    private const string HOOK_CONTRACT = 'app/Deprecated/States/Inputs/Contracts/HookHandler.php';

    private Parser $parser;

    /** @var list<string>|null */
    private array|null $hooks = null;

    public function __construct()
    {
        $this->parser = new ParserFactory()->createForNewestSupportedVersion();
    }

    public function getName(): string
    {
        return 'Journal/state_sections';
    }

    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            "An agent state's methods sit in the sections Lifecycle, Hooks, Events and Internals.",
            [new CodeSample("<?php\nfinal class Waiting extends AgentState\n{\n"
                ."    private function wait(): void\n    {\n    }\n\n"
                ."    public function onEnter(): void\n    {\n    }\n}\n")],
        );
    }

    public function isCandidate(Tokens $tokens): bool
    {
        if (! $tokens->isAllTokenKindsFound([T_CLASS, T_EXTENDS, T_FUNCTION])) {
            return false;
        }

        $extensions = $tokens->findGivenKind(T_EXTENDS);

        foreach (array_keys($extensions) as $index) {
            $parent = $tokens->getNextMeaningfulToken($index);

            if ($parent === null) {
                continue;
            }

            $name = $tokens[$parent]->getContent();

            if ($name === 'AgentState' || str_ends_with($name, '\\AgentState')) {
                return true;
            }
        }

        return false;
    }

    public function isRisky(): bool
    {
        return false;
    }

    public function getPriority(): int
    {
        return 30;
    }

    public function supports(SplFileInfo $file): bool
    {
        return new ProjectFolderList(['app', 'domain'])->holds($file);
    }

    public function fix(SplFileInfo $file, Tokens $tokens): void
    {
        $source = $tokens->generateCode();
        $state = array_find(
            $this->classesOf($source),
            fn (Class_ $class) => $class->extends?->getLast() === 'AgentState',
        );

        if ($state === null || $this->hasMemberBelowFirstMethod($state)) {
            return;
        }

        $sorted = $this->sorted($source, $state);

        if ($sorted !== $source) {
            $tokens->setCode($sorted);
        }
    }

    /**
     * The source with the state's methods placed in their sections, each section opened by its marker.
     */
    private function sorted(string $source, Class_ $state): string
    {
        $methods = $state->getMethods();
        $hooks = $this->hooks ??= $this->hookMethods();
        $sections = [
            '' => [],
            'Lifecycle' => [],
            'Hooks' => [],
            'Events' => [],
            'Internals' => [],
        ];

        foreach ($methods as $method) {
            $sections[$this->sectionOf($method, $hooks)][$method->name->toString()] = $this->textOf($source, $method);
        }

        $sections['Lifecycle'] = $this->inOrder($sections['Lifecycle'], self::LIFECYCLE);
        $sections['Hooks'] = $this->inOrder($sections['Hooks'], [...$hooks, self::TICK]);
        $pieces = array_values($sections['']);

        foreach (array_filter($sections) as $name => $texts) {
            if ($name !== '') {
                $pieces[] = "    // ----------[ {$name} ]----------\n\n".implode("\n\n", $texts);
            }
        }

        $first = $this->startOf($methods[0]);
        $start = strrpos(substr($source, 0, $first), "\n") + 1;
        $end = end($methods)->getEndFilePos() + 1;

        return substr($source, 0, $start).implode("\n\n", $pieces).substr($source, $end);
    }

    /**
     * The section a state's method belongs in; the empty name for what stands above the first marker.
     *
     * @param  list<string>  $hooks
     * @return string
     */
    private function sectionOf(ClassMethod $method, array $hooks): string
    {
        $name = $method->name->toString();

        return match (true) {
            ! $method->isPublic() => 'Internals',
            $method->isStatic(), $name === '__construct' => '',
            in_array($name, self::LIFECYCLE, true) => 'Lifecycle',
            in_array($name, $hooks, true), $name === self::TICK => 'Hooks',
            str_starts_with($name, 'on') && $method->getParams() !== [] => 'Events',
            default => '',
        };
    }

    /**
     * The texts by method name, those the order names first in its order, the others after them as they stood.
     *
     * @param  array<string, string>  $texts
     * @param  list<string>  $order
     * @return array<string, string>
     */
    private function inOrder(array $texts, array $order): array
    {
        $named = array_intersect_key(array_flip($order), $texts);
        asort($named);

        return [
            ...array_intersect_key($texts, $named),
            ...array_diff_key($texts, $named),
        ];
    }

    /**
     * The hook methods in the order the contract declares them.
     *
     * @return list<string>
     */
    private function hookMethods(): array
    {
        $path = dirname(__DIR__, 2).'/'.self::HOOK_CONTRACT;
        $source = (string) file_get_contents($path);
        $contract = new NodeFinder()->findFirstInstanceOf($this->parser->parse($source) ?? [], Interface_::class);
        assert($contract instanceof Interface_);

        return array_map(fn (ClassMethod $method) => $method->name->toString(), $contract->getMethods());
    }

    private function hasMemberBelowFirstMethod(Class_ $state): bool
    {
        $methods = $state->getMethods();

        return $methods === [] || array_any(
            $state->stmts,
            fn ($member) => ! $member instanceof ClassMethod && $member->getStartLine() > $methods[0]->getStartLine(),
        );
    }

    /**
     * @return list<Class_>
     */
    private function classesOf(string $source): array
    {
        try {
            return new NodeFinder()->findInstanceOf($this->parser->parse($source) ?? [], Class_::class);
        } catch (Error) {
            return [];
        }
    }

    /**
     * The offset where a method's text starts: its first comment, or the method itself.
     */
    private function startOf(ClassMethod $method): int
    {
        $comments = $method->getComments();

        if ($comments === []) {
            return $method->getStartFilePos();
        }

        return $comments[0]->getStartFilePos();
    }

    /**
     * A method's text without the section markers above it, and with its leading indentation.
     */
    private function textOf(string $source, ClassMethod $method): string
    {
        $start = $this->startOf($method);
        $lineStart = strrpos(substr($source, 0, $start), "\n") + 1;
        $text = substr($source, $lineStart, $method->getEndFilePos() + 1 - $lineStart);
        $lines = array_filter(explode("\n", $text), fn (string $line) => preg_match(self::MARKER, $line) !== 1);

        return trim(implode("\n", $lines), "\n");
    }
}
