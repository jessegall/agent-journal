<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\StepComponent;
use App\Http\Data\StepProgressData;
use App\Http\Dialogs\StepDialog;
use App\Http\Requests\DialogRequest;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\IntegrationTokenFormData;
use Domain\Integrations\Http\Support\IntegrationTokenFormReader;
use Domain\Integrations\IntegrationRegistry;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Connects a new account of a service with a token.
 */
#[TypeScript]
#[StepComponent('components/account/IntegrationTokenForm')]
final class ServiceTokenDialog extends StepDialog
{
    #[Hidden, FromContainer(DialogRequest::class)]
    public DialogRequest $request;

    #[Hidden, FromContainer(IntegrationRegistry::class)]
    public IntegrationRegistry $services;

    #[Hidden, FromContainer(IntegrationTokenFormReader::class)]
    public IntegrationTokenFormReader $forms;

    /**
     * What the token lets the journal do, and the field it is pasted in.
     */
    #[Computed]
    public ClosureLazy|IntegrationTokenFormData $tokenForm {
        get => Lazy::closure(fn (): IntegrationTokenFormData => $this->forms->formOf($this->service()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepProgress(): Option
    {
        return new Some(StepProgressData::from([
            'step' => 2,
            'count' => 2,
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('integrations.token.title', ['name' => $this->service()->name]);
    }

    /**
     * The service the dialog is about.
     */
    private function service(): IntegrationManifestData
    {
        return $this->services->findWithToken($this->request->recordId())->getOrThrow(new NotFoundHttpException());
    }
}
