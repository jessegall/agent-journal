<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Pages;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Toolkits\Data\ImagePageData;
use Domain\Toolkits\Events\ToolkitBuildEvent;
use Domain\Toolkits\Events\ToolkitEntryEvent;
use Domain\Toolkits\Events\ToolkitImageEvent;
use Domain\Toolkits\Http\Layouts\ImagesPageLayout;
use Domain\Toolkits\Http\Requests\ToolkitImageRequest;
use Domain\Toolkits\Http\Requests\ToolkitImageShowRequest;
use Domain\Toolkits\Http\Support\ImagePageReader;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One image beside the list of images, edited in place, with the catalogue of toolkits to add to it.
 */
#[TypeScript]
#[Route('/images/{image}', 'toolkits.images.show')]
#[PageRequest(ToolkitImageShowRequest::class)]
final class ImageShowPage extends ImagesPageLayout
{
    #[Hidden, FromContainer(ToolkitImageRequest::class)]
    public ToolkitImageRequest $request;

    #[Hidden, FromContainer(ImagePageReader::class)]
    public ImagePageReader $images;

    /**
     * What the page shows and changes of the image, read again after each change of it, of a build or of the catalogue.
     */
    #[Computed]
    public LiveProp|ImagePageData $image {
        get => DataResolver::liveReadOf($this->readImage(...), [
            ToolkitImageEvent::class,
            ToolkitBuildEvent::class,
            ToolkitEntryEvent::class,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function selectedRecordKey(): Option
    {
        return new Some($this->request->recordId());
    }

    /**
     * The image's own editor.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return Some::create(PageComponentData::ofPage(self::class, 'components/image/ImageEditor'));
    }

    /**
     * What the page shows of the image.
     */
    private function readImage(): ImagePageData
    {
        return $this->images->read($this->request->record());
    }
}
