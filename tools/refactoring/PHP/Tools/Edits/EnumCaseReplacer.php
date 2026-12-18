<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Edits;

use App\Engine\Options\Option;
use InvalidArgumentException;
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

        foreach (Option::fromArraysValue($words, 1) as $list) {
            foreach (explode(',', $list) as $pair) {
                $names = explode(':', $pair);
                $old = Option::fromValue($names[0]);
                $new = Option::fromArraysValue($names, 1);

                if ($old->isDefined() && $new->isDefined()) {
                    $cases[$old->get()] = $new->get();
                }
            }
        }

        $refusal = new InvalidArgumentException('Name the enum and its cases, such as Status Old:New.');
        $enum = Option::fromArraysValue($words, 0)->getOrThrow($refusal);

        return new self(ltrim($enum, '\\'), $cases);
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
