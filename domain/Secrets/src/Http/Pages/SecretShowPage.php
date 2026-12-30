<?php

declare(strict_types=1);

namespace Domain\Secrets\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Layouts\Concerns\SendsRecordParts;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Secrets\Http\Layouts\SecretsPageLayout;
use Domain\Secrets\Http\Requests\SecretRequest;
use Domain\Secrets\Http\Requests\SecretShowRequest;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One secret of the viewer beside the list. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/secrets/{secret}', 'secrets.show')]
#[PageRequest(SecretShowRequest::class)]
final class SecretShowPage extends SecretsPageLayout
{
    use HasRecordReader;
    use SendsRecordParts;

    #[Hidden, FromContainer(SecretRequest::class)]
    public SecretRequest $request;

    #[RecordReader(SecretRequest::class)]
    public LiveProp|RecordReaderData $reader;

    /**
     * The secret's own name, for the browser's tab.
     */
    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->request->record()->name);
    }
}
