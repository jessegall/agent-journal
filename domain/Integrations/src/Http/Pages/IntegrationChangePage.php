<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Layouts\Concerns\SendsRecordParts;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\IntegrationChangeDecisionData;
use Domain\Integrations\Events\IntegrationChangeEvent;
use Domain\Integrations\Http\Layouts\IntegrationsPageLayout;
use Domain\Integrations\Http\Requests\IntegrationChangeRequest;
use Domain\Integrations\Http\Resolvers\IntegrationChangeResolver;
use Domain\Integrations\Models\IntegrationChange;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One prepared change beside the list of integrations, where its owner allows it once or refuses it.
 */
#[TypeScript]
#[PageRequest(IntegrationChangeRequest::class)]
#[Policy(IntegrationChange::class, Authorize::Read)]
#[Route('/integrations/changes/{change}', 'integrations.changes.show')]
final class IntegrationChangePage extends IntegrationsPageLayout
{
    use HasRecordReader;
    use SendsRecordParts;

    #[Hidden, FromContainer(IntegrationChangeRequest::class)]
    public IntegrationChangeRequest $request;

    #[RecordReader(IntegrationChangeRequest::class)]
    public LiveProp|RecordReaderData $reader;

    /**
     * What is sent and the buttons that decide it, read again after each event of a change.
     */
    #[DataResolver(IntegrationChangeResolver::class, reloadSignals: [IntegrationChangeEvent::class])]
    public LiveProp|IntegrationChangeDecisionData $decision;

    /**
     * The change's own reader, with what it sends and its buttons below its title.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/reader/ChangeReader');
    }
}
