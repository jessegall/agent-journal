<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Edits;

use App\Engine\Options\Option;
use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Points every use of one enum case at another case of the same enum, outside the enum itself, so cases can be
 * merged before the old ones are deleted:
 *
 *   php tools/refactor replace-enum-cases App\\Some\\Status Waiting:Open,Paused:Open [--apply]
 */
final class EnumCaseReplacer extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  string  $enum
     * @param  array<string, string>  $cases  each old case name to the case that replaces it
     */
    public function __construct(private readonly string $enum, private readonly array $cases) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $words = array_values(array_filter($arguments, static fn (string $argument) => ! str_starts_with($argument, '--')));
        $cases = [];

        foreach (explode(',', $words[1] ?? '') as $pair) {
            [$old, $new] = explode(':', $pair) + [1 => ''];

            if (Option::fromText($old)->isDefined() && Option::fromText($new)->isDefined()) {
                $cases[$old] = $new;
            }
        }

        return new self(ltrim($words[0] ?? '', '\\'), $cases);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->replaceCases(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function replaceCases(CodebaseTree $tree): void
    {
        $short = ClassNameText::shortName($this->enum);

        $isCase = fn (ClassConstFetch $fetch): bool => $fetch->name instanceof Identifier
            && isset($this->cases[$fetch->name->toString()]);

        foreach ($tree->nodesOf(ClassConstFetch::class, $short, $isCase) as [$file, $fetch]) {
            $isEnum = $fetch->class instanceof Name && CodebaseTree::resolvedNameOf($fetch->class) === $this->enum;

            if ($isEnum && $fetch->name instanceof Identifier) {
                $fetch->name = new Identifier($this->cases[$fetch->name->toString()]);

                $file->markChanged();
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a class naming an old case and a kept one.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'the old case is replaced, the kept case and another enum stay',
                        EnumCaseReplacer::fromArguments([
                            'Tests\\Fixtures\\RefactorTools\\ReplaceEnumCases\\Support\\Light',
                            'Amber:Red',
                        ]),
                        [
                            'tests/Fixtures/RefactorTools/ReplaceEnumCases/Crossing.php',
                        ],
                    ),
                ];
            }
        };
    }
}
