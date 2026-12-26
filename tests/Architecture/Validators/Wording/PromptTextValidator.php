<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use App\Engine\Reflection\Reflector;
use App\Engine\States\ContextLine;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Contracts\AgentNotice;
use Domain\Core\Agents\Dto\JournalReading;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\LanguageFile;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a text sent to an agent that does not stand in a prompts file, a prompt looked up where no agent gets it, and a
 * prompt written in another language file. Each finding is "<line><TAB><key><TAB><fault>".
 *
 * @extends CodeValidator<string>
 */
final readonly class PromptTextValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * The values that bring their text to an agent.
     */
    private const array AGENT_VALUES = [ContextLine::class, JournalReading::class, StateResponse::class, ToolRuleData::class];

    /**
     * The part of a key of a text that a state sends to a user.
     */
    private const string NOTICES = '.notices.';

    /**
     * The words in the name of a method that gives a text for an agent.
     */
    private const array PROMPT_WORDS = ['prompt', 'refusal'];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'prompt-texts:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/LanguageFile.php')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [base_path('app'), base_path('domain'), base_path('lang')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (str_contains($file->path, '/tests/') && ! str_contains($file->path, '/tests/Fixtures/')) {
            return [];
        }

        if (str_contains($file->path, '/lang/')) {
            return self::misplacedPromptsOf($file);
        }

        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, FuncCall::class) as $call) {
            $key = self::keyOf($call);
            $fault = $key === null ? null : self::faultOf($call, $key);

            if ($fault !== null) {
                $findings[] = "{$call->getStartLine()}\t{$key}\t{$fault}";
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A text that is sent to an agent stands in lang/en/prompts.php of its domain, and nothing else does: '
            .'php tools/refactor move-text-keys tasks.old.key:tasks.prompts.name --apply';
    }

    /**
     * The prompts a language file holds that is not a prompts file.
     *
     * @param  ParsedFile  $file
     * @return list<string>
     */
    private static function misplacedPromptsOf(ParsedFile $file): array
    {
        $owner = LanguageFile::keyStartOf($file->path);

        if (str_ends_with($owner, '.'.LanguageFile::PROMPTS)) {
            return [];
        }

        $keys = array_map(static fn (string $key): string => "{$owner}.{$key}", array_keys(LanguageFile::of($file->statements)->texts));
        $prompts = array_filter($keys, LanguageFile::isPrompt(...));

        return array_values(array_map(static fn (string $key): string => "0\t{$key}\tstands in another file than prompts.php", $prompts));
    }

    /**
     * The key a call of __() looks up, or none for another call or a key that is worked out.
     */
    private static function keyOf(FuncCall $call): string|null
    {
        $isTranslation = $call->name instanceof Name && $call->name->toString() === '__' && ! $call->isPartialFunctionApplication();
        $key = $isTranslation ? $call->getArgs()[0]->value ?? null : null;

        if ($key instanceof String_) {
            return $key->value;
        }

        return null;
    }

    /**
     * What is wrong with looking the key up here, or none.
     */
    private static function faultOf(FuncCall $call, string $key): string|null
    {
        $isPrompt = LanguageFile::isPrompt($key);
        $method = self::around($call, ClassMethod::class);
        $methodName = $method instanceof ClassMethod ? Str::lower($method->name->toString()) : 'none';
        $isForAgent = self::isInAgentValue($call) || self::isInAgentClass($call) || str_contains($methodName, 'prompt');

        if ($isForAgent && ! $isPrompt && ! str_contains($key, self::NOTICES)) {
            return 'is sent to an agent but stands in no prompts file';
        }

        if ($isPrompt && ! $isForAgent && ! Str::contains($methodName, self::PROMPT_WORDS)) {
            return 'is a prompt, but no agent gets it here';
        }

        return null;
    }

    /**
     * Whether the call stands in a value that brings its text to an agent.
     */
    private static function isInAgentValue(Node $node): bool
    {
        for ($parent = $node->getAttribute('parent'); $parent instanceof Node; $parent = $parent->getAttribute('parent')) {
            $isValue = $parent instanceof New_ || $parent instanceof StaticCall;

            if ($isValue && $parent->class instanceof Name && in_array($parent->class->toString(), self::AGENT_VALUES, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the call stands in a state, or in a notice for an agent.
     */
    private static function isInAgentClass(Node $node): bool
    {
        $class = self::around($node, Class_::class);

        if (! $class instanceof Class_) {
            return false;
        }

        $isNotice = array_any(
            $class->implements,
            static fn (Name $name): bool => $name->toString() === AgentNotice::class,
        );

        return $isNotice || str_contains((string) $class->namespacedName, '\\States\\');
    }

    /**
     * The nearest node of the type around the node, or none.
     *
     * @param  Node  $node
     * @param  class-string<Node>  $type
     * @return Node|null
     */
    private static function around(Node $node, string $type): Node|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! Reflector::of($type)->isInstance($parent)) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a text for an agent outside the prompts is found, and a prompt that goes to a user',
                        ['tests/Fixtures/PromptTexts/Lamps.php'],
                        [
                            "22\tlamps.line\tis sent to an agent but stands in no prompts file",
                            "30\tlamps.refusal\tis sent to an agent but stands in no prompts file",
                            "38\tlamps.name\tis sent to an agent but stands in no prompts file",
                            "46\tlamps.prompts.title\tis a prompt, but no agent gets it here",
                        ],
                    ),
                    new FixtureCase(
                        'every text of a state is a prompt, but a notice for a user',
                        ['tests/Fixtures/PromptTexts/States/LampState.php'],
                        ["17\tlamps.states.text\tis sent to an agent but stands in no prompts file"],
                    ),
                    new FixtureCase(
                        'a prompt in another language file is found',
                        ['tests/Fixtures/PromptTexts/lang/en/lamps.php'],
                        ["0\tlamps.prompts.title\tstands in another file than prompts.php"],
                    ),
                ];
            }
        };
    }
}
