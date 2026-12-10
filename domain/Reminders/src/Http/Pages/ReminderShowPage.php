<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\ShowsRecordReader;
use Domain\Reminders\Http\Layouts\RemindersPageLayout;
use Domain\Reminders\Http\Requests\ReminderRequest;
use Domain\Reminders\Http\Resolvers\ReminderReaderResolver;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One reminder beside the list. Opening it changes nothing.
 */
#[TypeScript]
final class ReminderShowPage extends RemindersPageLayout
{
    use ShowsRecordReader;

    #[Hidden, FromContainer(ReminderRequest::class)]
    public ReminderRequest $request;

    #[DataResolver(ReminderReaderResolver::class)]
    public RecordReaderData $reader;
}
