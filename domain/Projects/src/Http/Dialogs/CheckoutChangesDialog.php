<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\DialogObject;
use Domain\Projects\Data\CheckoutChangesData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Http\Resolvers\CheckoutChangesResolver;
use Domain\Projects\Models\ProjectCheckout;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The files one agent changed in its checkout since the last commit.
 */
#[TypeScript]
#[Policy(ProjectCheckout::class, Authorize::Read)]
#[DialogComponent('components/checkout/CheckoutChangesDialog')]
final class CheckoutChangesDialog extends DialogObject
{
    /**
     * Read again when the files were.
     */
    #[DataResolver(CheckoutChangesResolver::class, reloadSignals: [ProjectEvent::class])]
    public LiveProp|CheckoutChangesData $changes;
}
