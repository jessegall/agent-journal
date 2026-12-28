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
    private const array TEXT_ATTRIBUTES = ['Description', 'Help', 'Instructions', 'Title'];

    /**
     * The calls that write to a log.
     */
    private const array LOG_CALLS = ['debug', 'error', 'info', 'log', 'logged', 'warning'];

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
        'expression',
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
     * A name with one of these words holds a shell command, a query or a marker the code replaces.
     */
    private const array CODE_NAME_WORDS = ['command', 'marker', 'query', 'selection', 'signature'];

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
        $reason = $this->reasonToStay($holder, $words, $name);

        foreach ($reason as $why) {
            if ($isSentence) {
                return ProjectText::left($words, $path, $line, $this->keyOf($node, $name), $why);
            }

            return null;
        }

        $isLabel = $this->memberAround($node)->select('label')->isDefined();

        if ($isNamedText && ! $isLabel && $this->isCodeWord($words)) {
            return ProjectText::left($words, $path, $line, $this->keyOf($node, $name), 'a single word in small letters, so a name');
        }

        $isShownWord = $holder instanceof Const_ ? $this->isShown($holder, $words) : $this->isShownArgument($holder, $words, $name);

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
     *
     * @param  Node  $holder
     * @param  string  $words
     * @param  Option<string>  $name
     * @return bool
     */
    private function isShownArgument(Node $holder, string $words, Option $name = new None()): bool
    {
        $call = $holder instanceof Arg ? $holder->getAttribute('parent') : null;

        if (! $call instanceof Expr\New_ || ! $call->class instanceof Name || preg_match('/^\p{Lu}\p{Ll}+…?$/u', $words) !== 1) {
            return false;
        }

        $written = CodebaseTree::resolvedNameOf($call->class);
        $isPageValue = self::classWritten($written, $holder)->filter(self::isPageValueClass(...))->isDefined();

        return $isPageValue && array_intersect(self::wordsOf($name), self::NAMING_WORDS) === [];
    }

    /**
     * Whether the class is a value a page is sent.
     */
    private static function isPageValueClass(string $class): bool
    {
        return preg_match('/\\\\Data\\\\\w+Data$/', $class) === 1
            || array_any(self::ancestorsOf($class), static fn (string $ancestor): bool => $ancestor === JournalData::class);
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
        if (! $holder instanceof Expr\Assign) {
            return false;
        }

        $name = TextPhrase::nameOf($holder->var);

        return $this->namesText(new Some($name));
    }

    /**
     * Why nobody reads the text; empty when somebody may.
     *
     * @param  Node  $holder
     * @param  string  $words
     * @param  Option<string>  $name
     * @return Option<string>
     */
    private function reasonToStay(Node $holder, string $words, Option $name = new None()): Option
    {
        $call = $holder instanceof Arg ? $holder->getAttribute('parent') : null;
        $callName = Option::fromValue($call)->flatMap(self::callNameOf(...))->map(strtolower(...));

        return match (true) {
            $callName->select('__')->isDefined() => new Some('a key'),
            $call instanceof Attribute && ! self::isTextAttribute($call) => new Some('a name in an attribute'),
            self::isOneOf(self::LOG_CALLS, $callName) => new Some('a line of a log'),
            preg_match('/^(select|insert|create|update|delete|drop|alter|with|set|begin|case when)\s|\{ .+ \}$|, \?\)$/', $words) === 1 => new Some('a query'),
            str_contains($words, 'redis.call(') => new Some('a script Redis runs'),
            preg_match('/^([\/~#]).*\1[a-zA-Z]*$/s', $words) === 1 => new Some('a pattern'),
            preg_match('/^[A-Z][a-z]+ realm=/', $words) === 1 => new Some('a header of a response'),
            $name->select('rel')->isDefined() => new Some('an attribute of a link'),
            preg_match('/^\{[a-z_.]+\}$/', $words) === 1 => new Some('a value the screen fills in'),
            $this->memberAround($holder)->select('rules')->isDefined() => new Some('a rule for a form'),
            $this->memberAround($holder)->select('words')->isDefined() => new Some('a word of the script language'),
            self::isOneOf(self::CODE_CALLS, $callName) => new Some('a value the code compares or looks up'),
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
     * Whether the attribute is one whose texts a user reads.
     */
    private static function isTextAttribute(Attribute $attribute): bool
    {
        return self::isOneOf(self::TEXT_ATTRIBUTES, self::callNameOf($attribute));
    }

    /**
     * Whether the name is one of the names.
     *
     * @param  list<string>  $names
     * @param  Option<string>  $name
     * @return bool
     */
    private static function isOneOf(array $names, Option $name = new None()): bool
    {
        return $name->filter(in_array(?, $names, true))->isDefined();
    }

    /**
     * The words of a name; none for a text without a name.
     *
     * @param  Option<string>  $name
     * @return list<string>
     */
    private static function wordsOf(Option $name = new None()): array
    {
        return $name->map(NameWordSplitter::of(...))->getOrElse([]);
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
     *
     * @param  Node  $holder
     * @param  Option<string>  $name
     * @return bool
     */
    private function namesCode(Node $holder, Option $name = new None()): bool
    {
        $isMember = $holder instanceof Const_ || $holder instanceof PropertyItem;

        return $isMember && array_intersect(self::wordsOf($name), self::CODE_NAME_WORDS) !== [];
    }

    /**
     * Whether the text is the description of an artisan command, which only a developer reads.
     *
     * @param  Node  $holder
     * @param  Option<string>  $name
     * @return bool
     */
    private function isArtisanDescription(Node $holder, Option $name = new None()): bool
    {
        if (! $holder instanceof PropertyItem || $name->select('description')->isEmpty()) {
            return false;
        }

        return self::classAround($holder)->filter(self::isArtisanCommand(...))->isDefined();
    }

    /**
     * Whether the class is an artisan command.
     */
    private static function isArtisanCommand(string $class): bool
    {
        return array_any(self::ancestorsOf($class), static fn (string $ancestor): bool => $ancestor === 'Illuminate\Console\Command');
    }

    /**
     * Whether the text is the message of an exception that is no refusal.
     */
    private function isDeveloperError(Node $holder, Node|null $call = null): bool
    {
        if (! $call instanceof Expr\New_ || ! $call->class instanceof Name) {
            return false;
        }

        $written = CodebaseTree::resolvedNameOf($call->class);
        $ancestors = self::classWritten($written, $holder)->map(self::ancestorsOf(...))->getOrElse([]);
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
     *
     * @param  Node  $node
     * @param  Option<string>  $name
     * @return string
     */
    private function keyOf(Node $node, Option $name = new None()): string
    {
        return TextKeyName::ofClass([
            ...$this->memberAround($node),
            ...$this->fieldAround($node),
            ...$name,
        ], self::classAround($node));
    }

    /**
     * Whether the node is a text as a whole, not a part of a longer one.
     */
    private function isWhole(Node $node): bool
    {
        $isText = $node instanceof Scalar\String_ || $node instanceof Scalar\InterpolatedString || $node instanceof Expr\BinaryOp\Concat;

        $parent = $node->getAttribute('parent');
        $isKey = $parent instanceof ArrayItem && $parent->key === $node;
        $isCondition = $parent instanceof MatchArm && $parent->body !== $node;

        return $isText && ! $isKey && ! $isCondition && ! $parent instanceof Expr\BinaryOp\Concat;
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
     * The name the text gets in the code: its key in an array, the parameter it fills, its constant or its method; none
     * when the code gives it none.
     *
     * @param  Node  $holder
     * @return Option<string>
     */
    private function nameOf(Node $holder): Option
    {
        return match (true) {
            $holder instanceof ArrayItem && $holder->key instanceof Scalar\String_ => new Some($holder->key->value),
            $holder instanceof Const_, $holder instanceof PropertyItem => new Some($holder->name->toString()),
            $holder instanceof Param => new Some(RelationApiWriter::parameterName($holder)),
            $holder instanceof Arg => $this->parameterOf($holder),
            $holder instanceof Expr\Assign => new Some(TextPhrase::nameOf($holder->var)),
            default => $this->memberAround($holder),
        };
    }

    /**
     * The parameter an argument fills, or the call itself when the project does not declare it; none for a call
     * without a written name.
     *
     * @param  Arg  $argument
     * @return Option<string>
     */
    private function parameterOf(Arg $argument): Option
    {
        if ($argument->name !== null) {
            return new Some($argument->name->toString());
        }

        $call = $argument->getAttribute('parent');
        $position = (int) array_search($argument, $call->args, true);
        $class = $call->class ?? null;
        $callName = self::callNameOf($call);

        if (! $class instanceof Name) {
            return $callName;
        }

        $written = CodebaseTree::resolvedNameOf($class);
        $method = $call instanceof Expr\StaticCall ? $callName : new Some('__construct');
        $parameter = self::classWritten($written, $call)->flatMap(self::parameterAt(?, $position, $method));

        return $parameter->orElse($callName);
    }

    /**
     * The name of the parameter at the position of the class's method; none when the project does not declare it.
     *
     * @param  string  $type
     * @param  int  $position
     * @param  Option<string>  $method
     * @return Option<string>
     */
    private static function parameterAt(string $type, int $position, Option $method = new None()): Option
    {
        foreach ($method as $name) {
            if (ParsedFile::isLoadable($type) && ParsedFile::reflectionOf($type)->hasMethod($name)) {
                $parameters = ParsedFile::reflectionOf($type)->method($name)->parameters();

                return Option::fromValue($parameters[$position] ?? null)->map(static fn ($parameter): string => $parameter->name());
            }
        }

        return new None();
    }

    /**
     * The class a written name stands for: the class around the node for self and static, else the name itself.
     *
     * @param  string  $written
     * @param  Node  $node
     * @return Option<string>
     */
    private static function classWritten(string $written, Node $node): Option
    {
        if (in_array($written, ['self', 'static'], true)) {
            return self::classAround($node);
        }

        return new Some($written);
    }

    /**
     * The name the call is written with; none for a call of a computed name or an anonymous class.
     *
     * @param  Node  $call
     * @return Option<string>
     */
    private static function callNameOf(Node $call): Option
    {
        $name = match (true) {
            $call instanceof Expr\New_ => $call->class,
            $call instanceof Attribute => $call->name,
            default => $call->name ?? null,
        };

        return match (true) {
            $name instanceof Name => new Some($name->getLast()),
            $name instanceof Identifier => new Some($name->toString()),
            default => new None(),
        };
    }

    /**
     * The method, constant or property around the node; none for a node outside them.
     *
     * @param  Node  $node
     * @return Option<string>
     */
    private function memberAround(Node $node): Option
    {
        while ($node !== null) {
            if ($node instanceof Stmt\ClassMethod || $node instanceof Const_ || $node instanceof PropertyItem) {
                return new Some($node->name->toString());
            }

            $node = $node->getAttribute('parent');
        }

        return new None();
    }

    /**
     * The key of the array the text stands in, past the call that takes it, such as the argument a tool describes; none
     * for a text in no keyed array.
     *
     * @param  Node  $node
     * @return Option<string>
     */
    private function fieldAround(Node $node): Option
    {
        $holder = $this->holderOf($node);

        while ($holder instanceof Arg || $holder instanceof Expr\MethodCall || $holder instanceof Expr\StaticCall) {
            $holder = $holder->getAttribute('parent');
        }

        if ($holder instanceof ArrayItem && $holder->key instanceof Scalar\String_) {
            return new Some($holder->key->value);
        }

        return new None();
    }

    /**
     * The full name of the named class around the node; none for a node in no named class.
     *
     * @param  Node  $node
     * @return Option<string>
     */
    public static function classAround(Node $node): Option
    {
        $around = $node;

        while ($around !== null && (! $around instanceof Stmt\ClassLike || $around->namespacedName === null)) {
            $around = $around->getAttribute('parent');
        }

        return Option::fromValue($around)->map(static fn (Stmt\ClassLike $class): string => $class->namespacedName->toString());
    }

    /**
     * Whether the name says the value is a text.
     *
     * @param  Option<string>  $name
     * @return bool
     */
    private function namesText(Option $name = new None()): bool
    {
        return array_intersect(self::wordsOf($name), self::TEXT_WORDS) !== [];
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
