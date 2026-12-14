<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\Route;
use Domain\Tasks\Http\Layouts\TasksPageLayout;
use Domain\Tasks\Http\Requests\TaskRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One task beside the list, with its brief, its outcome and its log. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/tasks/{task}', 'tasks.show')]
final class TaskShowPage extends TasksPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(TaskRequest::class)]
    public TaskRequest $request;

    #[RecordReader(TaskRequest::class)]
    public ClosureLazy|RecordReaderData $reader;
}
