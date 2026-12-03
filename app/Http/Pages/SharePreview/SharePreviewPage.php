<?php

declare(strict_types=1);

namespace App\Http\Pages\SharePreview;

use App\Http\Pages\Attributes\Resolver;
use App\Sharing\Data\SharePreviewData;
use App\Http\Pages\SharePreview\Resolvers\SharePreviewResolver;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner's preview of sharing one record: the record's linked candidates found now, each marked shared when the
 * record's live share approves its link, the owner's last open preview of it, its live share and open proposals.
 */
#[TypeScript]
final class SharePreviewPage extends Data
{
    public function __construct(
        #[Resolver(SharePreviewResolver::class)]
        public readonly SharePreviewData $preview,
    ) {}
    public function title(): string
    {
        return "Share {$this->preview->rootTitle}";
    }
}
