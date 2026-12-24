<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Layouts;

use App\Http\AppContext\BreadcrumbData;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * A page below one integration, beside the integrations.
 */
abstract class IntegrationAccountPageLayout extends IntegrationsPageLayout
{
    #[Hidden, FromContainer(IntegrationRequest::class)]
    public IntegrationRequest $request;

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
