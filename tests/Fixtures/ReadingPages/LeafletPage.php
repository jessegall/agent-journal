<?php

declare(strict_types=1);

namespace Tests\Fixtures\ReadingPages;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\Reading\ReadingArticleData;
use App\Http\Layouts\ReadingPageLayout;
use App\Http\Support\ReadingText;
use Illuminate\Support\Str;
use Override;

/**
 * A page that stands alone: no contents beside it, no search and no way back of its own.
 */
final class LeafletPage extends ReadingPageLayout
{
    public const string ADDRESS = '/test-leaflet';

    public const string NAME = 'Bike shop';

    #[Override]
    public function title(): string
    {
        return 'Opening hours';
    }

    #[Override]
    protected function name(): string
    {
        return self::NAME;
    }

    #[Override]
    protected function article(): Option
    {
        $markdown = <<<'MARKDOWN'
            # Opening hours

            When we are open, and who is there.

            ## In the week

            We open at 9:00.
            MARKDOWN;

        $text = ReadingText::of($markdown, static fn (string $address): string => $address);

        return new Some(ReadingArticleData::from([
            'title' => Str::match('/^# (.+)$/m', $markdown),
            'summary' => $text->summary,
            'blocks' => $text->blocks,
            'outline' => $text->outline,
            'chapter' => self::NAME,
        ]));
    }

    #[Override]
    protected function hitGroups(): array
    {
        return [];
    }
}
