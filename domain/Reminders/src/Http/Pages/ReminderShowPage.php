<?php

declare(strict_types=1);

namespace Domain\Reminders\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\Route;
use Domain\Reminders\Http\Layouts\RemindersPageLayout;
use Domain\Reminders\Http\Requests\ReminderRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One reminder beside the list. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/reminders/{reminder}', 'reminders.show')]
final class ReminderShowPage extends RemindersPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(ReminderRequest::class)]
    public ReminderRequest $request;

    #[RecordReader(ReminderRequest::class)]
    public ClosureLazy|RecordReaderData $reader;
}
