<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Data\EmptyBuildWriter;

/**
 * A data class, DTO or resource built from an empty array, where from() without an argument builds the same. Each fault
 * is "line<TAB>Class::from([])".
 *
 * @extends CodeValidator<string>
 */
final readonly class EmptyBuildValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'empty-builds:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        return array_map(
            static fn (StaticCall $call): string => "{$call->getStartLine()}\t".self::nameOf($call).'::from([])',
            self::buildsIn($file->statements),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Build it with from() and leave the empty array out. Fix them all with '
            .'php tools/refactor empty-builds --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new EmptyBuildWriter();
    }

    /**
     * Each from([]) on a data class, DTO or resource. A class held in a variable, self and static count too: only a data
     * class takes an array there, since an enum's from() takes its value.
     *
     * @param  array<Node>  $statements
     * @return list<StaticCall>
     */
    public static function buildsIn(array $statements): array
    {
        $calls = NodeIndex::findInstanceOf($statements, StaticCall::class);

        return array_values(array_filter(
            $calls,
            static fn (StaticCall $call): bool => self::givesEmptyArray($call) && self::buildsData($call),
        ));
    }

    /**
     * Whether the call is from() with an empty array and nothing else.
     */
    private static function givesEmptyArray(StaticCall $call): bool
    {
        $isFrom = $call->name instanceof Identifier && $call->name->toString() === 'from';
        $argument = $call->args[0] ?? null;

        if (! $isFrom || count($call->args) !== 1 || ! $argument instanceof Arg) {
            return false;
        }

        return $argument->value instanceof Array_ && $argument->value->items === [];
    }

    /**
     * Whether the class of the call is one of Laravel Data, or is not known by its name.
     */
    private static function buildsData(StaticCall $call): bool
    {
        if (! $call->class instanceof Name || $call->class->isSpecialClassName()) {
            return true;
        }

        $class = $call->class->getAttribute('resolvedName', $call->class)->toString();

        return ParsedFile::extendsType($class, BaseData::class);
    }

    /**
     * The class of the call as the code names it, or "class" when a variable holds it.
     */
    private static function nameOf(StaticCall $call): string
    {
        return $call->class instanceof Name ? $call->class->getLast() : 'class';
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'an empty array given to a data class, a DTO, a resource, static or a class in a variable is found; '
                        .'values, no argument and a class that is no data are not',
                        ['tests/Fixtures/EmptyBuilds'],
                        [
                            "18\tstatic::from([])",
                            "16\tLampData::from([])",
                            "17\tLampInput::from([])",
                            "18\tLampResource::from([])",
                            "19\tclass::from([])",
                        ],
                    ),
                ];
            }
        };
    }
}
