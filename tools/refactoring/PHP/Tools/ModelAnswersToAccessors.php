<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ModelAccessors;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TakesArguments;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what ModelAccessorsTest finds: rewrites each answer of a model that takes nothing and gives a string, int,
 * float, enum or object as a protected accessor. The answers named in the --list file, as Class::method, stay.
 */
final class ModelAnswersToAccessors extends RefactorTool implements TakesArguments
{
    private const string ACCESSOR = 'App\Deprecated\Models\Support\Accessor';

    // ----------[ Steps ]----------

    /**
     * @param  list<string>  $kept  the answers that stay methods, as Class::method
     */
    public function __construct(private readonly array $kept = []) {}

    public static function fromArguments(array $arguments): static
    {
        return new self($arguments);
    }

    protected function steps(): array
    {
        return [
            $this->importAccessorClasses(...),
            $this->rewriteAnswers(...),
        ];
    }

    /**
     * Imports what the accessors use into each model that has an answer to rewrite.
     */
    private function importAccessorClasses(CodebaseTree $tree): void
    {
        foreach ($tree->files('extends') as $file) {
            if ($this->rewrittenCode($file) !== $file->code) {
                $file->import(Attribute::class);
                $file->import(self::ACCESSOR);
            }
        }
    }

    /**
     * Rewrites the answers as accessors, as text, once the imports are in.
     */
    private function rewriteAnswers(CodebaseTree $tree): void
    {
        foreach ($tree->touchedFiles() as $file) {
            $file->rewriteText($this->rewrittenCode($file));
        }
    }

    private function rewrittenCode(TreeFile $file): string
    {
        return ModelAccessors::rewritten($file->path, $file->committedCode(), $this->kept);
    }

    // ----------[ Tests ]----------

    /**
     * The accessors tool on a model with a text answer and a question; nothing is written.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a text answer becomes an accessor and a question stays a method',
                        new ModelAnswersToAccessors(),
                        ['tests/Deprecated/Fixtures/RefactorTools/ModelAnswersToAccessors/Ticket.php'],
                    ),
                    new ToolFixtureCase(
                        'an answer named in the kept list stays a method',
                        new ModelAnswersToAccessors(['Tests\Fixtures\RefactorTools\ModelAnswersToAccessors\KeptTicket::heading']),
                        ['tests/Deprecated/Fixtures/RefactorTools/ModelAnswersToAccessors/KeptTicket.php'],
                    ),
                ];
            }
        };
    }
}
