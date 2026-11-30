<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Http\Pages\Page;

use App\Connections\Data\DeviceApprovalData;
use App\Settings\Enums\ActionMethod;
use App\Support\Layout\DeclaredLayoutData;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Form\LayoutFormData;
use App\Http\Components\Layout\LayoutPartData;
use App\Http\Components\Collection\LayoutRowData;

/**
 * A terminal's request as the owner checks it before approving: the code to compare, the project, device and journal,
 * what it grants and when it expires. A revoked request shows neither code nor device, and an ended one offers no
 * Approve, since the page shows the request as the journal holds it now.
 */
final readonly class DevicesShow extends Page
{
    public function of(DeviceApprovalData $request): DeclaredLayoutData
    {
        $isRevoked = $request->isBindingRevoked || $request->state === 'revoked';
        $canApprove = $request->state === 'pending' && ! $request->isBindingRevoked;
        $page = DetailPage::build()->title('Approve a terminal')->finish();

        if (! $isRevoked) {
            $page = $page
                ->above(LayoutPartData::build()
                    ->asTime()
                    ->key('expires')
                    ->label('Expires')
                    ->detail($request->expiresAt)
                    ->style('zoned-time')
                    ->finish())
                ->withFacts(
                    LayoutRowData::build()
                        ->key('project')
                        ->label('Project')
                        ->value("{$request->projectLabel} / {$request->environmentLabel}")
                        ->finish(),
                    LayoutRowData::build()->key('device')->label('Device')->value($request->machineLabel)->finish(),
                    LayoutRowData::build()->key('journal')->label('Journal')->value($request->journalOrigin)->finish(),
                    LayoutRowData::build()->key('code')->label('Compare code')->value($request->userCode)->finish(),
                    LayoutRowData::build()
                        ->key('access')
                        ->label('Access')
                        ->value("Run permitted commands as you in {$request->projectLabel} for up to 12 hours")
                        ->finish(),
                );
        }

        return $page->withStanding(...$this->standingOf($request, $canApprove, $isRevoked))->headed();
    }

    /**
     * The outcome line, which stays in every state so the change after Approve is announced, then Approve for a
     * pending request or Return to Settings for an ended one.
     *
     * @return list<LayoutPartData>
     */
    private function standingOf(DeviceApprovalData $request, bool $canApprove, bool $isRevoked): array
    {
        $outcome = LayoutPartData::build()
            ->asNotice()
            ->key('outcome')
            ->style('status')
            ->text($canApprove ? '' : $this->outcomeOf($request))
            ->finish();

        if ($canApprove) {
            return [
                LayoutPartData::build()
                    ->asText()
                    ->key('compare')
                    ->value('Approve only when the terminal shows this same code.')
                    ->style('muted')
                    ->finish(),
                $this->approveForm($request),
                $outcome,
            ];
        }

        if ($isRevoked || $request->state === 'expired') {
            return [
                $outcome,
                LayoutPartData::build()
                    ->asAction()
                    ->key('settings')
                    ->label('Return to Settings')
                    ->action(LayoutActionData::build()->href('/connections')->finish())
                    ->finish(),
            ];
        }

        return [$outcome];
    }

    private function approveForm(DeviceApprovalData $request): LayoutPartData
    {
        return LayoutPartData::build()
            ->asForm()
            ->key('approve')
            ->form(LayoutFormData::build()
                ->method(ActionMethod::Post)
                ->href(route('connections.devices.approve', ['code' => $request->userCode], false))
                ->isKeyed(true)
                ->finish())
            ->style('inline')
            ->children(LayoutPartData::build()
                ->asAction()
                ->key('approve-send')
                ->label('Approve')
                ->action(LayoutActionData::build()->submits(true)->finish())
                ->style('primary')
                ->finish())
            ->finish();
    }

    private function outcomeOf(DeviceApprovalData $request): string
    {
        if ($request->isBindingRevoked) {
            return "This project's connection was revoked, so this terminal cannot be approved.";
        }

        return match ($request->state) {
            'approved', 'issued' => 'Approved. Return to your terminal.',
            'expired' => 'Expired: this terminal can no longer be approved. '
                .'Run the journal command again in the terminal to get a new code.',
            default => 'This terminal sign-in was revoked. Run the journal command again in the terminal to ask anew.',
        };
    }
}
