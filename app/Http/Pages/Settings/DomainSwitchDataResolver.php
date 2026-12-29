<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\Contracts\SwitchOffNotice;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\PackageCommitReader;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\Updates\CommitFormatter;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DomainSwitchData;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DomainRequest;
use Override;

/**
 * The switch of the domain the address names, or of any domain: whether it is on, and which domains go off or come on
 * with it.
 *
 * @implements PageResolver<DomainSwitchData>
 */
final readonly class DomainSwitchDataResolver implements PageResolver
{
    public function __construct(
        private DomainRequest $request,
        private DomainRegistry $domains,
        private PackageCommitReader $commits,
        private Journal $journal,
    ) {}

    /**
     * The switch of the domain the address names.
     */
    #[Override]
    public function resolve(): DomainSwitchData
    {
        return $this->of($this->request->domain());
    }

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
        $lines = [];

        foreach ($notices as $notice) {
            $lines = [...$lines, ...$notice->lines()];
        }

        return $lines;
    }

    /**
     * The line under the switch: that a core domain is always on, or which domains switch with it. One of a package
     * adds what stays of it while it is off, and the commit of the journal it was made for.
     */
    private function lineOf(Domain $domain, bool $isOn): string
    {
        if (DomainFolder::isCore($domain)) {
            return __('core.pages.settings.domain_switch.always_on');
        }

        $line = $this->switchLineOf($domain, $isOn);

        if (! DomainFolder::isPackage($domain)) {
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
     * Whether the domain runs now.
     */
    private function runs(Domain $domain): bool
    {
        return $this->domains->runs($domain::class);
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
