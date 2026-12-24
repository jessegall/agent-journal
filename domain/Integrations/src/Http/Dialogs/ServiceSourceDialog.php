<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Authorization\Authorize;
use App\Engine\Options\Option;
use App\Http\Attributes\StepComponent;
use App\Http\Dialogs\StepDialog;
use App\Http\Requests\DialogRequest;
use Domain\Integrations\Data\ServiceSourceFormData;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Models\DescribedService;
use Illuminate\Contracts\Auth\Access\Gate;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Reads a service from a spec or an MCP address: a new one, or anew for an account of one.
 */
#[TypeScript]
#[StepComponent('components/service/ServiceSourceForm')]
final class ServiceSourceDialog extends StepDialog
{
    #[Hidden, FromContainer(DialogRequest::class)]
    public DialogRequest $request;

    #[Hidden, FromContainer(Gate::class)]
    public Gate $gate;

    /**
     * What the service is read from.
     */
    #[Computed]
    public ClosureLazy|ServiceSourceFormData $sourceForm {
        get => Lazy::closure($this->form(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __("integrations.source.{$this->source()->value}.title");
    }

    /**
     * The form of the source, for the account when the dialog is about one.
     */
    private function form(): ServiceSourceFormData
    {
        $accountId = Option::when($this->namedSource()->isEmpty(), $this->request->recordId());

        return ServiceSourceFormData::of($this->source(), $accountId);
    }

    /**
     * The source the dialog names, or the one the account was read from.
     */
    private function source(): IntegrationSource
    {
        return $this->namedSource()->getOrCall($this->sourceOfAccount(...));
    }

    /**
     * The source the account of the dialog was read from; not found for who may not change it.
     */
    private function sourceOfAccount(): IntegrationSource
    {
        $service = DescribedService::ofAccount($this->request->recordId());

        abort_unless($this->gate->allows(Authorize::Update, $service), 404);

        return $service->definition->source;
    }

    /**
     * The source the dialog is opened for; none when it is opened for an account.
     *
     * @return Option<IntegrationSource>
     */
    private function namedSource(): Option
    {
        return Option::fromValue(IntegrationSource::tryFrom($this->request->recordId()));
    }
}
