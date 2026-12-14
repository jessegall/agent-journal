<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The texts a file holds that a reader sees: its string literals and its doc comments, read from its syntax tree.
 *
 * @extends CodeValidator<string>
 */
final readonly class TextMentionScan extends CodeValidator
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'text-mentions-1';
    }

    /**
     * @param  ParsedFile  $file
     * @return list<string>
     */
    #[Override]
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
                return [new FixtureCase('a test that does not name its fixer is found', ['tests/Fixtures/FixerNames'], ['/**
         * Says nothing of the tool that fixes it.
         */', '/**
         * Names its fixer: php tools/refactoring/tidy-notes.php --apply.
         */', '/**
         * Fixes what NotesTidyTest and NotesNamedTest find.
         */', 'tidied']), new FixtureCase('every test a fixer names names the fixer', ['tests/Fixtures/FixerNames'], ['/**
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
