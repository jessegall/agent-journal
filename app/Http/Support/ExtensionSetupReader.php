<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Options\Option;
use App\Engine\Setups\Dto\AddedSetup;
use App\Engine\Setups\Dto\Setup;
use App\Engine\Setups\Enums\SetupRunStatus;
use App\Engine\Setups\SetupRegistry;
use App\Http\Menus\SetupMenu;

/**
 * Reads where the setup of an extension starts and where it leaves its user.
 */
final readonly class ExtensionSetupReader
{
    public function __construct(
        private SetupRegistry $setups,
        private ExtensionList $list,
        private OwnerCheck $owner,
    ) {}

    /**
     * The address of the first stage of the extension's setup; none for an extension that runs without one.
     *
     * @param  Extension  $extension
     * @return Option<string>
     */
    public function startOf(Extension $extension): Option
    {
        return $this->setupOf($extension)->map(static fn (Setup $setup): string => $setup->hrefOf(1));
    }

    /**
     * The address of the first stage while the actor never began the setup; none once it did, or without a setup.
     *
     * @param  Extension  $extension
     * @param  Actor  $actor
     * @return Option<string>
     */
    public function pendingStartOf(Extension $extension, Actor $actor): Option
    {
        return $this->setupOf($extension)
            ->filter(static fn (Setup $setup): bool => SetupMenu::runOf($setup, $actor)->status->is(
                SetupRunStatus::NotStarted,
            ))
            ->map(static fn (Setup $setup): string => $setup->hrefOf(1));
    }

    /**
     * Where leaving or ending the setup of the key goes: the page of its extension for an owner, home for anyone else;
     * none for a setup no extension adds.
     *
     * @param  string  $key
     * @return Option<string>
     */
    public function pageAfter(string $key): Option
    {
        return $this->setups->ofExtension($key)->map($this->pageOf(...));
    }

    /**
     * Whether the signed-in user may open the setup: only an owner that of an extension.
     */
    public function isOffered(Setup $setup): bool
    {
        return $this->setups->ofExtension($setup->key)->isEmpty() || $this->owner->passes();
    }

    /**
     * The setup the running extension adds; none while it does not run.
     *
     * @param  Extension  $extension
     * @return Option<Setup>
     */
    private function setupOf(Extension $extension): Option
    {
        return $this->setups->ofExtension($extension->key)->map(static fn (AddedSetup $added): Setup => $added->setup);
    }

    /**
     * @param  AddedSetup  $added
     * @return string
     */
    private function pageOf(AddedSetup $added): string
    {
        if (! $this->owner->passes()) {
            return route('home');
        }

        $installed = array_find(
            $this->list->installed(),
            static fn (InstalledExtension $entry): bool => $entry->domain === $added->domain,
        );

        return Option::fromValue($installed)
            ->flatMap(static fn (InstalledExtension $entry): Option => Extension::forPackage($entry->package)->option())
            ->map(static fn (Extension $found): string => route('settings.extensions.show', $found->id))
            ->getOrElse(route('settings.extensions'));
    }
}
