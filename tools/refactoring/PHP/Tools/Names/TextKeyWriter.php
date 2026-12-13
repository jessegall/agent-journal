<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Names;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\Texts\FrontendTextReader;
use Tools\Refactoring\PHP\Support\Texts\PhpTextReader;
use Tools\Refactoring\PHP\Support\Texts\ProjectText;

/**
 * Finds every text written in the code, in PHP and in Vue, and gives each the translation key its place makes. It changes
 * nothing yet: it prints the keys with their texts and places, and the texts it leaves and why.
 *
 *   php tools/refactor text-keys
 */
final class TextKeyWriter extends RefactorTool
{
    /**
     * The parts of the code whose texts nobody reads.
     */
    private const string LEFT_PATHS = '~/(tests|testing|Testing|database|migrations|generated|node_modules|examples)/|(\.test|\.fixture|Testing)\.ts$~';

    /**
     * The folders that hold frontend files.
     */
    private const array FRONTEND_FOLDERS = [
        'resources/js',
        'domain',
    ];

    /**
     * How many first words of a text go into a key that another text has too, one after the other until they differ.
     */
    private const array WORD_COUNTS = [
        3,
        6,
        12,
        24,
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->printKeys(...),
        ];
    }

    /**
     * @return void
     */
    private function printKeys(CodebaseTree $tree): void
    {
        $texts = [
            ...$this->phpTexts($tree),
            ...$this->frontendTexts($tree),
        ];

        foreach (self::withDistinctKeys($texts) as $text) {
            $position = substr($text->path, strlen($tree->root()) + 1).':'.$text->line;
            $type = $text->isMoved() ? 'key' : 'left';
            $words = str_replace(["\n", "\t"], ['\n', ' '], $text->text);

            fwrite(STDOUT, implode("\t", [$type, $text->key.$text->reason, $words, $position])."\n");
        }
    }

    /**
     * @return list<ProjectText>
     */
    private function phpTexts(CodebaseTree $tree): array
    {
        $reader = new PhpTextReader($tree);
        $texts = [];

        foreach ($tree->files() as $file) {
            if ($this->isRead($tree, $file->path)) {
                array_push($texts, ...$reader->textsOf($file));
            }
        }

        return $texts;
    }

    /**
     * @return list<ProjectText>
     */
    private function frontendTexts(CodebaseTree $tree): array
    {
        $reader = new FrontendTextReader();
        $texts = [];

        foreach (self::FRONTEND_FOLDERS as $folder) {
            foreach ($tree->textFilesUnder($tree->root().'/'.$folder, ['*.vue', '*.ts']) as $file) {
                $relativePath = substr($file->path, strlen($tree->root()) + 1);

                if (preg_match(self::LEFT_PATHS, $file->path) !== 1) {
                    array_push($texts, ...$reader->textsOf($file, $relativePath));
                }
            }
        }

        return $texts;
    }

    /**
     * Whether the file is code of the app or a domain whose texts somebody reads.
     */
    private function isRead(CodebaseTree $tree, string $path): bool
    {
        $relativePath = substr($path, strlen($tree->root()) + 1);

        return preg_match('~^(app|domain)/~', $relativePath) === 1 && preg_match(self::LEFT_PATHS, $path) !== 1;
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
            $wordsByKey[$text->key][$text->text] = true;
        }

        return $wordsByKey;
    }

    // ----------[ Tests ]----------

    /**
     * The tool changes nothing, so its tests read the texts of two fixtures: what gets a key, and what stays and why.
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
                    array_push($texts, ...new PhpTextReader($tree)->textsOf($file));
                }

                $this->assertSame([
                    'notes.texts.empty_notice',
                    'notes.texts.title',
                    'notes.texts.delete.confirm',
                ], array_values(array_filter(array_column($texts, 'key'))));

                $this->assertContains(':count', explode(' ', $texts[1]->text));
                $this->assertCount(1, array_filter($texts, static fn (ProjectText $text): bool => ! $text->isMoved()));
            }

            public function test_a_vue_file_gives_the_texts_of_its_template_and_its_code(): void
            {
                $path = base_path(self::FOLDER.'/NoteCard.vue');
                $file = new CodebaseTree([])->textFile($path);
                $texts = new FrontendTextReader()->textsOf($file, 'domain/Notes/resources/js/components/NoteCard.vue');

                $this->assertSame([
                    'notes.card.not_saved_yet',
                    'notes.card.note',
                    'notes.card.close',
                ], array_column($texts, 'key'));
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
