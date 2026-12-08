<?php

declare(strict_types=1);

namespace App\Http\Pages\Shares\Preview;

use App\Http\Attributes\ResolvedBy;
use App\Http\Pages\PageObject;
use App\Http\Pages\Shares\Preview\Resolvers\SharePreviewDataResolver;
use App\Http\Requests\Sharing\SharePreviewPageRequest;
use App\Records\Contracts\RecordRepository;
use App\Sharing\Data\SharePreviewData;
use App\Support\RecordReference;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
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
        #[ResolvedBy(SharePreviewDataResolver::class)]
        public readonly ClosureLazy|SharePreviewData $preview,
        #[Hidden, FromContainer(SharePreviewPageRequest::class)]
        public readonly SharePreviewPageRequest $request,
        #[Hidden, FromContainer(RecordRepository::class)]
        public readonly RecordRepository $records,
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
