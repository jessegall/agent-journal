<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Names;

use Override;
use PhpParser\Node;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Support\LanguageFile;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\Texts\FrontendTextPosition;
use Tools\Refactoring\PHP\Support\Texts\FrontendTextReader;
use Tools\Refactoring\PHP\Support\Texts\PhpTextMover;
use Tools\Refactoring\PHP\Support\Texts\PhpTextReader;
use Tools\Refactoring\PHP\Support\Texts\ProjectText;

/**
 * Moves every text written in the code, in PHP and in Vue, to the language file of its domain, under the key its place makes, and
 * puts the lookup of that key in its place. A text in an attribute, a fixed list or the default of a parameter only gets its key:
 * those of a list and a parameter are printed, as their lookup is written by hand. Takes no arguments.
 */
final class TextKeyWriter extends RefactorTool
{
    /**
     * The parts of the code whose texts nobody reads, and the catalogue of shipped toolkits, whose names are stored content.
     */
    private const string LEFT_PATHS = '~/(lang|tests(?!/Fixtures)|testing|Testing|Reflection|database|migrations|generated|wayfinder|actions|routes|node_modules|examples)/|(\.test|\.fixture|Testing)\.ts$|/resources/catalogue\.php$~';

    /**
     * The folders that hold frontend files.
     */
    private const array FRONTEND_FOLDERS = ['resources/js', 'domain'];

    /**
     * The import of what looks a text up in the frontend.
     */
    private const string IMPORT = 'import { translate } from "@shared/translate";';

    /**
     * How many first words of a text go into a key that another text has too, one after the other until they differ.
     */
    private const array WORD_COUNTS = [3, 6, 12, 24];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->moveTexts(...)];
    }

    /**
     * Writes the texts to their language files and the lookups in their places.
     */
    #[AllowsEveryFile('a text to move may stand in any file')]
    private function moveTexts(CodebaseTree $tree): void
    {
        $files = [];
        $reader = new PhpTextReader();
        $found = $this->frontendTexts($tree);

        foreach ($tree->files(within: fn (string $path): bool => $this->isRead($tree, $path)) as $file) {
            $texts = $reader->textsOf($file->statements, $file->path);

            array_push($found, ...$texts);

            if (array_any($texts, static fn (ProjectText $text): bool => $text->isMoved())) {
                $files[$file->path] = $file;
            }
        }

        foreach ($found as $text) {
            if ($text->reason->select('constant use is not known to be shown')->isDefined()) {
                fwrite(STDOUT, "Cannot follow constant: {$text->path}:{$text->line}\n");
            }

            if ($text->reason->select('code destination cannot be followed')->isDefined()) {
                fwrite(STDOUT, "Cannot follow text: {$text->path}:{$text->line}\n");
            }
        }

        $texts = array_filter(self::withDistinctKeys($found), static fn (ProjectText $text): bool => $text->isMoved());
        $inPhp = array_values(array_filter($texts, static fn (ProjectText $text): bool => $text->position instanceof Node));

        foreach (new PhpTextMover($tree, $files)->move($inPhp) as $left) {
            fwrite(STDOUT, "Look {$left->key} up by hand: {$left->path}:{$left->line}\n");
        }

        $this->moveFrontendTexts($tree, $texts);

        $this->writeLanguageFiles($tree, $texts);
    }

    /**
     * The texts of the Vue and TypeScript files.
     *
     * @param  CodebaseTree  $tree
     * @return list<ProjectText>
     */
    private function frontendTexts(CodebaseTree $tree): array
    {
        $reader = new FrontendTextReader();
        $texts = [];

        foreach (self::FRONTEND_FOLDERS as $folder) {
            foreach ($tree->textFilesUnder($tree->root().'/'.$folder, ['*.vue', '*.ts']) as $file) {
                $relativePath = substr($file->path, strlen($tree->root()) + 1);

                if (! self::leavesOut($file->path)) {
                    array_push($texts, ...$reader->textsOf($file->code, $file->path, $relativePath));
                }
            }
        }

        return $texts;
    }

    /**
     * Puts the lookups in the Vue and TypeScript files, from the last text of a file to its first.
     *
     * @param  CodebaseTree  $tree
     * @param  array<ProjectText>  $texts
     */
    private function moveFrontendTexts(CodebaseTree $tree, array $texts): void
    {
        $textsByPath = [];

        foreach ($texts as $text) {
            if ($text->position instanceof FrontendTextPosition) {
                $textsByPath[$text->path][$text->position->start] = $text;
            }
        }

        foreach ($textsByPath as $path => $inFile) {
            $file = $tree->textFile($path);
            $code = $file->code;

            krsort($inFile);

            foreach ($inFile as $start => $text) {
                $position = $text->position;

                if ($position instanceof FrontendTextPosition) {
                    $code = substr_replace($code, $position->translationOf($text->key), $start, $position->length);
                }
            }

            $file->rewriteText(self::withImport($code));
        }
    }

    /**
     * The code with the lookup imported after its last import, or first in its script, which a component without one gets.
     */
    private static function withImport(string $code): string
    {
        if (str_contains($code, self::IMPORT)) {
            return $code;
        }

        if (preg_match_all('/^import .*?;\n/ms', $code, $imports, PREG_OFFSET_CAPTURE) > 0) {
            [$last, $offset] = array_last($imports[0]);

            return substr_replace($code, self::IMPORT."\n", $offset + strlen($last), 0);
        }

        if (preg_match('/^<script[^>]*>\n/m', $code, $script, PREG_OFFSET_CAPTURE) === 1) {
            return substr_replace($code, self::IMPORT."\n\n", $script[0][1] + strlen($script[0][0]), 0);
        }

        if (str_contains($code, '<template>')) {
            return '<script setup lang="ts">'."\n".self::IMPORT."\n</script>\n\n{$code}";
        }

        return self::IMPORT."\n\n{$code}";
    }

    /**
     * Adds the texts to the language file of each owner.
     *
     * @param  CodebaseTree  $tree
     * @param  array<ProjectText>  $texts
     */
    private function writeLanguageFiles(CodebaseTree $tree, array $texts): void
    {
        $textsByFile = [];
        $languages = [];

        foreach ($texts as $text) {
            $owner = $text->owner();
            $isInDomain = preg_match('~^.*/domain/(Core/)?\w+/~', $text->path, $folder) === 1;
            $root = $isInDomain ? $folder[0] : $tree->root().'/';

            $textsByFile["{$root}lang/en/{$owner}.php"][substr($text->key, strlen($owner) + 1)] = $text->text;
        }

        foreach ($tree->files('return [', within: static fn (string $path): bool => isset($textsByFile[$path])) as $file) {
            $languages[$file->path] = $file;
        }

        foreach ($textsByFile as $path => $added) {
            $known = $languages[$path] ?? null;
            $language = $known === null ? new LanguageFile([]) : LanguageFile::of($known->statements);
            $file = $known ?? $tree->textFile($path);

            $file->rewriteText($language->with($added)->written());
        }
    }

    /**
     * Whether nobody reads the texts of the file, such as one of a test or one a generator wrote.
     */
    public static function leavesOut(string $path): bool
    {
        return preg_match(self::LEFT_PATHS, $path) === 1;
    }

    /**
     * Whether the file is code of the app or a domain whose texts somebody reads.
     */
    private function isRead(CodebaseTree $tree, string $path): bool
    {
        $relativePath = substr($path, strlen($tree->root()) + 1);

        return preg_match('~^(app|domain)/~', $relativePath) === 1 && ! self::leavesOut($path);
    }

    /**
     * The texts with a key each: two different texts of one place are kept apart by their first words, as many as it takes.
     *
     * @param  list<ProjectText>  $texts
     * @return list<ProjectText>
     */
    public static function withDistinctKeys(array $texts): array
    {
        $bases = array_map(self::baseOf(...), $texts);

        foreach (self::WORD_COUNTS as $wordCount) {
            $wordsByKey = self::wordsByKey($texts);

            foreach ($texts as $index => $text) {
                if ($text->isMoved() && count($wordsByKey[$text->key]) > 1) {
                    $texts[$index] = $text->withKey($bases[$index].'.'.$text->slug($wordCount));
                }
            }
        }

        return $texts;
    }

    /**
     * The key without the first words of the text, which a frontend key always ends with.
     */
    private static function baseOf(ProjectText $text): string
    {
        $slug = '.'.$text->slug(FrontendTextReader::WORDS_IN_KEY);

        if (str_ends_with($text->key, $slug)) {
            return substr($text->key, 0, -strlen($slug));
        }

        return $text->key;
    }

    /**
     * The different texts each key would stand for.
     *
     * @param  list<ProjectText>  $texts
     * @return array<string, array<string, true>>
     */
    private static function wordsByKey(array $texts): array
    {
        $wordsByKey = [];

        foreach ($texts as $text) {
            if ($text->isMoved()) {
                $wordsByKey[$text->key][$text->text] = true;
            }
        }

        return $wordsByKey;
    }

    // ----------[ Tests ]----------

    /**
     * The texts of two fixtures: what gets a key, and what stays and why.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            private const string FOLDER = 'tests/Fixtures/RefactorTools/TextKeys';

            public function test_a_text_gets_the_key_of_its_place_and_a_name_stays(): void
            {
                $tree = new CodebaseTree([base_path(self::FOLDER.'/NoteTexts.php')]);
                $texts = [];

                foreach ($tree->files() as $file) {
                    array_push($texts, ...new PhpTextReader()->textsOf($file->statements, $file->path));
                }

                $moved = array_filter($texts, static fn (ProjectText $text): bool => $text->isMoved());

                $this->assertSame(['notes.texts.title'], array_column($moved, 'key'));

                $this->assertContains(':count', explode(' ', $texts[1]->text));
                $this->assertCount(4, array_filter($texts, static fn (ProjectText $text): bool => ! $text->isMoved()));
            }

            public function test_a_constant_used_as_a_header_stays_in_code(): void
            {
                $path = base_path(self::FOLDER.'/HeaderValue.php');
                $tree = new CodebaseTree([$path]);
                $files = iterator_to_array($tree->files(), false);
                $texts = new PhpTextReader()->textsOf($files[0]->statements, $path);
                $moved = array_filter($texts, static fn (ProjectText $text): bool => $text->isMoved());

                $this->assertNotContains('Bearer token', array_column($moved, 'text'));
            }

            public function test_a_vue_file_gives_the_texts_of_its_template_and_its_code(): void
            {
                $path = base_path(self::FOLDER.'/NoteCard.vue');
                $file = new CodebaseTree([])->textFile($path);
                $texts = new FrontendTextReader()->textsOf($file->code, $path, 'domain/Notes/resources/js/components/NoteCard.vue');

                $this->assertSame([
                    'notes.frontend.card.not_saved_yet',
                    'notes.frontend.card.note',
                    'notes.frontend.card.close',
                ], array_column($texts, 'key'));
            }

            public function test_an_unfollowed_constant_stays_and_a_property_looks_its_text_up(): void
            {
                $path = base_path(self::FOLDER.'/NotePage.php');
                $tree = new CodebaseTree([$path]);
                $files = iterator_to_array($tree->files(), false);
                $texts = new PhpTextReader()->textsOf($files[0]->statements, $path);

                $left = new PhpTextMover($tree, [$path => $files[0]])->move($texts);
                $written = $files[0]->printed(new Standard());

                $this->assertSame([], $left);
                $this->assertStringContainsString('DELETE_QUESTION', $written);
                $this->assertStringContainsString('get => __(', $written);
            }

            public function test_two_texts_of_one_place_are_told_apart_by_their_words(): void
            {
                $first = ProjectText::moved('Nothing here yet', 'Note.php', 1, 'notes.title');
                $second = ProjectText::moved('Nothing here any more', 'Note.php', 2, 'notes.title');
                $keys = array_column(TextKeyWriter::withDistinctKeys([$first, $second]), 'key');

                $this->assertSame(['notes.title.nothing_here_yet', 'notes.title.nothing_here_any'], $keys);
            }
        };
    }
}
