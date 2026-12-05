<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use Tests\Architecture\Support\SharedMarkup;

/**
 * Hand-drawn markup that two components share is one library part. Today's shares are listed in a baseline that may
 * only shrink: a share outside it fails, and a listed one that no longer exists fails until its line is removed.
 */
final class SharedMarkupTest extends TestCase
{
    private const string BASELINE = __DIR__.'/Support/shared-markup-baseline.txt';

    private const string EXTRACT_THEM = 'Move each shared piece into one @components part and use it in both places.';

    private const string SHRINK_THE_BASELINE = 'These are no longer shared: remove their lines from the baseline.';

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

    public function test_no_hand_drawn_markup_is_shared_outside_the_baseline(): void
    {
        $new = array_values(array_diff($this->shares(), self::baseline()));

        $this->assertSame([], $new, self::EXTRACT_THEM);
    }

    public function test_the_baseline_only_shrinks(): void
    {
        $gone = array_values(array_diff(self::baseline(), $this->shares()));

        $this->assertSame([], $gone, self::SHRINK_THE_BASELINE);
    }

    /**
     * @return list<string>
     */
    private function shares(): array
    {
        $root = dirname(__DIR__, 2);
        $domains = glob($root.'/domain/*/resources/js') ?: [];

        return SharedMarkup::in($root, [$root.'/resources/js', ...$domains]);
    }

    /**
     * @return list<string>
     */
    private static function baseline(): array
    {
        return file(self::BASELINE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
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
