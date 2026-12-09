<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use Tests\Architecture\Support\SharedMarkup;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Hand-drawn markup that two components share is one library part. It fails on every place it finds.
 */
final class SharedMarkupTest extends TestCase
{
    private const string EXTRACT_THEM = 'Move each shared piece into one @components part and use it in both places.';

    public function test_copies_another_style_and_library_composition_are_notified_apart(): void
    {
        $root = dirname(__DIR__, 2);

        $found = SharedMarkup::in($root, [$root.'/tests/Fixtures/SharedMarkup']);

        $card = 'article.border.border-line.p-4.rounded-card';
        $note = 'tests/Fixtures/SharedMarkup/NoteCard.vue';
        $task = 'tests/Fixtures/SharedMarkup/TaskCard.vue';
        $warning = 'tests/Fixtures/SharedMarkup/WarningCard.vue';

        $this->assertSame(
            [
                [SharedMarkup::STYLED, [$note, $warning], $card],
                [SharedMarkup::STYLED, [$task, $warning], $card],
                [SharedMarkup::SAME, [$note, $task], $card],
            ],
            array_map(self::shareOf(...), $found),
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
        $root = dirname(__DIR__, 2);
        $domains = DomainFileReader::pathsMatching($root.'/domain/*/resources/js');

        return SharedMarkup::in($root, [$root.'/resources/js', ...$domains]);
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
