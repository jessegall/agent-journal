<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing;

use App\Http\Pages\Page;

use App\Sharing\Data\SavedSharePreviewData;
use App\Sharing\Data\SharePreviewData;
use App\Support\Layout\DeclaredLayoutData;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Native\LayoutNativeData;
use App\Http\Components\Layout\LayoutPartData;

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

    public function of(SharePreviewData $preview): DeclaredLayoutData
    {
        $page = DetailPage::build()->title("Share {$preview->rootTitle}")->finish();

        if ($preview->savedPreview instanceof SavedSharePreviewData) {
            $page = $page->above(LayoutPartData::build()
                ->asTime()
                ->key('saved-until')
                ->label('Preview saved; it can be confirmed until')
                ->detail($preview->savedPreview->expiresAt)
                ->finish());
        }

        return $page
            ->withStanding(
                $this->beforeYouShare(),
                LayoutPartData::build()
                    ->asNative()
                    ->key('preview')
                    ->native(
                        LayoutNativeData::build()->component('sharing/SharePreviewPart')->props($preview)->finish(),
                    )
                    ->finish(),
            )
            ->headed();
    }

    /**
     * What the provider sees, as a group named Before you share above the choices.
     */
    private function beforeYouShare(): LayoutPartData
    {
        $head = LayoutPartData::build()
            ->asBox()
            ->key('head')
            ->style('stack')
            ->children(
                LayoutPartData::build()->asText()->key('title')->value('Before you share')->style('heading')->finish(),
            )
            ->finish();

        $lines = array_map(
            fn (string $line, int $index) => LayoutPartData::build()
                ->asText()
                ->key("before-{$index}")
                ->value($line)
                ->style('plain')
                ->finish(),
            self::BEFORE_YOU_SHARE,
            array_keys(self::BEFORE_YOU_SHARE),
        );

        return LayoutPartData::build()
            ->asBox()
            ->key('before-you-share')
            ->style('card')
            ->children($head, ...$lines)
            ->finish();
    }
}
