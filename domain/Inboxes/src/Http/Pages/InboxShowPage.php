<?php

declare(strict_types=1);

namespace Domain\Inboxes\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\ShowsRecordReader;
use Domain\Inboxes\Http\Layouts\InboxesPageLayout;
use Domain\Inboxes\Http\Requests\InboxRequest;
use Domain\Inboxes\Http\Resolvers\InboxReaderResolver;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One inbox beside the list: the inbox and its messages, newest first. Opening it changes nothing.
 */
#[TypeScript]
final class InboxShowPage extends InboxesPageLayout
{
    use ShowsRecordReader;

    #[Hidden, FromContainer(InboxRequest::class)]
    public InboxRequest $request;

    #[DataResolver(InboxReaderResolver::class)]
    public RecordReaderData $reader;
}
