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

        $this->assertSame(
            [
                SharedMarkup::STYLED.': tests/Fixtures/SharedMarkup/NoteCard.vue + tests/Fixtures/SharedMarkup/WarningCard.vue'
                    .': article.border.border-line.p-4.rounded-card',
                SharedMarkup::STYLED.': tests/Fixtures/SharedMarkup/TaskCard.vue + tests/Fixtures/SharedMarkup/WarningCard.vue'
                    .': article.border.border-line.p-4.rounded-card',
                SharedMarkup::SAME.': tests/Fixtures/SharedMarkup/NoteCard.vue + tests/Fixtures/SharedMarkup/TaskCard.vue'
                    .': article.border.border-line.p-4.rounded-card',
            ],
            $found,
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
}
