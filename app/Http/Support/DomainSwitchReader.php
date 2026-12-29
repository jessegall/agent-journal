<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\Contracts\SwitchOffNotice;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\PackageCommitReader;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Commands\UpdateExtensionSwitch\UpdateExtensionSwitchCommand;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Options\Option;
use App\Engine\Updates\CommitFormatter;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DomainSwitchData;
use App\Http\Data\PageActionData;

/**
 * Reads the switch of a domain: whether it is on, which domains go off or come on with it, and what stops.
 */
final readonly class DomainSwitchReader
{
    public function __construct(
        private DomainRegistry $domains,
        private PackageCommitReader $commits,
        private Journal $journal,
        private ExtensionList $extensions,
        private SwitchedOffDomainReader $switches,
    ) {}

    /**
     * The domain's switch under its name, with the line that fits how it is now; that of its whole extension for a domain
     * of one with several.
     */
    public function of(Domain $domain): DomainSwitchData
    {
        if (DomainFolder::isOfExtension($domain::class)) {
            foreach ($this->installedExtensionOf($domain) as $extension) {
                $domains = $this->domainsOfExtension($extension);

                if ($domains !== []) {
                    return $this->ofExtension($extension, $domains);
                }
            }
        }

        $isOn = $this->runs([$domain]);

        $values = [
            'domain' => DomainRegistry::keyOf($domain),
            'isOn' => (int) ! $isOn,
            'notice' => $this->noticeOf($domain->title(), $isOn),
        ];

        $href = ReaderActionAddress::withoutRecord(UpdateDomainSwitchCommand::class, $values);

        return $this->dataOf($domain->title(), [$domain], $isOn, $href);
    }

    /**
     * The one switch of an installed extension, under its name.
     *
     * @param  Extension  $extension
     * @param  non-empty-list<Domain>  $domains
     * @return DomainSwitchData
     */
    public function ofExtension(Extension $extension, array $domains): DomainSwitchData
    {
        $label = $extension->title->getOrElse($extension->package);
        $isOn = $this->runs($domains);

        $values = [
            'isOn' => (int) ! $isOn,
            'notice' => $this->noticeOf($label, $isOn),
        ];

        $href = ReaderActionAddress::of(UpdateExtensionSwitchCommand::class, $extension->id, $values);

        return $this->dataOf($label, $domains, $isOn, $href);
    }

    /**
     * The listed domains of the installed extension.
     *
     * @param  Extension  $extension
     * @return list<Domain>
     */
    public function domainsOfExtension(Extension $extension): array
    {
        return $this->domains->domainsOf($this->extensions->domainsOfPackage($extension->package));
    }

    /**
     * The extension that holds the domain; none for a domain of no installed one.
     *
     * @param  Domain  $domain
     * @return Option<Extension>
     */
    private function installedExtensionOf(Domain $domain): Option
    {
        $entry = array_find(
            $this->extensions->installed(),
            static fn (InstalledExtension $installed): bool => $installed->holds($domain::class),
        );

        return Option::fromValue($entry)->flatMap(
            static fn (InstalledExtension $installed): Option => Extension::query()
                ->forPackage($installed->package)
                ->option(),
        );
    }

    /**
     * @param  string  $label
     * @param  non-empty-list<Domain>  $domains  those the switch turns
     * @param  bool  $isOn
     * @param  string  $href
     * @return DomainSwitchData
     */
    private function dataOf(string $label, array $domains, bool $isOn, string $href): DomainSwitchData
    {
        return DomainSwitchData::from([
            'label' => $label,
            'isCore' => DomainFolder::isCore($domains[0]),
            'isOn' => $isOn,
            'line' => $this->lineOf($domains, $isOn),
            'stoppingLines' => $this->stoppingLinesOf($domains, $isOn),
            'confirmTitle' => __('core.pages.settings.domain_switch.confirm_title', ['label' => $label]),
            'confirmLabel' => __('core.pages.settings.domain_switch.confirm_label'),
            'cancelLabel' => __('core.frontend.words.cancel'),
            'action' => PageActionData::post($label, $href),
        ]);
    }

    /**
     * What stops for good when the domains and the running domains that go off with them are switched off; none for one
     * that is off or always on.
     *
     * @param  non-empty-list<Domain>  $domains
     * @param  bool  $isOn
     * @return list<string>
     */
    private function stoppingLinesOf(array $domains, bool $isOn): array
    {
        if (! $isOn || DomainFolder::isCore($domains[0])) {
            return [];
        }

        $dependants = array_filter(
            $this->domains->dependantsOfAll($domains),
            fn (Domain $dependant): bool => $this->runs([$dependant]),
        );
        $affected = array_map(get_class(...), [...$domains, ...array_values($dependants)]);

        $notices = $this->journal->extensions()->implementing(SwitchOffNotice::class)->ownedBy($affected)->make();
        $lines = $this->extensionLinesOf($domains);

        foreach ($notices as $notice) {
            $lines = [...$lines, ...$notice->lines()];
        }

        return $lines;
    }

    /**
     * What stops while an installed extension is off; none for any other domain.
     *
     * @param  non-empty-list<Domain>  $domains
     * @return list<string>
     */
    private function extensionLinesOf(array $domains): array
    {
        if ($this->isInstalledExtension($domains[0])) {
            return [__('core.pages.settings.extensions.off_stops')];
        }

        return [];
    }

    /**
     * Whether the domain is that of an extension installed from Settings.
     */
    private function isInstalledExtension(Domain $domain): bool
    {
        return array_any(
            $this->extensions->installed(),
            static fn (InstalledExtension $entry): bool => $entry->holds($domain::class),
        );
    }

    /**
     * The line under the switch: that a core domain is always on, or which domains switch with it. One of a package
     * built in by hand adds what stays of it while it is off, and the commit of the journal it was made for.
     *
     * @param  non-empty-list<Domain>  $domains
     * @param  bool  $isOn
     * @return string
     */
    private function lineOf(array $domains, bool $isOn): string
    {
        if (DomainFolder::isCore($domains[0])) {
            return __('core.pages.settings.domain_switch.always_on');
        }

        $line = $this->switchLineOf($domains, $isOn);

        if (! DomainFolder::isPackage($domains[0]) || $this->isInstalledExtension($domains[0])) {
            return $line;
        }

        $madeFor = $this->commits->commitOf($domains[0])
            ->map(CommitFormatter::shortOf(...))
            ->map(self::madeForLineOf(...));

        return implode(' ', [$line, __('core.pages.settings.domain_switch.package_line'), ...$madeFor]);
    }

    /**
     * The domains that go off with one that is on, or those that come on with one that is off.
     *
     * @param  list<Domain>  $domains
     * @param  bool  $isOn
     * @return string
     */
    private function switchLineOf(array $domains, bool $isOn): string
    {
        if ($isOn) {
            return $this->offLineOf($domains);
        }

        return $this->onLineOf($domains);
    }

    /**
     * The domains that run and go off with these when they are switched off.
     *
     * @param  list<Domain>  $domains
     * @return string
     */
    private function offLineOf(array $domains): string
    {
        $dependants = collect($this->domains->dependantsOfAll($domains))
            ->filter(fn (Domain $dependant): bool => $this->runs([$dependant]));

        $names = self::namesOf($dependants->all());

        return trans_choice('core.pages.settings.domain_switch.off_line', $dependants->count(), ['names' => $names]);
    }

    /**
     * The domains that are off and come on with these when they are switched on.
     *
     * @param  list<Domain>  $domains
     * @return string
     */
    private function onLineOf(array $domains): string
    {
        $requirements = collect($this->domains->requirementsOfAll($domains))
            ->reject(fn (Domain $required): bool => $this->runs([$required]));

        $names = self::namesOf($requirements->all());

        return trans_choice('core.pages.settings.domain_switch.on_line', $requirements->count(), ['names' => $names]);
    }

    /**
     * The notice after the switch is flipped from how it is now.
     */
    private function noticeOf(string $label, bool $isOn): string
    {
        if ($isOn) {
            return __('core.pages.settings.domain_switch.switched_off', ['label' => $label]);
        }

        return __('core.pages.settings.domain_switch.switched_on', ['label' => $label]);
    }

    /**
     * The words that name the commit of the journal a package was made for.
     */
    private static function madeForLineOf(string $commit): string
    {
        return __('core.pages.settings.domain_switch.made_for', ['commit' => $commit]);
    }

    /**
     * Whether none of the domains nor one they require is switched off, as stored now; a worker of the server runs the
     * domains it started with until it is reloaded.
     *
     * @param  list<Domain>  $domains
     * @return bool
     */
    private function runs(array $domains): bool
    {
        $switchedOff = once($this->switches->classes(...));
        $needed = [...$domains, ...$this->domains->requirementsOfAll($domains)];

        return ! array_any(
            $needed,
            static fn (Domain $required): bool => in_array($required::class, $switchedOff, true),
        );
    }

    /**
     * The names of the domains in alphabetical order, joined by commas.
     *
     * @param  array<int, Domain>  $domains
     * @return string
     */
    private static function namesOf(array $domains): string
    {
        $labels = array_map(static fn (Domain $domain): string => $domain->title(), $domains);

        sort($labels);

        return implode(', ', $labels);
    }
}
