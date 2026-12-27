<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Dialogs;

use App\Http\Attributes\StepComponent;
use App\Http\Dialogs\StepDialog;
use App\Http\Requests\DialogRequest;
use Domain\Integrations\Data\ServiceSourceFormData;
use Domain\Integrations\Enums\SentryPlace;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Takes the address of a Sentry, which is filled in for the one of sentry.io.
 */
#[TypeScript]
#[StepComponent('components/service/ServiceSourceForm')]
final class SentryAddressDialog extends StepDialog
{
    #[Hidden, FromContainer(DialogRequest::class)]
    public DialogRequest $request;

    /**
     * The field for the address.
     */
    #[Computed]
    public ClosureLazy|ServiceSourceFormData $sourceForm {
        get => Lazy::closure(fn (): ServiceSourceFormData => ServiceSourceFormData::ofSentry($this->place()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return $this->place()->label();
    }

    /**
     * The place the dialog is opened for; not found for any other word.
     */
    private function place(): SentryPlace
    {
        return SentryPlace::tryFrom($this->request->recordId()) ?? throw new NotFoundHttpException();
    }
}
