<?php

declare(strict_types=1);

namespace App\Http\Pages\Shares\Preview;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\Shares\Preview\Resolvers\SharePreviewResolver;
use App\Sharing\Data\SharePreviewData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner's preview of sharing one record: the record's linked candidates found now, each marked shared when the
 * record's live share approves its link, the owner's last open preview of it, its live share and open proposals.
 */
#[TypeScript]
final class SharePreviewPage extends PageObject
{
    public const string COMPONENT = 'sharing/SharePreview';

    public function __construct(
        #[Resolver(SharePreviewResolver::class)]
        public readonly SharePreviewData $preview,
    ) {}

    public function title(): string
    {
        return "Share {$this->preview->rootTitle}";
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return $this->title();
    }
}
