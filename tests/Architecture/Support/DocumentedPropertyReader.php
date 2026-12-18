<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\ClassLike;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PropertyTagValueNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\ConstExprParser;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPStan\PhpDocParser\Parser\TokenIterator;
use PHPStan\PhpDocParser\Parser\TypeParser;
use PHPStan\PhpDocParser\ParserConfig;

/**
 * The properties a class's doc block names, such as a model's columns and relations, each with the type it reads as,
 * and the names it lets be written.
 */
final readonly class DocumentedPropertyReader
{
    /**
     * The tag of a property that is only read.
     */
    private const string READ_TAG = '@property-read';

    /**
     * The tag of a property that is only written.
     */
    private const string WRITE_TAG = '@property-write';

    /**
     * @param  array<string, TypeNode>  $types
     * @param  list<string>  $writable
     */
    public function __construct(
        public array $types,
        public array $writable,
    ) {}

    /**
     * The properties the class's doc block names, of one read and written apart the type read.
     */
    public static function of(ClassLike $class): self
    {
        $types = [];
        $writable = [];

        foreach (self::parsedDocumentOf($class)->getTags() as $tag) {
            $value = $tag->value;

            if (! $value instanceof PropertyTagValueNode) {
                continue;
            }

            $name = substr($value->propertyName, 1);
            $isWritten = $tag->name !== self::READ_TAG;
            $isRead = $tag->name !== self::WRITE_TAG;

            if ($isRead || ! isset($types[$name])) {
                $types[$name] = $value->type;
            }

            if ($isWritten) {
                $writable[] = $name;
            }
        }

        return new self($types, $writable);
    }

    /**
     * The class's doc block as the doc comment parser reads it.
     */
    private static function parsedDocumentOf(ClassLike $class): PhpDocNode
    {
        $comment = $class->getDocComment()?->getText() ?? '/** */';
        $config = new ParserConfig([]);
        $tokens = new TokenIterator(new Lexer($config)->tokenize($comment));
        $constants = new ConstExprParser($config);

        return new PhpDocParser($config, new TypeParser($config, $constants), $constants)->parse($tokens);
    }
}
