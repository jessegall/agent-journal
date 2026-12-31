<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Extensions\Commands\FetchExtensionUpdate\FetchExtensionUpdateCommand;
use App\Engine\Extensions\ExtensionInstallSupport;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\ExtensionUpdateData;

/**
 * Reads whether an installed extension has a newer version, in the words and the button a page shows.
 */
final readonly class ExtensionUpdateReader
{
    public function __construct(
        private ExtensionInstallSupport $support,
    ) {}

    /**
     * That a newer version is there; none while what runs is the newest a look found.
     *
     * @param  Extension  $extension
     * @param  Option<ExtensionVersion>  $running
     * @return Option<string>
     */
    public function lineOf(Extension $extension, Option $running = new None()): Option
    {
        return $running
            ->filter(static fn (ExtensionVersion $found): bool => $extension->hasNewerThan($found->commit))
            ->flatMap(static fn (): Option => $extension->newest_version->map(self::newVersionLine(...)));
    }

    /**
     * The Update button; none without a newer version, and where this journal cannot install.
     *
     * @param  Extension  $extension
     * @param  Option<ExtensionVersion>  $running
     * @return Option<ExtensionUpdateData>
     */
    public function buttonOf(Extension $extension, Option $running = new None()): Option
    {
        if ($this->support->unsupportedReason()->isDefined() || $this->lineOf($extension, $running)->isEmpty()) {
            return new None();
        }

        return new Some(new ExtensionUpdateData(
            __('core.pages.settings.extensions.update'),
            ReaderActionAddress::of(FetchExtensionUpdateCommand::class, $extension->id),
        ));
    }

    /**
     * The line that names the newer version.
     */
    private static function newVersionLine(string $version): string
    {
        return __('core.pages.settings.extensions.new_version', ['version' => $version]);
    }
}
