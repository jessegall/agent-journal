<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Pages;

use App\Engine\Options\Option;
use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\SelectsRecord;
use App\Http\Layouts\Concerns\SendsRecordParts;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Toolkits\Http\Layouts\ToolsPageLayout;
use Domain\Toolkits\Http\Requests\ToolkitToolShowRequest;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One tool beside the list of tools.
 */
#[TypeScript]
#[Route('/toolkits/tools/{entry}', 'toolkits.tools.show')]
#[PageRequest(ToolkitToolShowRequest::class)]
final class ToolShowPage extends ToolsPageLayout
{
    use SelectsRecord;
    use SendsRecordParts;

    #[Hidden, FromContainer(ToolkitToolShowRequest::class)]
    public ToolkitToolShowRequest $request;

    /**
     * The tool the address names, as its reader shows it.
     */
    #[RecordReader(ToolkitToolShowRequest::class)]
    public LiveProp|RecordReaderData $reader;

    #[Override]
    protected function slotComponent(): Option
    {
        return self::recordReader();
    }
}
