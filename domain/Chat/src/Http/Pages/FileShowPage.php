<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\SelectsRecord;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Chat\Data\FilePreviewData;
use Domain\Chat\Http\Layouts\FilesPageLayout;
use Domain\Chat\Http\Requests\FileShowRequest;
use Domain\Chat\Http\Requests\UploadRequest;
use Domain\Chat\Http\Resolvers\FilePreviewDataResolver;
use Domain\Chat\Http\Resolvers\FileReaderDataResolver;
use Domain\Core\Inboxes\Events\MessageEvent;
use Inertia\DeferProp;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One file beside the files grid: its name, facts and actions at once, and its preview read after the page shows.
 * Opening it changes nothing.
 */
#[TypeScript]
#[Route('/files/{upload}', 'files.show')]
#[PageRequest(FileShowRequest::class)]
final class FileShowPage extends FilesPageLayout
{
    use SelectsRecord;

    #[Hidden, FromContainer(UploadRequest::class)]
    public UploadRequest $request;

    #[DataResolver(FileReaderDataResolver::class, reloadSignals: [MessageEvent::class])]
    public LiveProp|RecordReaderData $reader;

    #[DataResolver(FilePreviewDataResolver::class)]
    public DeferProp|FilePreviewData $preview;

    /**
     * The file's reader with its preview.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/reader/FileReader');
    }
}
