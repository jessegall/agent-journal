<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Shares\Preview;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Pages\PageObject;
use App\Deprecated\Http\Pages\Shares\Preview\Resolvers\SharePreviewDataResolver;
use App\Deprecated\Http\Requests\Sharing\SharePreviewPageRequest;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Sharing\Data\SharePreviewData;
use App\Deprecated\Support\RecordReference;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner's preview of sharing one record: the record's linked candidates found now, each marked shared when the
 * record's live share approves its link, the owner's last open preview of it, its live share and open proposals.
 *
 * @deprecated
 */
#[TypeScript]
final class SharePreviewPage extends PageObject
{
    public const string COMPONENT = 'sharing/SharePreview';

    public function __construct(
        #[DataResolver(SharePreviewDataResolver::class)]
        public readonly ClosureLazy|SharePreviewData $preview,
        #[Hidden, FromContainer(SharePreviewPageRequest::class)]
        public readonly SharePreviewPageRequest $request,
        #[Hidden, FromContainer(RecordRegistry::class)]
        public readonly RecordRegistry $records,
    ) {}

    public function title(): string
    {
        $rootReference = RecordReference::parse($this->request->rootReference());
        $root = $this->records->identify($rootReference);
        $card = $this->records->card($root);

        return "Share {$card->title}";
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
