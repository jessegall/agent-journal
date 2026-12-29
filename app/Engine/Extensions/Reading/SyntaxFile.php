<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Reading;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use PhpParser\ErrorHandler\Collecting;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

/**
 * One PHP file of an extension as a syntax tree with full class names; nothing of it is run.
 */
final readonly class SyntaxFile
{
    /**
     * @param  array<int, Node>  $statements
     */
    private function __construct(public array $statements) {}

    /**
     * The tree of the code; none for code that does not parse.
     *
     * @param  string  $code
     * @return Option<self>
     */
    public static function parse(string $code): Option
    {
        $errors = new Collecting();
        $statements = new ParserFactory()->createForNewestSupportedVersion()->parse($code, $errors);

        if ($errors->hasErrors()) {
            return new None();
        }

        return Option::fromValue($statements)->map(self::resolved(...));
    }

    /**
     * The file of the statements, with every name written in full.
     *
     * @param  array<int, Node>  $statements
     * @return self
     */
    private static function resolved(array $statements): self
    {
        $traverser = new NodeTraverser(new NameResolver(null, ['replaceNodes' => true]));

        return new self($traverser->traverse($statements));
    }

    /**
     * Every node of the type in the file.
     *
     * @template TNode of Node
     *
     * @param  class-string<TNode>  $type
     * @return list<TNode>
     */
    public function nodes(string $type): array
    {
        return array_values(new NodeFinder()->findInstanceOf($this->statements, $type));
    }

    /**
     * The first class the file declares.
     *
     * @return Option<Class_>
     */
    public function declaredClass(): Option
    {
        return Option::fromValue($this->nodes(Class_::class)[0] ?? null);
    }

    /**
     * The value the expression is written as; none for one that is worked out while it runs.
     *
     * @param  Expr  $expression
     * @return Option<mixed>
     */
    public static function literal(Expr $expression): Option
    {
        return LiteralValue::of($expression);
    }
}
