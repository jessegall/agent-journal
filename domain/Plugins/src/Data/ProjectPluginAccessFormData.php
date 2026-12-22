<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use Domain\Plugins\Commands\UpdateProjectPluginAccess\UpdateProjectPluginAccessCommand;
use Domain\Plugins\Http\Support\PluginSwitches;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\ProjectCheckoutContract;
use Domain\Projects\Contracts\ProjectContract;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What only an owner of the journal sets for a project's plugin: whether the project's owner may update it, and the
 * checkout it works in.
 */
#[TypeScript]
final class ProjectPluginAccessFormData extends JournalData
{
    /**
     * @param  bool  $managersMayUpdate
     * @param  Option<string>  $accessHref  none until the plugin was on for the project once
     * @param  list<PluginCheckoutData>  $checkouts
     * @param  Option<string>  $checkoutId  none while the project has no checkout
     * @param  Option<string>  $checkoutHref  where another checkout is sent while the plugin is on
     */
    public function __construct(
        public readonly bool $managersMayUpdate,
        public readonly Option $accessHref,
        #[DataCollectionOf(PluginCheckoutData::class)]
        public readonly array $checkouts,
        public readonly Option $checkoutId,
        public readonly Option $checkoutHref,
    ) {}

    /**
     * Who may update it and the checkout it works in.
     */
    public static function of(
        ProjectPlugin $choice,
        ProjectContract $project,
        PluginRelease $release,
    ): self {
        $checkouts = array_map(
            static fn (ProjectCheckoutContract $checkout): PluginCheckoutData => PluginCheckoutData::from([
                'id' => $checkout->id,
                'label' => $checkout->label(),
            ]),
            $project->openCheckouts(),
        );

        return self::from([
            'managersMayUpdate' => $choice->managers_may_update,
            'accessHref' => Option::when(
                $choice->exists,
                static fn (): string => ReaderActionAddress::of(
                    UpdateProjectPluginAccessCommand::class,
                    $choice->plugin_id,
                    [
                        'projectPlugin' => $choice->id,
                        'seenRevision' => $choice->grant_revision,
                        ...ReaderActionAddress::QUIET,
                    ],
                ),
            ),
            'checkouts' => $checkouts,
            'checkoutId' => PluginSwitches::checkoutFor($choice, $project)
                ->map(static fn (ProjectCheckoutContract $checkout): string => $checkout->id),
            'checkoutHref' => Option::when(
                $choice->isOn(),
                static fn (): string => PluginSwitches::onAddress($choice, $release),
            ),
        ]);
    }
}
