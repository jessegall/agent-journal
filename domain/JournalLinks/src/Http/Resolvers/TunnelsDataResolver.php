<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Resolvers;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\ListedServicePlace;
use App\Http\Pages\Contracts\PageResolver;
use Domain\JournalLinks\Commands\CloseTunnel\CloseTunnelCommand;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Data\PublicAddressData;
use Domain\JournalLinks\Data\TunnelsData;
use Domain\JournalLinks\Data\TunnelServiceData;
use Domain\JournalLinks\Dto\AddressUsage;
use Domain\JournalLinks\Enums\AddressStatus;
use Domain\JournalLinks\Http\Support\AddressedChatReader;
use Domain\JournalLinks\Http\Support\AddressQuestionReader;
use Domain\JournalLinks\Http\Support\AddressUseReader;
use Domain\JournalLinks\Http\Support\TunnelIntegrationReader;
use Domain\JournalLinks\Http\Support\TunnelServiceReader;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\PublicAddress;
use Domain\JournalLinks\Tunnels\TunnelFinder;
use Illuminate\Support\Collection;
use Override;

/**
 * Reads the public address of the journal with the services that can give it one, and what uses it.
 *
 * @implements PageResolver<TunnelsData>
 */
final readonly class TunnelsDataResolver implements PageResolver
{
    public function __construct(
        private PublicAddress $own,
        private TunnelFinder $services,
        private TunnelServiceReader $offers,
        private AddressUseReader $uses,
        private AddressedChatReader $chats,
        private AddressQuestionReader $questions,
        private Journal $journal,
    ) {}

    /**
     * What the page shows now.
     */
    #[Override]
    public function resolve(): TunnelsData
    {
        $tunnels = JournalTunnel::byProvider();
        $chosen = Option::fromValue($tunnels->firstWhere('is_chosen', true));

        $used = $chosen->filter(static fn (JournalTunnel $tunnel): bool => (
            $tunnel->isSignedIn() && $tunnel->is_service_on
        ));

        $status = AddressStatus::of($this->own, $used);
        $chats = $this->chats->read();

        // Beside a domain of its own a tunnel is only shown while it is turned on, so it can be turned off.
        $isTunnelOn = $used->filter(static fn (JournalTunnel $tunnel): bool => $tunnel->is_turned_on)->isDefined();

        if ($this->own->isPublic()) {
            return TunnelsData::from([
                'address' => $this->ownAddress($status, $isTunnelOn),
                'services' => $this->servicesWhenOn($isTunnelOn, $tunnels, $chats, $chosen),
                'uses' => $this->uses->usesOf($chats, $status),
            ]);
        }

        $services = $this->servicesOf($tunnels, $chats, $chosen);
        $noteKey = $services === [] ? 'none_on' : 'no_service';

        return TunnelsData::from([
            'address' => $this->addressOf($status, $chats, __("journal-links.tunnels.{$noteKey}"), $used),
            'services' => $services,
            'uses' => $this->uses->usesOf($chats, $status),
            'offers' => $services === [] ? $this->offers() : [],
            'disabled' => $this->disabledOf($services, $tunnels),
        ]);
    }

    /**
     * Turning each service on, for a journal where none is.
     *
     * @return list<PageActionData>
     */
    private function offers(): array
    {
        return array_map(self::offerOf(...), $this->services->all());
    }

    /**
     * Turning the service on, under its name.
     */
    private static function offerOf(Tunnel $service): PageActionData
    {
        $label = __('journal-links.tunnels.turn_on_service', ['service' => $service->name()]);

        return TunnelIntegrationReader::switching($service, true, $label);
    }

    /**
     * The address of the journal itself, which needs no tunnel.
     */
    private function ownAddress(AddressStatus $status, bool $isTunnelOn): PublicAddressData
    {
        return PublicAddressData::from([
            'state' => $status->label(),
            'tone' => $status->tone(),
            'note' => __('journal-links.tunnels.this_server'),
            'address' => $this->own->written(),
            'isWorking' => true,
            'close' => Option::when($isTunnelOn, self::turningOff(__('journal-links.tunnels.turn_off'))),
        ]);
    }

    /**
     * The address of the tunnel, its state and what can be done about it.
     *
     * @param  AddressStatus  $status
     * @param  AddressUsage  $chats
     * @param  string  $noteWithout  what stands there while no tunnel is used
     * @param  Option<JournalTunnel>  $used
     * @return PublicAddressData
     */
    private function addressOf(
        AddressStatus $status,
        AddressUsage $chats,
        string $noteWithout,
        Option $used = new None(),
    ): PublicAddressData {
        $isWorking = $status->is(AddressStatus::On);

        return PublicAddressData::from([
            'state' => $status->label(),
            'tone' => $status->tone(),
            'note' => $used->map($this->noteOf(...))->getOrElse($noteWithout),
            'since' => $used->flatMap(static fn (JournalTunnel $tunnel): Option => $tunnel->changed_at)
                ->filter(static fn (): bool => $isWorking),
            'address' => $used->flatMap(static fn (JournalTunnel $tunnel): Option => $tunnel->address),
            'isWorking' => $isWorking,
            'needsSignIn' => $status->is(AddressStatus::NeedsUser),
            'close' => self::closingFrom($status),
            'closeQuestion' => $this->questions->turningOff($chats)->filter(static fn (): bool => $isWorking),
            'open' => $used->flatMap(self::openingFrom($status, ?)),
        ]);
    }

    /**
     * Through which service the address goes, and why it does not work or may change.
     */
    private function noteOf(JournalTunnel $tunnel): string
    {
        $service = $this->services->find($tunnel->provider)
            ->map(static fn (Tunnel $service): string => $service->name())
            ->getOrElse($tunnel->provider);

        $reason = match (true) {
            ! $tunnel->is_turned_on => new None(),
            $tunnel->needsUser(), $tunnel->fault->isDefined() => new Some($tunnel->reasonClosed($service)),
            $tunnel->isOpen() && $tunnel->isAddressTemporary() => Option::fromValue(
                __('journal-links.tunnels.address_changes'),
            ),
            default => new None(),
        };

        return implode(' · ', [$service, ...$reason]);
    }

    /**
     * Turning the tunnel off, or stopping it from starting; none while it is off.
     *
     * @param  AddressStatus  $status
     * @return Option<PageActionData>
     */
    private static function closingFrom(AddressStatus $status): Option
    {
        if ($status->is(AddressStatus::Off)) {
            return new None();
        }

        $isStarting = $status->is(AddressStatus::Starting);

        $words = $isStarting ? 'core.frontend.words.cancel' : 'journal-links.tunnels.turn_off';

        return new Some(self::turningOff(__($words)));
    }

    /**
     * Turning the tunnel on, or trying it again; none while it is open, starts or waits for a sign-in.
     *
     * @param  AddressStatus  $status
     * @param  JournalTunnel  $tunnel
     * @return Option<PageActionData>
     */
    private static function openingFrom(AddressStatus $status, JournalTunnel $tunnel): Option
    {
        if ($status->is(AddressStatus::Failed)) {
            return new Some(TunnelServiceReader::opening($tunnel, 'try_again'));
        }

        $canTurnOn = $status->is(AddressStatus::Off) && $tunnel->isSignedIn();

        return Option::when($canTurnOn, TunnelServiceReader::opening($tunnel, 'turn_on'));
    }

    /**
     * Closes the tunnel, under the words.
     */
    private static function turningOff(string $label): PageActionData
    {
        $close = ReaderActionAddress::withoutRecord(CloseTunnelCommand::class, ReaderActionAddress::QUIET);

        return PageActionData::post($label, $close);
    }

    /**
     * The services that are on, in the order they are offered.
     *
     * @param  Collection<string, JournalTunnel>  $tunnels
     * @param  AddressUsage  $chats
     * @param  Option<JournalTunnel>  $chosen
     * @return list<TunnelServiceData>
     */
    private function servicesOf(Collection $tunnels, AddressUsage $chats, Option $chosen = new None()): array
    {
        $shown = [];

        foreach ($this->servicesOn($tunnels) as $service) {
            $tunnel = Option::fromValue($tunnels->get($service->key()));

            $shown[] = $this->offers->read($service, $chats, $tunnel, $chosen);
        }

        return $shown;
    }

    /**
     * A link to each service that is off, among the integrations; none while nothing lists them.
     *
     * @param  Collection<string, JournalTunnel>  $tunnels
     * @return list<PageActionData>
     */
    private function disabled(Collection $tunnels): array
    {
        $offKeys = $tunnels->where('is_service_on', false)->keys()->all();

        $off = array_filter(
            $this->services->all(),
            static fn (Tunnel $service): bool => in_array($service->key(), $offKeys, true),
        );

        $links = [];

        foreach ($this->journal->extensions()->implementing(ListedServicePlace::class)->make() as $place) {
            foreach ($off as $service) {
                $label = __('journal-links.tunnels.off_service', ['service' => $service->name()]);

                $links[] = PageActionData::visit($label, $place->pageOf($service->key()));
            }
        }

        return $links;
    }

    /**
     * The services nobody turned off.
     *
     * @param  Collection<string, JournalTunnel>  $tunnels
     * @return list<Tunnel>
     */
    private function servicesOn(Collection $tunnels): array
    {
        $off = $tunnels->where('is_service_on', false)->keys()->all();

        $on = array_filter(
            $this->services->all(),
            static fn (Tunnel $service): bool => ! in_array($service->key(), $off, true),
        );

        return array_values($on);
    }

    /**
     * The services, when the tunnel is on.
     *
     * @param  bool  $isTunnelOn
     * @param  Collection<array-key, mixed>  $tunnels
     * @param  AddressUsage  $chats
     * @param  Option<mixed>  $chosen
     * @return list<TunnelServiceData>
     */
    private function servicesWhenOn(
        bool $isTunnelOn,
        Collection $tunnels,
        AddressUsage $chats,
        Option $chosen = new None(),
    ): array
    {
        if (! $isTunnelOn) {
            return [];
        }

        return $this->servicesOf($tunnels, $chats, $chosen);
    }

    /**
     * What is switched off, when there are services.
     *
     * @param  list<mixed>  $services
     * @param  Collection<array-key, mixed>  $tunnels
     * @return list<PageActionData>
     */
    private function disabledOf(array $services, Collection $tunnels): array
    {
        if ($services === []) {
            return [];
        }

        return $this->disabled($tunnels);
    }
}
