<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A command handler whose handle() gives back a record's id instead of the record. Each fault is
 * "line<TAB>Handler::handle".
 *
 * @extends CodeValidator<string>
 */
final readonly class HandlerReturnsRecordValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * The id name.
     */
    private const string ID_NAME = '/^id$|Id$/';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'handler-returns-record:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $handle = $class->getMethod('handle');
            $isHandler = $class->extends instanceof Name && $class->extends->getLast() === 'CommandHandler';
            $returns = $isHandler && $handle !== null ? NodeIndex::find($handle->stmts ?? [], self::returnsId(...)) : [];

            foreach ($returns as $return) {
                $faults[] = "{$return->getStartLine()}\t{$class->name}::handle";
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A handler gives back the record it has, never its id: return the model or resource, and let the caller '
            .'read its id.';
    }

    /**
     * Whether the node returns an id: a property named id or ending in Id, or a getKey() call.
     */
    private static function returnsId(Node $node): bool
    {
        if (! $node instanceof Return_) {
            return false;
        }

        $value = $node->expr;

        $isIdProperty = $value instanceof PropertyFetch
            && $value->name instanceof Identifier
            && self::regexMatch(self::ID_NAME, $value->name->name) === 1;

        $isKeyCall = $value instanceof MethodCall
            && $value->name instanceof Identifier
            && $value->name->name === 'getKey';

        return $isIdProperty || $isKeyCall;
    }

    // ----------[ Tests ]----------

    /**
     * A handler giving back an id is found.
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
                        'a handler returning an id or a key is found; one returning its record, and a non-handler, are not',
                        [
                            'tests/Fixtures/HandlerReturnsRecord',
                        ],
                        [
                            "15\tStockShelfHandler::handle",
                            "23\tLabelShelfHandler::handle",
                        ],
                    ),
                ];
            }
        };
    }
}
