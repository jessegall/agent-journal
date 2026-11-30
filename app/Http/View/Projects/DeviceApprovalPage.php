<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Connections\Data\DeviceApprovalData;
use App\Connections\Enums\BindingReadiness;
use App\Connections\ServerOrigin;
use App\Models\Projects\DeviceGrant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The terminal request the owner checks before approving it, as the journal holds it now, so a reload or a second tab
 * shows its committed state. Reading it never approves it; an unknown code finds none, as a code of another owner does.
 */
#[TypeScript]
final class DeviceApprovalPage extends Data
{
    public readonly Lazy|DeviceApprovalData|null $request;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(ServerOrigin::class)]
        public readonly ServerOrigin $origin,

        // ----------[ Input ]----------

        #[Hidden]
        public readonly string $userCode,
    ) {
        $this->request = Lazy::closure(fn () => $this->resolveRequest());
    }

    // ----------[ Resolvers ]----------

    private function resolveRequest(): DeviceApprovalData|null
    {
        try {
            $grant = DeviceGrant::findForUserCode($this->userCode);
        } catch (ModelNotFoundException) {
            return null;
        }

        return DeviceApprovalData::build()
            ->userCode($grant->user_code)
            ->projectLabel($grant->binding->project_label)
            ->machineLabel($grant->binding->machine_label)
            ->scopes($grant->scopes)
            ->expiresAt($grant->code_expires_at->toIso8601String())
            ->journalOrigin($this->origin->canonical())
            ->environmentLabel($grant->environment->label ?? 'no environment yet')
            ->state($grant->approvalStateAt(CarbonImmutable::now()))
            ->isBindingRevoked($grant->binding->readiness === BindingReadiness::Revoked)
            ->finish();
    }
}
