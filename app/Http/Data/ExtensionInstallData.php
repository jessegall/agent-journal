<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The way to install one version of an extension, and how its install goes.
 */
#[TypeScript]
final class ExtensionInstallData extends JournalData
{
    /**
     * @param  Option<PageActionData>  $install  none while it cannot be installed
     * @param  list<CreationFormData>  $forms
     * @param  Option<ExtensionRunData>  $run  while it installs or after it failed
     * @param  Option<string>  $installedHref  the page of the extension once this version runs
     * @param  bool  $opensSetup  whether the address once it runs is a setup that waits, opened at once
     * @param  Option<string>  $notYet  why this journal cannot install extensions
     * @param  Option<string>  $stoppedNotice  once a stop is done
     */
    public function __construct(
        public readonly Option $install,
        #[DataCollectionOf(CreationFormData::class)]
        public readonly array $forms,
        public readonly Option $run,
        public readonly Option $installedHref,
        public readonly bool $opensSetup,
        public readonly Option $notYet,
        public readonly Option $stoppedNotice,
    ) {}
}
