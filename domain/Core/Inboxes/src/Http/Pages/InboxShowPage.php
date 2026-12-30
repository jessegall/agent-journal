<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\ReaderSectionData;
use App\Http\Data\RecordReaderData;
use App\Http\Data\ScrollListData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Layouts\Concerns\SendsRecordParts;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Core\Inboxes\Http\Layouts\InboxesPageLayout;
use Domain\Core\Inboxes\Http\Requests\InboxRequest;
use Domain\Core\Inboxes\Http\Requests\InboxShowRequest;
use Domain\Core\Inboxes\Http\Resolvers\InboxMembersDataResolver;
use Domain\Core\Inboxes\Http\Resolvers\InboxMessagesDataResolver;
use Domain\Core\Inboxes\Models\Inbox;
use Inertia\LiveProp;
use Inertia\ScrollProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One inbox beside the list: the inbox and its messages, newest first. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/inboxes/{inbox}', 'inboxes.show')]
#[PageRequest(InboxShowRequest::class)]
#[Policy(Inbox::class, Authorize::Read)]
final class InboxShowPage extends InboxesPageLayout
{
    use HasRecordReader;
    use SendsRecordParts;

    #[Hidden, FromContainer(InboxRequest::class)]
    public InboxRequest $request;

    #[RecordReader(InboxRequest::class)]
    public LiveProp|RecordReaderData $reader;

    #[DataResolver(InboxMembersDataResolver::class)]
    public ClosureLazy|ReaderSectionData $members;

    /**
     * @phpstan-var ScrollProp<ScrollListData>|ScrollListData
     */
    #[DataResolver(InboxMessagesDataResolver::class)]
    public ScrollProp|ScrollListData $messages;

    /**
     * The inbox's own reader, which scrolls through its messages.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/reader/InboxReader');
    }
}
