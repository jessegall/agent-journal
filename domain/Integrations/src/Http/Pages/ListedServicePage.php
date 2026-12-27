<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\SelectsRecord;
use App\Http\Pages\Contracts\ListedServiceSource;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Enums\IntegrationSection;
use Domain\Integrations\Http\Layouts\IntegrationsPageLayout;
use Domain\Integrations\Http\Requests\ListedServiceRequest;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A service that comes with the journal, beside the integrations. The domain that keeps it draws what it shows.
 */
#[TypeScript]
#[PageRequest(ListedServiceRequest::class)]
#[Route('/integrations/built-in/{service}', 'integrations.services.show')]
final class ListedServicePage extends IntegrationsPageLayout
{
    use SelectsRecord;

    #[Hidden, FromContainer(ListedServiceRequest::class)]
    public ListedServiceRequest $request;

    /**
     * The service under its name.
     */
    #[Computed]
    public ClosureLazy|RecordReaderData $reader {
        get => Lazy::closure($this->titledReader(...));
    }

    /**
     * What the domain of the service shows of it, read again as it changes.
     */
    #[Computed]
    #[LiteralTypeScriptType('Record<string, unknown>')]
    public LiveProp $service {
        get => DataResolver::liveReadWithLateSignals(
            fn (): Option => $this->source()->map($this->contentFrom(...)),
            $this->listedServices->reloadSignals(...),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('integrations.title'), route('integrations.index'))];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return $this->source()->map(static fn (ListedServiceSource $source): PageComponentData => $source->component());
    }

    /**
     * Where the service comes from.
     *
     * @return Option<ListedServiceSource>
     */
    private function source(): Option
    {
        return $this->listedServices->sourceOf($this->request->recordId());
    }

    /**
     * What the source shows of the service.
     */
    private function contentFrom(ListedServiceSource $source): JournalData
    {
        return $source->contentOf($this->request->recordId());
    }

    /**
     * The name of the service, with its icon.
     */
    private function titledReader(): RecordReaderData
    {
        $service = $this->listedServices->find($this->request->recordId())
            ->getOrCall(static fn (): never => abort(404));

        return RecordReaderData::titled($service->name)
            ->withIcon($service->icon)
            ->withMeta(IntegrationSection::BuiltIn->label());
    }
}
