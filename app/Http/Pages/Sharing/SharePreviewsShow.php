<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing;

use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Component\Component;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Page;
use App\Http\Pages\Sharing\Partials\SharePreviewPart;
use App\Sharing\Data\SavedSharePreviewData;
use App\Sharing\Data\SharePreviewData;

/**
 * The owner's preview of sharing one record: what the gateway provider can see stays in plain words in the layout, and
 * the part chooses the linked records, saves the preview and confirms it into a share, an approval or an update.
 */
final readonly class SharePreviewsShow extends Page
{
    private const array BEFORE_YOU_SHARE = [
        'The gateway provider can see the public address and everything this share shows.',
        'Turning off traffic inspection does not hide the content from the provider.',
        'This machine and the share service must keep running for the link to work.',
    ];

    public function of(SharePreviewData $preview): LayoutTree
    {
        $page = DetailPage::build()->title("Share {$preview->rootTitle}")->finish();

        if ($preview->savedPreview instanceof SavedSharePreviewData) {
            $page = $page->above(LayoutText::build()
                ->asTime()
                ->key('saved-until')
                ->text('Preview saved; it can be confirmed until')
                ->detail($preview->savedPreview->expiresAt)
                ->finish());
        }

        return $page
            ->withStanding(
                $this->beforeYouShare(),
                SharePreviewPart::from(['key' => 'preview', 'props' => $preview]),
            )
            ->headed();
    }

    /**
     * What the provider sees, as a group named Before you share above the choices.
     */
    private function beforeYouShare(): Component
    {
        $head = LayoutBox::build()
            ->key('head')
            ->style(BoxStyle::Stack)
            ->children(
                LayoutText::build()->key('title')->text('Before you share')->style(TextStyle::Heading)->finish(),
            )
            ->finish();

        $lines = array_map(
            fn (string $line, int $index) => LayoutText::build()
                ->key("before-{$index}")
                ->text($line)
                ->style(TextStyle::Plain)
                ->finish(),
            self::BEFORE_YOU_SHARE,
            array_keys(self::BEFORE_YOU_SHARE),
        );

        return LayoutBox::build()
            ->key('before-you-share')
            ->style(BoxStyle::Card)
            ->children($head, ...$lines)
            ->finish();
    }
}
