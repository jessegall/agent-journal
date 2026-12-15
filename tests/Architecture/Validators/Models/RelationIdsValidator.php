<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A relation's records read with their generated get or all read only to be turned into ids, where the relation API
 * writes an ids read of its own. Each fault is "line<TAB>fault".
 *
 * @extends CodeValidator<string>
 */
final readonly class RelationIdsValidator extends CodeValidator
{
    /**
     * The name a generated read of a relation's records starts with.
     */
    private const string RECORDS_READ = '/^(get|all)[A-Z]/';

    /**
     * The name of a method that turns records into their ids.
     */
    private const string IDS_MAPPER = 'idsOf';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'relation-ids:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $read) {
            if (self::isRecordsRead($read) && self::isOnlyTurnedIntoIds($read)) {
                $name = $read->name instanceof Identifier ? $read->name->toString() : '';

                $faults[] = "{$read->getStartLine()}\t{$name}() read only for its ids";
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
        return 'Read the ids of a relation with the ids read the relation API writes for it, such as '
            .'messagesAwaitingReaderIds(...), never by reading the records and turning them into ids.';
    }

    /**
     * Whether the call is a generated read of a relation's records.
     */
    private static function isRecordsRead(MethodCall $read): bool
    {
        return $read->name instanceof Identifier && preg_match(self::RECORDS_READ, $read->name->toString()) === 1;
    }

    /**
     * Whether what the read gives goes straight into ids: pluck('id'), modelKeys(), or a method named idsOf.
     */
    private static function isOnlyTurnedIntoIds(MethodCall $read): bool
    {
        $parent = $read->getAttribute('parent');

        if ($parent instanceof MethodCall && $parent->var === $read) {
            return self::isIdsChain($parent);
        }

        $call = $parent instanceof Arg ? $parent->getAttribute('parent') : null;

        return ($call instanceof StaticCall || $call instanceof MethodCall)
            && $call->name instanceof Identifier
            && $call->name->toString() === self::IDS_MAPPER;
    }

    /**
     * Whether the call on the read's records takes their ids: pluck('id') or modelKeys().
     */
    private static function isIdsChain(MethodCall $call): bool
    {
        $name = $call->name instanceof Identifier ? $call->name->toString() : '';

        if ($name === 'modelKeys') {
            return true;
        }

        $first = $call->getArgs()[0]->value ?? null;

        return $name === 'pluck' && $first instanceof String_ && $first->value === 'id';
    }

    // ----------[ Tests ]----------

    /**
     * No relation's records are read only to be turned into ids.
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
                        'records plucked to ids, handed to idsOf or asked their keys are found; titles and an ids read are not',
                        [
                            'tests/Fixtures/RelationIds',
                        ],
                        [
                            "13\tgetLentBooks() read only for its ids",
                            "18\tallBooks() read only for its ids",
                            "23\tgetLentBooks() read only for its ids",
                        ],
                    ),
                ];
            }
        };
    }
}
