<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Texts;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Attribute;
use PhpParser\Node\Const_;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\MatchArm;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\PropertyItem;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use Tests\Architecture\Support\NameWordSplitter;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Reads the texts of a PHP file, and decides by what each is handed to whether it shows on a page or to an agent.
 */
final readonly class PhpTextReader
{
    /**
     * A name with one of these words holds a text.
     */
    private const array TEXT_WORDS = [
        'brief',
        'caption',
        'confirm',
        'description',
        'empty',
        'heading',
        'help',
        'hint',
        'instructions',
        'label',
        'labels',
        'line',
        'message',
        'messages',
        'notice',
        'placeholder',
        'question',
        'reason',
        'refuse',
        'submit',
        'summary',
        'text',
        'title',
        'titled',
    ];

    /**
     * A parameter with one of these words takes a name the code reads.
     */
    private const array NAMING_WORDS = [
        'class',
        'command',
        'component',
        'event',
        'id',
        'key',
        'name',
        'program',
        'tool',
        'type',
        'value',
    ];

    /**
     * The attributes whose text an agent reads.
     */
    private const array TEXT_ATTRIBUTES = [
        'Description',
        'Help',
        'Instructions',
        'Title',
    ];

    /**
     * The calls that write to a log.
     */
    private const array LOG_CALLS = [
        'debug',
        'error',
        'info',
        'log',
        'logged',
        'warning',
    ];

    /**
     * The calls that take a name, a pattern or a query.
     */
    private const array CODE_CALLS = [
        'contains',
        'field',
        'insert',
        'json',
        'listen',
        'raw',
        'select',
        'selectone',
        'statement',
        'isgranted',
        'strlen',
        'str_contains',
        'str_replace',
        'str_starts_with',
        'str_ends_with',
        'explode',
        'implode',
        'startswith',
        'whereraw',
        'orwhereraw',
        'selectraw',
        'orderbyraw',
        'havingraw',
        'from',
    ];

    /**
     * A name with one of these words holds a shell command or a marker the code replaces.
     */
    private const array CODE_NAME_WORDS = [
        'command',
        'marker',
    ];

    /**
     * What a line of a Dockerfile starts with.
     */
    private const string DOCKERFILE_LINE = '/^\s*(FROM|COPY|RUN|USER|ENV|WORKDIR|ARG|CMD|ENTRYPOINT|LABEL|EXPOSE|Dockerfile)\b/';

    /**
     * Every text of the file, a name or a code left out.
     *
     * @param  array<Node>  $statements
     * @param  string  $path
     * @return list<ProjectText>
     */
    public function textsOf(array $statements, string $path): array
    {
        $texts = [];

        foreach (TreeFile::findIn($statements, $this->isWhole(...)) as $node) {
            $phrase = TextPhrase::of($node);

            if ($this->hasWords($phrase->words)) {
                $texts[] = $this->textAt($node, $phrase, $path);
            }
        }

        return array_values(array_filter($texts));
    }

    /**
     * The text with its key or the reason it stays; null for a single word that is a name.
     */
    private function textAt(Node $node, TextPhrase $phrase, string $path): ProjectText|null
    {
        $words = $phrase->words;
        $holder = $this->holderOf($node);
        $name = $this->nameOf($holder);
        $isSentence = str_contains(trim($words), ' ');
        $isNamedText = $this->namesText($name);
        $line = $node->getStartLine();
        $reason = $this->reasonToStay($holder, $name, $words);

        if ($reason->isDefined()) {
            if ($isSentence) {
                return ProjectText::left($words, $path, $line, $reason->get());
            }

            return null;
        }

        $isLabel = $this->memberAround($node) === 'label';

        if ($isNamedText && ! $isLabel && $this->isCodeWord($words)) {
            return ProjectText::left($words, $path, $line, 'a single word in small letters, so a name');
        }

        $isShownWord = $holder instanceof Const_ ? $this->isShown($holder, $words) : $this->isShownArgument($holder, $name, $words);

        if ($isNamedText || $isSentence || $isShownWord) {
            return ProjectText::moved(
                $words,
                $path,
                $line,
                $this->keyOf($node, $name),
                $node,
                $phrase->arguments,
            );
        }

        return null;
    }

    /**
     * Whether the constant holds one word with a capital that its class hands on as it is, such as the label of a field; a word the
     * class compares, joins to another or gives to a function is a name.
     */
    private function isShown(Const_ $constant, string $words): bool
    {
        $name = $constant->name->toString();
        $class = $constant->getAttribute('parent')?->getAttribute('parent');

        if ($class === null || preg_match('/^\p{Lu}\p{Ll}+$/u', $words) !== 1) {
            return false;
        }

        $isUse = static fn (Node $node): bool => $node instanceof Expr\ClassConstFetch
            && $node->name instanceof Identifier && $node->name->toString() === $name;

        $uses = TreeFile::findIn($class, $isUse);

        return $uses !== [] && array_all($uses, $this->isHandedOn(...));
    }

    /**
     * Whether one word with a capital fills a plain text of a value that a page is sent, such as what stands beside a
     * choice; a parameter that says it is a name, a type or a key is left out.
     */
    private function isShownArgument(Node $holder, string $name, string $words): bool
    {
        $call = $holder instanceof Arg ? $holder->getAttribute('parent') : null;

        if (! $call instanceof Expr\New_ || ! $call->class instanceof Name || preg_match('/^\p{Lu}\p{Ll}+…?$/u', $words) !== 1) {
            return false;
        }

        $written = CodebaseTree::resolvedNameOf($call->class);
        $class = in_array($written, ['self', 'static'], true) ? self::classAround($holder) : $written;

        $isPageValue = preg_match('/\\\\Data\\\\\w+Data$/', $class) === 1
            || array_any(self::ancestorsOf($class), static fn (string $ancestor): bool => $ancestor === JournalData::class);

        return $isPageValue && array_intersect(NameWordSplitter::of($name), self::NAMING_WORDS) === [];
    }

    /**
     * Whether the value is an argument of a method, or given back as it is.
     */
    private function isHandedOn(Node $value): bool
    {
        $holder = $this->holderOf($value);

        if ($holder instanceof Arg) {
            $call = $holder->getAttribute('parent');
            $isOfText = $call instanceof Expr\StaticCall && $call->class instanceof Name && $call->class->getLast() === 'Str';

            return ! $isOfText && ! $call instanceof Expr\FuncCall;
        }

        return $this->isLabelLocal($holder) || $holder instanceof Stmt\Return_ || $holder instanceof ArrayItem || $holder instanceof Expr\ArrowFunction;
    }

    /**
     * Whether it is label local.
     */
    private function isLabelLocal(Node $holder): bool
    {
        return $holder instanceof Expr\Assign && $this->namesText(TextPhrase::nameOf($holder->var));
    }

    /**
     * Why nobody reads the text; empty when somebody may.
     *
     * @param  Node  $holder
     * @param  string  $name
     * @param  string  $words
     * @return Option<string>
     */
    private function reasonToStay(Node $holder, string $name, string $words): Option
    {
        $call = $holder instanceof Arg ? $holder->getAttribute('parent') : null;
        $callName = $call === null ? '' : strtolower($this->callNameOf($call));

        return match (true) {
            $callName === '__' => new Some('a key'),
            $call instanceof Attribute && ! in_array($this->callNameOf($call), self::TEXT_ATTRIBUTES, true) => new Some('a name in an attribute'),
            in_array($callName, self::LOG_CALLS, true) => new Some('a line of a log'),
            preg_match('/^(select|insert|create|update|delete|drop|alter|with|set)\s/', $words) === 1 => new Some('a query'),
            preg_match('/^([\/~#]).*\1[a-zA-Z]*$/s', $words) === 1 => new Some('a pattern'),
            preg_match('/^\{[a-z_.]+\}$/', $words) === 1 => new Some('a value the screen fills in'),
            $this->memberAround($holder) === 'rules' => new Some('a rule for a form'),
            $this->memberAround($holder) === 'words' => new Some('a word of the script language'),
            in_array($callName, self::CODE_CALLS, true) => new Some('a value the code compares or looks up'),
            preg_match('/^[^\p{Lu}:].*(&&|\$\(|; |\| |>\/)|^[a-z\/.]+ -/su', $words) === 1 => new Some('a command of the shell'),
            preg_match('/^\w+<|^(\*\*\*|#) |\b[a-z]+(_[a-z]+)+ as |[a-z]+[A-Z][a-z]+ as /', $words) === 1 => new Some('a name the code reads'),
            $this->isDeveloperError($holder, $call) => new Some('an error only a developer sees'),
            $this->isDockerfile($words) => new Some('a line of a Dockerfile'),
            preg_match('/^\{\{ [a-z_]+ \}\}$/', $words) === 1 => new Some('a marker the code replaces'),
            preg_match('/^[A-Za-z]+ error \d+:?$|^exit :\w+$/', $words) === 1 => new Some('a line of program output'),
            $this->namesCode($holder, $name) => new Some('a command of the shell or a marker the code replaces'),
            $this->isArtisanDescription($holder, $name) => new Some('what an artisan command says to a developer'),
            $holder instanceof Expr\BinaryOp,
            $holder instanceof Expr\ArrayDimFetch => new Some('a value the code compares or looks up'),
            default => new None(),
        };
    }

    /**
     * Whether the text is one or more lines of a Dockerfile, its placeholders left out.
     */
    private function isDockerfile(string $words): bool
    {
        $withoutPlaceholders = MatchRemover::remove('/:[a-z_]+/', $words);

        return preg_match(self::DOCKERFILE_LINE, $withoutPlaceholders) === 1;
    }

    /**
     * Whether the constant or property is named for a shell command or a marker.
     */
    private function namesCode(Node $holder, string $name): bool
    {
        $isMember = $holder instanceof Const_ || $holder instanceof PropertyItem;

        return $isMember && array_intersect(NameWordSplitter::of($name), self::CODE_NAME_WORDS) !== [];
    }

    /**
     * Whether the text is the description of an artisan command, which only a developer reads.
     */
    private function isArtisanDescription(Node $holder, string $name): bool
    {
        if (! $holder instanceof PropertyItem || $name !== 'description') {
            return false;
        }

        return array_any(self::ancestorsOf(self::classAround($holder)), static fn (string $ancestor): bool => $ancestor === 'Illuminate\Console\Command');
    }

    /**
     * Whether the text is the message of an exception that is no refusal.
     */
    private function isDeveloperError(Node $holder, Node|null $call = null): bool
    {
        if (! $call instanceof Expr\New_ || ! $call->class instanceof Name) {
            return false;
        }

        $class = CodebaseTree::resolvedNameOf($call->class);

        if (in_array($class, ['self', 'static'], true)) {
            $class = self::classAround($holder);
        }

        $ancestors = self::ancestorsOf($class);
        $isException = array_any($ancestors, static fn (string $ancestor): bool => preg_match('/(Exception|Error)$/', $ancestor) === 1);

        return $isException && ! array_any($ancestors, str_ends_with(?, 'Refusal'));
    }

    /**
     * The class and every class it extends.
     *
     * @param  string  $class
     * @return list<string>
     */
    public static function ancestorsOf(string $class): array
    {
        $ancestors = [$class];

        while (ParsedFile::isLoadable($class)) {
            $parent = ParsedFile::reflectionOf($class)->parent();

            if ($parent->isEmpty()) {
                break;
            }

            $class = $parent->get()->name();

            $ancestors[] = $class;
        }

        return $ancestors;
    }

    /**
     * The key the place of the text gives.
     */
    private function keyOf(Node $node, string $name): string
    {
        return TextKeyName::ofClass(self::classAround($node), [
            $this->memberAround($node),
            $this->fieldAround($node),
            $name,
        ]);
    }

    /**
     * Whether the node is a text as a whole, not a part of a longer one.
     */
    private function isWhole(Node $node): bool
    {
        $isText = $node instanceof Scalar\String_ || $node instanceof Scalar\InterpolatedString || $node instanceof Expr\BinaryOp\Concat;

        $parent = $node->getAttribute('parent');
        $isKey = $parent instanceof ArrayItem && $parent->key === $node;

        return $isText && ! $isKey && ! $parent instanceof Expr\BinaryOp\Concat;
    }

    /**
     * What the text is handed to, past the arrays, ternaries and matches around it.
     */
    private function holderOf(Node $node): Node
    {
        $holder = $node->getAttribute('parent');

        while ($holder instanceof Expr\Ternary || $holder instanceof Expr\Match_ || $holder instanceof MatchArm
            || $holder instanceof Expr\Array_ || $holder instanceof Expr\BinaryOp\Coalesce || $holder instanceof ArrayItem && ! $holder->key instanceof Scalar\String_) {
            $holder = $holder->getAttribute('parent');
        }

        return $holder;
    }

    /**
     * The name the text gets in the code: its key in an array, the parameter it fills, its constant or its method.
     */
    private function nameOf(Node $holder): string
    {
        return match (true) {
            $holder instanceof ArrayItem && $holder->key instanceof Scalar\String_ => $holder->key->value,
            $holder instanceof Const_, $holder instanceof PropertyItem => $holder->name->toString(),
            $holder instanceof Param => RelationApiWriter::parameterName($holder),
            $holder instanceof Arg => $this->parameterOf($holder),
            $holder instanceof Expr\Assign => TextPhrase::nameOf($holder->var),
            default => $this->memberAround($holder),
        };
    }

    /**
     * The parameter an argument fills, or the call itself when the project does not declare it.
     */
    private function parameterOf(Arg $argument): string
    {
        if ($argument->name !== null) {
            return $argument->name->toString();
        }

        $call = $argument->getAttribute('parent');
        $position = (int) array_search($argument, $call->args, true);
        $class = $call->class ?? null;
        $callName = $this->callNameOf($call);

        if (! $class instanceof Name) {
            return $callName;
        }

        $name = CodebaseTree::resolvedNameOf($class);
        $type = in_array($name, ['self', 'static'], true) ? self::classAround($call) : $name;
        $method = $call instanceof Expr\StaticCall ? $callName : '__construct';

        if (! ParsedFile::isLoadable($type) || ! ParsedFile::reflectionOf($type)->hasMethod($method)) {
            return $callName;
        }

        $parameters = ParsedFile::reflectionOf($type)->method($method)->parameters();

        if (isset($parameters[$position])) {
            return $parameters[$position]->name();
        }

        return $callName;
    }

    /**
     * @param  Node  $call
     * @return string
     */
    private function callNameOf(Node $call): string
    {
        $name = match (true) {
            $call instanceof Expr\New_ => $call->class,
            $call instanceof Attribute => $call->name,
            default => $call->name ?? null,
        };

        return match (true) {
            $name instanceof Name => $name->getLast(),
            $name instanceof Identifier => $name->toString(),
            default => '',
        };
    }

    /**
     * The method, constant or property around the node.
     */
    private function memberAround(Node $node): string
    {
        while ($node !== null) {
            if ($node instanceof Stmt\ClassMethod || $node instanceof Const_ || $node instanceof PropertyItem) {
                return $node->name->toString();
            }

            $node = $node->getAttribute('parent');
        }

        return '';
    }

    /**
     * The key of the array the text stands in, past the call that takes it, such as the argument a tool describes.
     */
    private function fieldAround(Node $node): string
    {
        $holder = $this->holderOf($node);

        while ($holder instanceof Arg || $holder instanceof Expr\MethodCall || $holder instanceof Expr\StaticCall) {
            $holder = $holder->getAttribute('parent');
        }

        if ($holder instanceof ArrayItem && $holder->key instanceof Scalar\String_) {
            return $holder->key->value;
        }

        return '';
    }

    /**
     * The full name of the class around the node.
     */
    public static function classAround(Node|null $node = null): string
    {
        while ($node !== null && (! $node instanceof Stmt\ClassLike || $node->namespacedName === null)) {
            $node = $node->getAttribute('parent');
        }

        return $node?->namespacedName->toString() ?? '';
    }

    /**
     * @param  string  $name
     * @return bool
     */
    private function namesText(string $name): bool
    {
        return array_intersect(NameWordSplitter::of($name), self::TEXT_WORDS) !== [];
    }

    /**
     * Whether the words are one word in small letters, which the code gives a meaning to.
     */
    private function isCodeWord(string $words): bool
    {
        return preg_match('/^[^\s\p{Lu}…]+$/u', trim($words)) === 1;
    }

    /**
     * @param  string  $words
     * @return bool
     */
    private function hasWords(string $words): bool
    {
        $withoutArguments = MatchRemover::remove('/:[a-z_]+/', $words);

        return preg_match('/\p{L}{2,}/u', $withoutArguments) === 1;
    }
}
