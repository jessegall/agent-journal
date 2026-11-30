<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Connections\Data\DeviceApprovalData;
use App\Http\Components\Action\Enums\ActionStyle;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Form\Enums\FormStyle;
use App\Http\Components\Form\LayoutForm;
use App\Http\Components\Form\LayoutFormData;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Page;
use App\Settings\Enums\ActionMethod;

/**
 * A terminal's request as the owner checks it before approving: the code to compare, the project, device and journal,
 * what it grants and when it expires. A revoked request shows neither code nor device, and an ended one offers no
 * Approve, since the page shows the request as the journal holds it now.
 */
final readonly class DevicesShow extends Page
{
    public function of(DeviceApprovalData $request): LayoutTree
    {
        $isRevoked = $request->isBindingRevoked || $request->state === 'revoked';
        $canApprove = $request->state === 'pending' && ! $request->isBindingRevoked;
        $page = DetailPage::build()->title('Approve a terminal')->finish();

        if (! $isRevoked) {
            $page = $page
                ->above(LayoutText::build()
                    ->asTime()
                    ->key('expires')
                    ->text('Expires')
                    ->detail($request->expiresAt)
                    ->style(TextStyle::ZonedTime)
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
     * @return list<Component>
     */
    private function standingOf(DeviceApprovalData $request, bool $canApprove, bool $isRevoked): array
    {
        $outcome = LayoutNotice::build()
            ->key('outcome')
            ->style(NoticeStyle::Status)
            ->title($canApprove ? '' : $this->outcomeOf($request))
            ->finish();

        if ($canApprove) {
            return [
                LayoutText::build()
                    ->key('compare')
                    ->text('Approve only when the terminal shows this same code.')
                    ->style(TextStyle::Muted)
                    ->finish(),
                $this->approveForm($request),
                $outcome,
            ];
        }

        if ($isRevoked || $request->state === 'expired') {
            return [
                $outcome,
                LayoutAction::build()
                    ->key('settings')
                    ->label('Return to Settings')
                    ->action(LayoutActionData::build()->href('/connections')->finish())
                    ->finish(),
            ];
        }

        return [$outcome];
    }

    private function approveForm(DeviceApprovalData $request): Component
    {
        return LayoutForm::build()
            ->key('approve')
            ->form(LayoutFormData::build()
                ->method(ActionMethod::Post)
                ->href(route('connections.devices.approve', ['code' => $request->userCode], false))
                ->isKeyed(true)
                ->finish())
            ->style(FormStyle::Inline)
            ->children(LayoutAction::build()
                ->key('approve-send')
                ->label('Approve')
                ->action(LayoutActionData::build()->submits(true)->finish())
                ->style(ActionStyle::Primary)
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
