<?php

declare(strict_types=1);

namespace Tests\Support\Subjects;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\Parser;
use PhpToken;
use RuntimeException;
use Tests\Support\Attributes\Story;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WalkerTest;

/**
 * Reads a test file's declaration and attributes without parsing its methods.
 *
 * @phpstan-type Subject array{kind: 'class'|'path'|'invalid', name: string}
 * @phpstan-type TestClass array{name: string, parent: string, abstract: bool, walkers: int, stories: int, subjects: list<Subject>, domains: list<string>}
 */
final readonly class TestClassReader
{
    public function __construct(private Parser $parser) {}

    /**
     * The concrete or abstract class declared in the file, if it has one.
     *
     * @param  string  $path
     * @return list<TestClass>
     */
    public function in(string $path): array
    {
        $header = self::headerOf($path);

        if ($header === '') {
            return [];
        }

        $statements = $this->parser->parse($header) ?? [];
        $resolved = new NodeTraverser(new NameResolver())->traverse($statements);
        $class = new NodeFinder()->findFirstInstanceOf($resolved, Class_::class);

        if (! $class instanceof Class_ || ! isset($class->namespacedName)) {
            return [];
        }

        return [self::factsOf($class, $class->namespacedName->toString())];
    }

    /**
     * The file's source through the opening of its class declaration.
     */
    private static function headerOf(string $path): string
    {
        $stream = fopen($path, 'rb');

        if ($stream === false) {
            throw new RuntimeException("Cannot read the test declaration in {$path}.");
        }

        try {
            $source = '';

            while (($line = fgets($stream)) !== false) {
                $source .= $line;

                if (str_contains($line, '{')) {
                    $header = self::endingAtClass($source);

                    if ($header !== '') {
                        return $header;
                    }
                }
            }
        } finally {
            fclose($stream);
        }

        return '';
    }

    /**
     * The complete declaration with an empty body, once the source includes the named class's opening brace.
     */
    private static function endingAtClass(string $source): string
    {
        $depth = 0;
        $previous = 0;
        $hasClass = false;

        foreach (PhpToken::tokenize($source) as $token) {
            if ($token->isIgnorable()) {
                continue;
            }

            if ($previous === T_CLASS && $token->id === T_STRING) {
                $hasClass = true;
            }

            if ($token->text === '{') {
                $depth++;

                if ($hasClass) {
                    $header = substr($source, 0, $token->pos + 1);

                    return $header.str_repeat('}', $depth);
                }
            } elseif ($token->text === '}') {
                $depth--;
            }

            $previous = $token->id;
        }

        return '';
    }

    /**
     * The class's ancestry, the subject and walker marks on its declaration and the optional domains it is tested with.
     *
     * @param  Class_  $class
     * @param  string  $name
     * @return TestClass
     */
    private static function factsOf(Class_ $class, string $name): array
    {
        $subjects = [];
        $domains = [];
        $walkers = 0;
        $stories = 0;

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $attributeName = $attribute->name->toString();

                if (strcasecmp($attributeName, TestSubject::class) === 0) {
                    $subjects[] = self::subjectOf($attribute);
                } elseif (strcasecmp($attributeName, WalkerTest::class) === 0) {
                    $walkers++;
                } elseif (strcasecmp($attributeName, Story::class) === 0) {
                    $stories++;
                } elseif (strcasecmp($attributeName, RequiresOptionalDomain::class) === 0) {
                    $domains[] = self::subjectOf($attribute)['name'];
                }
            }
        }

        sort($domains);

        return [
            'name' => $name,
            'parent' => $class->extends?->toString() ?? '',
            'abstract' => $class->isAbstract(),
            'walkers' => $walkers,
            'stories' => $stories,
            'subjects' => $subjects,
            'domains' => $domains,
        ];
    }

    /**
     * The name or path in the attribute, including an invalid mark the guard must report.
     *
     * @param  Attribute  $attribute
     * @return Subject
     */
    private static function subjectOf(Attribute $attribute): array
    {
        $value = $attribute->args[0]->value ?? null;

        if (count($attribute->args) !== 1) {
            return [
                'kind' => 'invalid',
                'name' => '',
            ];
        }

        if ($value instanceof String_) {
            return [
                'kind' => 'path',
                'name' => $value->value,
            ];
        }

        if (
            $value instanceof ClassConstFetch
            && $value->class instanceof Name
            && $value->name instanceof Identifier
            && strtolower($value->name->toString()) === 'class'
        ) {
            return [
                'kind' => 'class',
                'name' => $value->class->toString(),
            ];
        }

        return [
            'kind' => 'invalid',
            'name' => '',
        ];
    }
}
