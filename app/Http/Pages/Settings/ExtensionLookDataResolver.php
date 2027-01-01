<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Extensions\Commands\FetchExtension\FetchExtensionCommand;
use App\Engine\Extensions\Data\ExtensionDomainData;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Data\ExtensionScreenshotData;
use App\Engine\Extensions\Dto\ExtensionRefusal;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\ExtensionFactData;
use App\Http\Data\ExtensionLookData;
use App\Http\Data\ExtensionPictureData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\SettingExtensionVersionRequest;
use App\Http\Support\ExtensionAddsReader;
use App\Http\Support\ExtensionFrames;
use Override;

/**
 * What the version of the address is: what it does, what it changes and whether it fits.
 *
 * @implements PageResolver<ExtensionLookData>
 */
final readonly class ExtensionLookDataResolver implements PageResolver
{
    public function __construct(
        private ExtensionList $list,
        private SettingExtensionVersionRequest $request,
        private ExtensionFrames $frames,
        private ExtensionAddsReader $adds,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ExtensionLookData
    {
        $version = $this->request->version();
        $facts = $version->facts;

        $refusals = array_map(
            static fn (ExtensionRefusal $refusal): string => $refusal->words(),
            $version->refusalList(),
        );

        $isFitting = $refusals === [];
        $fitKey = $isFitting ? 'fits' : 'doesnt_fit';
        $fitText = Option::fromValue(__("core.pages.settings.extensions.{$fitKey}"));

        $frame = $this->frames->frameOf(
            $version->extension,
            $facts,
            $isFitting,
            $this->updateFactsOf($version),
            Option::fromValue($version),
            $fitText,
        );

        return ExtensionLookData::from([
            'frame' => $frame,
            'pictures' => self::picturesOf($version, $facts),
            'previousLabel' => __('core.pages.settings.extensions.pictures.previous'),
            'nextLabel' => __('core.pages.settings.extensions.pictures.next'),
            'doesTitle' => __('core.pages.settings.extensions.does'),
            'does' => self::doesOf($facts),
            'changesTitle' => __('core.pages.settings.extensions.changes'),
            'changes' => $this->changesOf($facts),
            'missingTitle' => __('core.pages.settings.extensions.missing_title'),
            'refusals' => $refusals,
            'checkAgainLabel' => __('core.pages.settings.extensions.check_again'),
            'nothingInstalled' => __('core.pages.settings.extensions.nothing_installed'),
            'fetchUrl' => ReaderActionAddress::withoutRecord(FetchExtensionCommand::class, ReaderActionAddress::QUIET),
            'link' => $version->extension->address,
            'warning' => __('core.pages.settings.extensions.warning'),
            'openLabel' => __('core.pages.settings.extensions.open'),
            'copyLabel' => __('core.pages.settings.extensions.run.copy'),
        ]);
    }

    /**
     * For an update: the version that runs now, and whether this one changes tables.
     *
     * @param  ExtensionVersion  $version
     * @return list<ExtensionFactData>
     */
    private function updateFactsOf(ExtensionVersion $version): array
    {
        $running = $this->list->installedAs($version->extension->package)
            ->flatMap(static fn (InstalledExtension $entry): Option => ExtensionVersion::findById($entry->version))
            ->filter(static fn (ExtensionVersion $found): bool => $found->id !== $version->id);

        foreach ($running as $current) {
            $isChanging = array_diff($version->facts->migrations, $current->facts->migrations) !== [];
            $tables = $isChanging ? 'tables_change' : 'tables_same';

            return [
                ExtensionFactData::from([
                    'label' => __('core.pages.settings.extensions.running'),
                    'value' => $current->version,
                ]),
                ExtensionFactData::from([
                    'label' => __('core.pages.settings.extensions.tables'),
                    'value' => __("core.pages.settings.extensions.{$tables}"),
                ]),
            ];
        }

        return [];
    }

    /**
     * The screenshots of the version, each at the address that serves it.
     *
     * @param  ExtensionVersion  $version
     * @param  ExtensionFacts  $facts
     * @return list<ExtensionPictureData>
     */
    private static function picturesOf(ExtensionVersion $version, ExtensionFacts $facts): array
    {
        $count = count($facts->screenshots);

        return array_map(
            static function (ExtensionScreenshotData $screenshot, int $position) use ($version, $count): ExtensionPictureData {
                $address = [
                    'version' => $version->id,
                    'screenshot' => $screenshot->name,
                ];

                $place = __('core.pages.settings.extensions.pictures.place', [
                    'number' => $position + 1,
                    'count' => $count,
                ]);

                return new ExtensionPictureData(
                    route('settings.extensions.screenshot', $address, false),
                    $screenshot->width,
                    $screenshot->height,
                    $place,
                    $screenshot->caption->getOrElse($place),
                    $screenshot->caption,
                );
            },
            $facts->screenshots,
            array_keys($facts->screenshots),
        );
    }

    /**
     * What its domains say they do, each once, without what the line under its name says already.
     *
     * @param  ExtensionFacts  $facts
     * @return list<string>
     */
    private static function doesOf(ExtensionFacts $facts): array
    {
        $said = array_merge(...array_map(
            static fn (ExtensionDomainData $domain): array => [...$domain->description],
            $facts->domainTexts,
        ));

        return array_values(array_diff(array_unique($said), [...$facts->description]));
    }

    /**
     * How much of each it adds, in words.
     *
     * @param  ExtensionFacts  $facts
     * @return list<string>
     */
    private function changesOf(ExtensionFacts $facts): array
    {
        $names = $this->adds->namesOf($facts);

        $counts = [
            'pages' => count($names['pages'] ?? []),
            'tools' => count($names['tools'] ?? []),
            'texts' => count($facts->agentTexts),
            'switches_off' => count($names['switches_off'] ?? []),
            'every_page' => count($names['every_page'] ?? []),
        ];

        $changes = [];

        foreach (array_filter($counts) as $sort => $count) {
            $changes[] = trans_choice("core.pages.settings.extensions.change.{$sort}", $count);
        }

        return $changes;
    }
}
