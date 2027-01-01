<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Pages;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Toolkits\Data\CatalogueGroupData;
use Domain\Toolkits\Data\ImageLinksData;
use Domain\Toolkits\Data\ImagePageData;
use Domain\Toolkits\Data\ImageProposalListData;
use Domain\Toolkits\Events\ToolkitBuildEvent;
use Domain\Toolkits\Events\ToolkitEntryEvent;
use Domain\Toolkits\Events\ToolkitImageEvent;
use Domain\Toolkits\Events\ToolkitImageProposalEvent;
use Domain\Toolkits\Http\Layouts\ImagesPageLayout;
use Domain\Toolkits\Http\Requests\ToolkitImageRequest;
use Domain\Toolkits\Http\Requests\ToolkitImageShowRequest;
use Domain\Toolkits\Http\Support\ImagePageReader;
use Domain\Toolkits\Http\Support\ImageProposalReader;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One image beside the list of images, edited in place, with the catalogue of toolkits to add to it.
 */
#[TypeScript]
#[PageRequest(ToolkitImageShowRequest::class)]
#[Route('/images/{image}', 'toolkits.images.show')]
final class ImageShowPage extends ImagesPageLayout
{
    #[Hidden, FromContainer(ToolkitImageRequest::class)]
    public ToolkitImageRequest $request;

    #[Hidden, FromContainer(ImagePageReader::class)]
    public ImagePageReader $images;

    #[Hidden, FromContainer(ImageProposalReader::class)]
    public ImageProposalReader $proposals;

    /**
     * What the page shows of the image, read again after each change of it, of a build or of the catalogue.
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
     * The catalogue of toolkits to add to the image, the same for every image.
     *
     * @var LiveProp|list<CatalogueGroupData>
     */
    #[Computed]
    #[DataCollectionOf(CatalogueGroupData::class)]
    public LiveProp|array $imageCatalogue {
        get => DataResolver::liveReadOf($this->images->readCatalogue(...), [ToolkitEntryEvent::class]);
    }

    /**
     * The tools proposed for the image that a user can still approve.
     */
    #[Computed]
    public LiveProp|ImageProposalListData $imageProposals {
        get => DataResolver::liveReadOf($this->readProposals(...), [ToolkitImageProposalEvent::class]);
    }

    /**
     * Where the changes of the image are sent, and the mark of its menu.
     */
    #[Computed]
    public ClosureLazy|ImageLinksData $imageLinks {
        get => Lazy::closure(fn (): ImageLinksData => $this->images->linksOf($this->request->record()));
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
     * The proposals of the image, as many pages as the address asks for.
     */
    private function readProposals(): ImageProposalListData
    {
        $pages = app(ToolkitImageShowRequest::class)->proposalPages();

        return $this->proposals->approvableOn($this->request->record(), $pages);
    }

    /**
     * What the page shows of the image.
     */
    private function readImage(): ImagePageData
    {
        return $this->images->read($this->request->record());
    }
}
