<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\ShowsRecordReader;
use Domain\Notifications\Http\Layouts\NotificationsPageLayout;
use Domain\Notifications\Http\Requests\NotificationRequest;
use Domain\Notifications\Http\Resolvers\NotificationReaderResolver;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One notification beside the list. Opening it changes nothing.
 */
#[TypeScript]
final class NotificationShowPage extends NotificationsPageLayout
{
    use ShowsRecordReader;

    #[Hidden, FromContainer(NotificationRequest::class)]
    public NotificationRequest $request;

    #[DataResolver(NotificationReaderResolver::class)]
    public RecordReaderData $reader;
}
