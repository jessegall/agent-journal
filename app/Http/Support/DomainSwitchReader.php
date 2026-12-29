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
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\ExtensionList;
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
     * The domain's switch under its name, with the line that fits how it is now.
     */
    public function of(Domain $domain): DomainSwitchData
    {
        $isOn = $this->runs($domain);

        $values = [
            'domain' => DomainRegistry::keyOf($domain),
            'isOn' => (int) ! $isOn,
            'notice' => $this->noticeOf($domain, $isOn),
        ];

        $href = ReaderActionAddress::withoutRecord(UpdateDomainSwitchCommand::class, $values);

        return DomainSwitchData::from([
            'label' => $domain->title(),
            'isCore' => DomainFolder::isCore($domain),
            'isOn' => $isOn,
            'line' => $this->lineOf($domain, $isOn),
            'stoppingLines' => $this->stoppingLinesOf($domain, $isOn),
            'confirmTitle' => __('core.pages.settings.domain_switch.confirm_title', ['label' => $domain->title()]),
            'confirmLabel' => __('core.pages.settings.domain_switch.confirm_label'),
            'cancelLabel' => __('core.frontend.words.cancel'),
            'action' => PageActionData::post($domain->title(), $href),
        ]);
    }

    /**
     * What stops for good when the domain and the running domains that go off with it are switched off; none for one
     * that is off or always on.
     *
     * @param  Domain  $domain
     * @param  bool  $isOn
     * @return list<string>
     */
    private function stoppingLinesOf(Domain $domain, bool $isOn): array
    {
        if (! $isOn || DomainFolder::isCore($domain)) {
            return [];
        }

        $dependants = array_filter($this->domains->dependantsOf($domain), $this->runs(...));
        $affected = array_map(get_class(...), [$domain, ...array_values($dependants)]);
        $notices = $this->journal->extensions()->implementing(SwitchOffNotice::class)->ownedBy($affected)->make();
        $lines = $this->extensionLinesOf($domain);

        foreach ($notices as $notice) {
            $lines = [...$lines, ...$notice->lines()];
        }

        return $lines;
    }

    /**
     * What stops while an installed extension is off; none for any other domain.
     *
     * @param  Domain  $domain
     * @return list<string>
     */
    private function extensionLinesOf(Domain $domain): array
    {
        if ($this->isInstalledExtension($domain)) {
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
            static fn (InstalledExtension $entry): bool => $entry->domain === $domain::class,
        );
    }

    /**
     * The line under the switch: that a core domain is always on, or which domains switch with it. One of a package
     * built in by hand adds what stays of it while it is off, and the commit of the journal it was made for.
     */
    private function lineOf(Domain $domain, bool $isOn): string
    {
        if (DomainFolder::isCore($domain)) {
            return __('core.pages.settings.domain_switch.always_on');
        }

        $line = $this->switchLineOf($domain, $isOn);

        if (! DomainFolder::isPackage($domain) || $this->isInstalledExtension($domain)) {
            return $line;
        }

        $madeFor = $this->commits->commitOf($domain)
            ->map(CommitFormatter::shortOf(...))
            ->map(self::madeForLineOf(...))
            ->getOrElse('');

        return trim($line.' '.__('core.pages.settings.domain_switch.package_line').' '.$madeFor);
    }

    /**
     * The domains that go off with one that is on, or those that come on with one that is off.
     */
    private function switchLineOf(Domain $domain, bool $isOn): string
    {
        if ($isOn) {
            return $this->offLineOf($domain);
        }

        return $this->onLineOf($domain);
    }

    /**
     * The domains that run and go off with the domain when it is switched off.
     */
    private function offLineOf(Domain $domain): string
    {
        $dependants = collect($this->domains->dependantsOf($domain))->filter($this->runs(...));
        $names = self::namesOf($dependants->all());

        return trans_choice('core.pages.settings.domain_switch.off_line', $dependants->count(), ['names' => $names]);
    }

    /**
     * The domains that are off and come on with the domain when it is switched on.
     */
    private function onLineOf(Domain $domain): string
    {
        $requirements = collect($this->domains->requirementsOf($domain))->reject($this->runs(...));
        $names = self::namesOf($requirements->all());

        return trans_choice('core.pages.settings.domain_switch.on_line', $requirements->count(), ['names' => $names]);
    }

    /**
     * The notice after the switch is flipped from how it is now.
     */
    private function noticeOf(Domain $domain, bool $isOn): string
    {
        if ($isOn) {
            return __('core.pages.settings.domain_switch.switched_off', ['label' => $domain->title()]);
        }

        return __('core.pages.settings.domain_switch.switched_on', ['label' => $domain->title()]);
    }

    /**
     * The words that name the commit of the journal a package was made for.
     */
    private static function madeForLineOf(string $commit): string
    {
        return __('core.pages.settings.domain_switch.made_for', ['commit' => $commit]);
    }

    /**
     * Whether neither the domain nor one it requires is switched off, as stored now; a worker of the server runs the
     * domains it started with until it is reloaded.
     */
    private function runs(Domain $domain): bool
    {
        $switchedOff = once($this->switches->classes(...));
        $needed = [$domain, ...$this->domains->requirementsOf($domain)];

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
