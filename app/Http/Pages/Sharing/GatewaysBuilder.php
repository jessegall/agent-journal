<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing;

use App\Http\Components\Action\Enums\ActionStyle;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Form\Enums\FormStyle;
use App\Http\Components\Form\LayoutForm;
use App\Http\Components\Form\LayoutFormData;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Text\Enums\BadgeTone;
use App\Http\Components\Text\Enums\TextStyle;
use App\Http\Components\Text\LayoutText;
use App\Http\Pages\Page;
use App\Http\Pages\Sharing\Gateways as GatewaySettingsPageData;
use App\Http\Pages\Sharing\Partials\GatewayConfigureForm;
use App\Models\Sharing\ShareGatewayConfiguration;
use App\Models\Sharing\ShareInstallation;
use App\Settings\Enums\ActionMethod;
use App\Sharing\Data\GatewayConfigurePartData;
use App\Sharing\Data\GatewayRevisionData;
use App\Sharing\Data\RootShareData;
use App\Sharing\Support\ShareGatewayRegistry;
use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceContext;

/**
 * The owner's share gateways as settings rows: Offline while sharing is not running, then one row per revision with its
 * label, target, secrets by name, readiness, endpoint, the shares disabling it would revoke, and Make default and
 * Disable; and the native form that configures a gateway with password fields.
 */
final readonly class GatewaysBuilder extends Page implements ContextPageBuilder
{
    public function __construct(private ShareGatewayRegistry $gateways) {}

    public function build(SurfaceContext $context): GatewaySettingsPageData
    {
        return GatewaySettingsPageData::build()->shown($this->content())->finish();
    }

    private function content(): LayoutTree
    {
        $revisions = array_map(
            fn (ShareGatewayConfiguration $configuration) => GatewayRevisionData::fromConfiguration(
                $configuration,
                $this->gateways,
            ),
            ShareGatewayConfiguration::findAllRevisions(),
        );

        $parts = [LayoutBox::build()
            ->key('header')
            ->style(BoxStyle::Header)
            ->children(
                LayoutText::build()->key('title')->text('Share gateways')->style(TextStyle::Heading)->finish(),
            )
            ->finish()];

        if (! ShareInstallation::hasLiveRun()) {
            $parts[] = LayoutNotice::build()
                ->key('offline')
                ->style(NoticeStyle::Warning)
                ->title('Offline: start the sharing service.')
                ->finish();
        }

        $parts[] = LayoutBox::build()
            ->key('provider')
            ->style(BoxStyle::Section)
            ->children(
                LayoutText::build()
                    ->key('sees')
                    ->text('The gateway provider can see the public address and everything a share shows.')
                    ->style(TextStyle::Paragraph)
                    ->finish(),
                LayoutText::build()
                    ->key('inspection')
                    ->text('Turning off traffic inspection does not hide the content from the provider.')
                    ->style(TextStyle::Paragraph)
                    ->finish(),
            )
            ->finish();

        $parts[] = $revisions === []
            ? LayoutNotice::build()
                ->key('revisions')
                ->style(NoticeStyle::Empty)
                ->title('No gateway is configured yet.')
                ->finish()
            : LayoutBox::build()
                ->key('revisions')
                ->style(BoxStyle::Stack)
                ->children(
                    ...array_map(fn (GatewayRevisionData $revision) => $this->rowOf($revision), $revisions),
                )
                ->finish();

        $configure = GatewayConfigurePartData::from(['gatewayKeys' => $this->gateways->keys()]);

        $parts[] = GatewayConfigureForm::from(['key' => 'configure', 'props' => $configure]);

        return LayoutTree::build()
            ->root(
                LayoutBox::build()->key('gateways')->style(BoxStyle::Stack)->children(...$parts)->finish(),
            )
            ->finish();
    }

    private function rowOf(GatewayRevisionData $revision): Component
    {
        $heading = [LayoutText::build()
            ->key('label')
            ->text("{$revision->gatewayKey} version {$revision->version}")
            ->style(TextStyle::Heading)
            ->finish()];

        if ($revision->isDefault) {
            $heading[] = LayoutText::build()
                ->asBadge()
                ->key('default')
                ->text('Default')
                ->tone(BadgeTone::Good)
                ->finish();
        }

        if ($revision->isDisabled) {
            $heading[] = LayoutText::build()
                ->asBadge()
                ->key('disabled')
                ->text('Disabled')
                ->tone(BadgeTone::Quiet)
                ->finish();
        }

        $parts = [
            LayoutBox::build()->key('heading')->style(BoxStyle::Row)->children(...$heading)->finish(),
            LayoutText::build()
                ->key('source')
                ->text(
                    "{$revision->publicOrigin} through {$revision->providerHost}, version {$revision->executableVersion}",
                )
                ->style(TextStyle::Muted)
                ->finish(),
        ];

        if ($revision->secretReferences !== []) {
            $parts[] = LayoutText::build()
                ->key('secrets')
                ->text('Secrets: '.implode(', ', $revision->secretReferences))
                ->style(TextStyle::Muted)
                ->finish();
        }

        $parts[] = $this->readinessOf($revision);

        if ($revision->isHealthy !== null) {
            $parts[] = LayoutText::build()
                ->key('health')
                ->text($revision->isHealthy ? 'Answering.' : 'Not answering health checks.')
                ->finish();
        }

        $parts[] = $this->dependentsOf($revision);

        if (! $revision->isDisabled) {
            $parts[] = $this->actionsOf($revision);
        }

        return LayoutBox::build()->key($revision->id)->style(BoxStyle::Card)->children(...$parts)->finish();
    }

    private function readinessOf(GatewayRevisionData $revision): Component
    {
        if ($revision->setupProblems !== []) {
            return LayoutCollection::build()
                ->key('needed')
                ->style(CollectionStyle::List)
                ->rows(
                    array_map(
                        fn (string $problem) => LayoutRowData::build()
                            ->key(md5($problem))
                            ->label($problem)
                            ->finish(),
                        $revision->setupProblems,
                    ),
                )
                ->finish();
        }

        return LayoutText::build()
            ->key('ready')
            ->text($revision->isDisabled ? 'Disabled.' : 'Ready.')
            ->finish();
    }

    private function dependentsOf(GatewayRevisionData $revision): Component
    {
        if ($revision->dependentShares === []) {
            return LayoutText::build()
                ->key('dependents')
                ->text('No share uses this gateway.')
                ->style(TextStyle::Muted)
                ->finish();
        }

        return LayoutBox::build()
            ->key('dependents')
            ->style(BoxStyle::Section)
            ->children(
                LayoutText::build()
                    ->key('heading')
                    ->text('Disabling revokes these shares:')
                    ->style(TextStyle::Muted)
                    ->finish(),
                LayoutCollection::build()
                    ->key('shares')
                    ->style(CollectionStyle::List)
                    ->rows(
                        array_map(
                            fn (RootShareData $share) => LayoutRowData::build()
                                ->key($share->id)
                                ->label("Share {$share->number}")
                                ->value($share->status->value)
                                ->finish(),
                            $revision->dependentShares,
                        ),
                    )
                    ->finish(),
            )
            ->finish();
    }

    /**
     * Make default while it is not, and Disable, each a form with its own Idempotency-Key; Disable names the shares it
     * revokes in its question.
     */
    private function actionsOf(GatewayRevisionData $revision): Component
    {
        $actions = [];

        if (! $revision->isDefault) {
            $actions[] = LayoutForm::build()
                ->key('make-default')
                ->form(
                    LayoutFormData::build()
                        ->method(ActionMethod::Post)
                        ->href(
                            route('sharing.make-share-gateway-default', ['configuration' => $revision->id], false),
                        )
                        ->isKeyed(true)
                        ->finish(),
                )
                ->style(FormStyle::Inline)
                ->children(
                    LayoutAction::build()
                        ->key('send')
                        ->label('Make default')
                        ->action(LayoutActionData::build()->submits(true)->finish())
                        ->finish(),
                )
                ->finish();
        }

        $revoked = count($revision->dependentShares);

        $question = $revoked === 0
            ? 'Disable this gateway? No share uses it.'
            : "Disable this gateway and revoke the {$revoked} shares that use it?";

        $actions[] = LayoutForm::build()
            ->key('disable')
            ->form(
                LayoutFormData::build()
                    ->method(ActionMethod::Delete)
                    ->href(route('sharing.disable-share-gateway', ['configuration' => $revision->id], false))
                    ->isKeyed(true)
                    ->confirmation($question)
                    ->finish(),
            )
            ->style(FormStyle::Inline)
            ->children(
                LayoutAction::build()
                    ->key('send')
                    ->label('Disable')
                    ->action(LayoutActionData::build()->submits(true)->finish())
                    ->style(ActionStyle::Danger)
                    ->finish(),
            )
            ->finish();

        return LayoutBox::build()->key('actions')->style(BoxStyle::Row)->children(...$actions)->finish();
    }
}
