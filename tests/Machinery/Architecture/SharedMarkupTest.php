<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\SharedMarkupValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Architecture\TestCase;

/**
 * Hand-drawn markup that two components share is one library part. It fails on every place it finds.
 */
final class SharedMarkupTest extends TestCase
{
    private const string EXTRACT_THEM = 'Move each shared piece into one @components part and use it in both places.';

    public function test_copies_another_style_and_library_composition_are_notified_apart(): void
    {
        $found = $this->sharesIn([base_path('tests/Fixtures/SharedMarkup')]);

        $card = 'article.border.border-line.p-4.rounded-card';
        $note = 'tests/Fixtures/SharedMarkup/NoteCard.vue';
        $task = 'tests/Fixtures/SharedMarkup/TaskCard.vue';
        $warning = 'tests/Fixtures/SharedMarkup/WarningCard.vue';

        $actual = array_map(self::shareOf(...), $found);
        $this->assertSame(
            [
                [SharedMarkupValidator::STYLED, [$note, $warning], $card],
                [SharedMarkupValidator::STYLED, [$task, $warning], $card],
                [SharedMarkupValidator::SAME, [$note, $task], $card],
            ],
            $actual,
        );
    }

    public function test_no_hand_drawn_markup_is_shared(): void
    {
        $this->assertSame([], $this->shares(), self::EXTRACT_THEM);
    }

    /**
     * @return list<string>
     */
    private function shares(): array
    {
        $root = base_path();
        $domains = DomainFileReader::pathsMatching($root.'/domain/*/resources/js');

        return $this->sharesIn([$root.'/resources/js', ...$domains]);
    }

    /**
     * The shared pieces of the components under the folders.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function sharesIn(array $folders): array
    {
        return SharedMarkupValidator::sharesOf(ArchitectureTester::findingsByFile(SharedMarkupValidator::class, $folders));
    }

    /**
     * A finding's kind of share, the files that share the markup and the markup's root.
     *
     * @return array{string, list<string>, string}
     */
    private static function shareOf(string $finding): array
    {
        [$type, $pair, $root] = explode(': ', $finding, 3);

        return [$type, explode(' + ', $pair), $root];
    }
}
