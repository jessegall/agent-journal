<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Override;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\HookHandlerReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\HookAttributeWriter;

/**
 * A state or behavior answers a hook through a method marked #[Hook(HookType::X)] and named onX; the stack walk finds
 * handlers by the attribute. Each fault is "line<TAB>" with the unmarked or misnamed method.
 *
 * @extends CodeValidator<string>
 */
final readonly class HookAttributeValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'hook-attribute:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            ...parent::paths(),
            base_path('tests/Engine'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/HookHandlerReader.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $unmarked = array_map(self::unmarkedFaultOf(...), HookHandlerReader::unmarkedIn($file->statements));
        $misnamed = array_map(self::misnamedFaultOf(...), HookHandlerReader::misnamedIn($file->statements));

        return [
            ...$unmarked,
            ...$misnamed,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Mark each hook handler with #[Hook(HookType::...)]: php tools/refactor hook-attributes --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new HookAttributeWriter();
    }

    /**
     * The fault of one unmarked handler.
     *
     * @param  array{0: ClassMethod, 1: string}  $handler
     * @return string
     */
    private static function unmarkedFaultOf(array $handler): string
    {
        [$method, $case] = $handler;

        return "{$method->getStartLine()}\t{$method->name} answers {$case} unmarked";
    }

    /**
     * The fault of one handler not named for the hook type it is marked with.
     *
     * @param  array{0: ClassMethod, 1: string}  $handler
     * @return string
     */
    private static function misnamedFaultOf(array $handler): string
    {
        [$method, $case] = $handler;

        return "{$method->getStartLine()}\t{$method->name} answers {$case}, so it is named on{$case}";
    }

    // ----------[ Tests ]----------

    /**
     * An unmarked handler is found; a marked one is not.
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
                        'an unmarked or misnamed hook handler is found, a marked one named for its type is not',
                        [
                            'tests/Fixtures/HookAttributes/ShelfState.php',
                        ],
                        [
                            "19\tonToolRequested answers ToolRequested unmarked",
                            "36\twhenStopping answers StopRequested, so it is named onStopRequested",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
