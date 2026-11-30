<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Http\Pages\Connections\Device as DeviceApprovalPageData;
use App\Web\Creation\SurfaceContext;

use App\Connections\Data\DeviceApprovalData;
use App\Connections\Enums\BindingReadiness;
use App\Connections\ServerOrigin;
use App\Exceptions\PrivateRecordMissing;
use App\Http\Pages\Connections\DevicesShow;
use App\Http\Requests\Connections\DeviceApprovalPageRequest;
use App\Models\Projects\DeviceGrant;
use App\Reads\PageFormRequests;
use App\Web\Creation\Contracts\ContextPageBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * The terminal request the owner checks before approving it, as the journal holds it now, so a reload or a second
 * tab shows its committed state. An unknown code finds nothing, as a code of another owner does.
 */
final readonly class DeviceBuilder implements ContextPageBuilder
{
    public function __construct(
        private PageFormRequests $requests,
        private ServerOrigin $origin,
        private DevicesShow $layout,
    ) {}

    /**
     * The approval a terminal asked for, read only: reading it never approves it or issues a code; a code that does not
     * exist answers as a private record does.
     *
     * @throws PrivateRecordMissing
     */
    public function build(SurfaceContext $context): DeviceApprovalPageData
    {
        $visit = $context->visit();

        $input = $this->requests->forVisit(DeviceApprovalPageRequest::class, $visit);

        try {
            $grant = DeviceGrant::findForUserCode($input->userCode());
        } catch (ModelNotFoundException $missing) {
            throw PrivateRecordMissing::forReader($missing);
        }

        $request = DeviceApprovalData::build()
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

        return DeviceApprovalPageData::build()->shown($this->layout->of($request))->finish();
    }
}
