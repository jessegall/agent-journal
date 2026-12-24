<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\Option;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Layouts\Concerns\SelectsRecord;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Integrations\Data\IntegrationCallListData;
use Domain\Integrations\Events\IntegrationCallEvent;
use Domain\Integrations\Http\Layouts\IntegrationsPageLayout;
use Domain\Integrations\Http\Requests\IntegrationCallsRequest;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Domain\Integrations\Http\Resolvers\IntegrationCallsResolver;
use Domain\Integrations\Models\IntegrationAccount;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every call of an integration beside the integrations: which agent called what, in which chat, and what came of it.
 */
#[TypeScript]
#[PageRequest(IntegrationCallsRequest::class)]
#[Policy(IntegrationAccount::class, Authorize::Read)]
#[Route('/integrations/{integration}/calls', 'integrations.calls')]
final class IntegrationCallsPage extends IntegrationsPageLayout
{
    use SelectsRecord;

    #[Hidden, FromContainer(IntegrationRequest::class)]
    public IntegrationRequest $request;

    /**
     * The calls, read again after each of them.
     */
    #[DataResolver(IntegrationCallsResolver::class, reloadSignals: [IntegrationCallEvent::class])]
    public LiveProp|IntegrationCallListData $callList;

    /**
     * The calls beside the list.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/reader/CallsReader');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        $account = $this->request->account();

        return [
            BreadcrumbData::to(__('integrations.title'), route('integrations.index')),
            BreadcrumbData::to($account->title(), route('integrations.show', $account->id)),
        ];
    }
}
