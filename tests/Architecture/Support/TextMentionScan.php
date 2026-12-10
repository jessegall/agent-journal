<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Comment\Doc;
use PhpParser\Node;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The texts a file holds that a reader sees: its string literals and its doc comments, read from its syntax tree.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class TextMentionScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'text-mentions-1';
    }

    /**
     * @return list<string>
     */
    public function collect(ParsedFile $file): array
    {
        $texts = [];

        foreach (NodeIndex::find($file->statements, static fn (Node $node) => true) as $node) {
            if ($node instanceof Node\Scalar\String_) {
                $texts[] = $node->value;
            }

            if ($node->getDocComment() instanceof Doc) {
                $texts[] = $node->getDocComment()->getText();
            }
        }

        return array_values(array_unique($texts));
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a test that does not name its fixer is found', ['tests/Deprecated/Fixtures/FixerNames'], ['/**
         * Says nothing of the tool that fixes it.
         */', '/**
         * Names its fixer: php tools/refactoring/tidy-notes.php --apply.
         */', '/**
         * Fixes what NotesTidyTest and NotesNamedTest find.
         */', 'tidied']), new FixtureCase('every test a fixer names names the fixer', ['tests/Deprecated/Fixtures/FixerNames'], ['/**
         * Says nothing of the tool that fixes it.
         */', '/**
         * Names its fixer: php tools/refactoring/tidy-notes.php --apply.
         */', '/**
         * Fixes what NotesTidyTest and NotesNamedTest find.
         */', 'tidied'])];
            }
        };
    }
}
