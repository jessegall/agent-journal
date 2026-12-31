<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\CurrentActor;
use App\Engine\Data\ExtensionIcon;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\ExtensionFiles;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Git\Dto\RemoteAccount;
use App\Engine\Git\RemoteSettingsReader;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\ExtensionFactData;
use App\Http\Data\ExtensionFrameData;
use App\Http\Data\ExtensionTextData;
use Illuminate\Support\Str;

/**
 * What every state of the page of an extension shows, built from its record and a version.
 */
final readonly class ExtensionFrames
{
    private const int SHORT_COMMIT_LENGTH = 7;

    public function __construct(
        private CurrentActor $current,
        private RemoteSettingsReader $remotes,
        private ExtensionAddsReader $adds,
        private DomainRegistry $domains,
        private ExtensionList $list,
    ) {}

    /**
     * The frame of the extension, with the details of the version when there is one.
     *
     * @param  Extension  $extension
     * @param  ExtensionFacts  $facts
     * @param  bool  $isFitting
     * @param  list<ExtensionFactData>  $first  the details that stand before those of the version
     * @param  Option<ExtensionVersion>  $version
     * @param  Option<string>  $fitText
     * @return ExtensionFrameData
     */
    public function frameOf(
        Extension $extension,
        ExtensionFacts $facts,
        bool $isFitting = true,
        array $first = [],
        Option $version = new None(),
        Option $fitText = new None(),
    ): ExtensionFrameData {
        $address = RepositoryAddress::read($extension->address);

        return ExtensionFrameData::from([
            'backLabel' => __('core.engine.settings.group.extensions.label'),
            'backHref' => route('settings.extensions', absolute: false),
            'name' => self::nameOf($extension),
            'icon' => $this->iconOf($extension, $this->list->installedAs($extension->package)),
            'line' => $facts->description,
            'repository' => $address->map(static fn (RepositoryAddress $found): string => $found->fullName())
                ->getOrElse($extension->package),
            'repositoryHref' => $extension->address,
            'isAtGithub' => $address->filter(static fn (RepositoryAddress $found): bool => $found->isAtGithub())
                ->isDefined(),
            'detailsTitle' => __('core.pages.settings.extensions.details'),
            'details' => [...$first, ...$this->detailsOf($facts, $version, $address)],
            'version' => $version->map(static fn (ExtensionVersion $found): string => $found->version),
            'fitText' => $fitText,
            'isFitting' => $isFitting,
        ]);
    }

    /**
     * The first icon of its own in its menu, once its domains run; the plug otherwise.
     *
     * @param  Extension  $extension
     * @param  Option<InstalledExtension>  $entry
     * @return Icon|ExtensionIcon
     */
    public function iconOf(Extension $extension, Option $entry = new None()): Icon|ExtensionIcon
    {
        $classes = $entry->map(static fn (InstalledExtension $found): array => $found->domains)->getOrElse([]);

        foreach ($this->domains->domainsOf($classes) as $domain) {
            foreach ($domain->navigation()->entries as $entry) {
                $own = $entry->leadingIcon()->filter(static fn (Icon|ExtensionIcon $icon): bool => (
                    $icon instanceof ExtensionIcon && str_starts_with($icon->name, "{$extension->key}:")
                ));

                foreach ($own as $icon) {
                    return $icon;
                }
            }
        }

        return Icon::Plug;
    }

    /**
     * The name the extension gives itself, or else the words of its package name.
     */
    public static function nameOf(Extension $extension): string
    {
        return $extension->title->getOrElse(Str::headline(Str::after($extension->package, '/')));
    }

    /**
     * The rows of the details, without those there is nothing to say in.
     *
     * @param  ExtensionFacts  $facts
     * @param  Option<ExtensionVersion>  $version
     * @param  Option<RepositoryAddress>  $address
     * @return list<ExtensionFactData>
     */
    private function detailsOf(ExtensionFacts $facts, Option $version = new None(), Option $address = new None()): array
    {
        $rows = [];

        if ($facts->authors !== []) {
            $rows[] = self::rowOf('maker', implode(', ', $facts->authors));
        }

        foreach ($version as $found) {
            $rows[] = self::rowOf('commit', Str::take($found->commit, self::SHORT_COMMIT_LENGTH));

            foreach ($this->readWithOf($found, $address) as $row) {
                $rows[] = $row;
            }
        }

        $names = $this->adds->namesOf($facts);

        foreach (['pages', 'tools'] as $sort) {
            if (isset($names[$sort])) {
                $rows[] = self::namesRowOf($sort, $names[$sort]);
            }
        }

        foreach ($version as $found) {
            foreach (self::textsRowOf($found) as $row) {
                $rows[] = $row;
            }
        }

        foreach (['tables', 'switches_off', 'every_page'] as $sort) {
            if (isset($names[$sort])) {
                $rows[] = self::namesRowOf($sort, $names[$sort]);
            }
        }

        foreach ($facts->license as $license) {
            $rows[] = self::rowOf('license', $license);
        }

        return $rows;
    }

    /**
     * A row of the details that is one text, under the label of its key.
     *
     * @param  string  $key
     * @param  string  $value
     * @return ExtensionFactData
     */
    private static function rowOf(string $key, string $value): ExtensionFactData
    {
        return new ExtensionFactData(__("core.pages.settings.extensions.detail.{$key}"), $value);
    }

    /**
     * The row of one sort of addition, with how many and which.
     *
     * @param  string  $sort
     * @param  list<string>  $names
     * @return ExtensionFactData
     */
    private static function namesRowOf(string $sort, array $names): ExtensionFactData
    {
        return new ExtensionFactData(
            __("core.pages.settings.extensions.detail.{$sort}"),
            implode(', ', $names),
            new Some(count($names)),
        );
    }

    /**
     * The row of the texts the version sends every agent, as they stand in its files; none without any.
     *
     * @param  ExtensionVersion  $version
     * @return Option<ExtensionFactData>
     */
    private static function textsRowOf(ExtensionVersion $version): Option
    {
        $paths = $version->facts->agentTexts;

        if ($paths === []) {
            return new None();
        }

        $files = ExtensionFiles::unpack($version->files);

        $texts = array_map(
            static fn (string $path): ExtensionTextData => new ExtensionTextData(
                Str::headline(self::nameOfText($path)),
                Option::fromArraysValue($files, $path),
            ),
            $paths,
        );

        return new Some(new ExtensionFactData(
            __('core.pages.settings.extensions.detail.texts'),
            count: new Some(count($texts)),
            texts: $texts,
        ));
    }

    /**
     * The name a text goes by, from its path.
     */
    private static function nameOfText(string $path): string
    {
        if (basename($path) === 'SKILL.md') {
            return basename(dirname($path));
        }

        return basename($path, '.md');
    }

    /**
     * The row of the account that read the version; none for one anybody reads, and for another user's account.
     *
     * @param  ExtensionVersion  $version
     * @param  Option<RepositoryAddress>  $address
     * @return Option<ExtensionFactData>
     */
    private function readWithOf(ExtensionVersion $version, Option $address = new None()): Option
    {
        $accounts = $this->remotes->accountsFor($version->extension->address, $this->current->actor()->actorId());

        $account = $version->read_account_id->flatMap(static fn (string $id): Option => Option::fromValue(
            array_find($accounts, static fn (RemoteAccount $account): bool => $account->id === $id),
        ));

        $host = $address->map(static fn (RepositoryAddress $found): string => $found->isAtGithub()
            ? 'GitHub'
            : $found->host)->getOrElse($version->extension->address);

        return $account->map(fn (RemoteAccount $found): ExtensionFactData => new ExtensionFactData(
            __('core.pages.settings.extensions.detail.read_with'),
            __('core.pages.settings.extensions.detail.read_with_value', [
                'account' => $found->name,
                'host' => $host,
            ]),
            href: $this->remotes->accountsAddress(),
            linkLabel: new Some(__('core.pages.settings.extensions.detail.change')),
        ));
    }
}
