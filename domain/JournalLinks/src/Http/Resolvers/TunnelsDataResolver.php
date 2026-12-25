<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Resolvers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\JournalLinks\Commands\CloseTunnel\CloseTunnelCommand;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Data\PublicAddressData;
use Domain\JournalLinks\Data\TunnelsData;
use Domain\JournalLinks\Data\TunnelServiceData;
use Domain\JournalLinks\Dto\AddressedChats;
use Domain\JournalLinks\Enums\AddressStatus;
use Domain\JournalLinks\Http\Support\AddressedChatReader;
use Domain\JournalLinks\Http\Support\AddressQuestions;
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
        private AddressQuestions $questions,
    ) {}

    /**
     * What the page shows now.
     */
    #[Override]
    public function resolve(): TunnelsData
    {
        $tunnels = JournalTunnel::query()->get()->toBase()->keyBy('provider');
        $chosen = Option::fromValue($tunnels->firstWhere('is_chosen', true));
        $used = $chosen->filter(static fn (JournalTunnel $tunnel): bool => (
            $tunnel->isSignedIn() && $tunnel->is_service_on
        ));

        $status = AddressStatus::of($used, $this->own);
        $chats = $this->chats->read();
        $needsNone = $this->isOwnAddressUsed($used);
        $services = $needsNone ? [] : $this->servicesOf($tunnels, $chosen, $chats);

        return new TunnelsData(
            $this->addressOf($used, $status, $chats, $needsNone || $services !== []),
            $services,
            $this->uses->usesOf($chats, $status),
            $needsNone || $services !== [] ? [] : $this->offers(),
        );
    }

    /**
     * Turning each service on, for a journal where none is.
     *
     * @return list<PageActionData>
     */
    private function offers(): array
    {
        return array_map(static function (Tunnel $service): PageActionData {
            $label = __('journal-links.tunnels.turn_on_service', ['service' => $service->name()]);

            return TunnelIntegrationReader::switching($service, true, $label);
        }, $this->services->all());
    }

    /**
     * The address, its state and what can be done about it.
     *
     * @param  Option<JournalTunnel>  $used
     * @param  AddressStatus  $status
     * @param  AddressedChats  $chats
     * @param  bool  $hasService  whether a service can give one, or none is needed
     * @return PublicAddressData
     */
    private function addressOf(
        Option $used,
        AddressStatus $status,
        AddressedChats $chats,
        bool $hasService,
    ): PublicAddressData {
        if ($this->isOwnAddressUsed($used)) {
            return PublicAddressData::from([
                'state' => $status->label(),
                'tone' => $status->tone(),
                'note' => __('journal-links.tunnels.this_server'),
                'address' => $this->own->written(),
                'isWorking' => true,
                'needsSignIn' => false,
            ]);
        }

        $isWorking = $status->is(AddressStatus::On);
        $noService = __('journal-links.tunnels.'.($hasService ? 'no_service' : 'none_on'));

        return PublicAddressData::from([
            'state' => $status->label(),
            'tone' => $status->tone(),
            'note' => $used->map($this->noteOf(...))->getOrElse($noService),
            'since' => $used->flatMap(static fn (JournalTunnel $tunnel): Option => $tunnel->changed_at)
                ->filter(static fn (): bool => $isWorking),
            'address' => $used->flatMap(static fn (JournalTunnel $tunnel): Option => $tunnel->address),
            'isWorking' => $isWorking,
            'needsSignIn' => $status->is(AddressStatus::NeedsUser),
            'close' => self::closingFrom($status),
            'closeQuestion' => $this->questions->turningOff($chats)->filter(static fn (): bool => $isWorking),
            'open' => $used->flatMap(static fn (JournalTunnel $tunnel): Option => self::openingFrom($status, $tunnel)),
        ]);
    }

    /**
     * Whether the journal is reached at an address of its own, with no tunnel before it.
     *
     * @param  Option<JournalTunnel>  $used
     * @return bool
     */
    private function isOwnAddressUsed(Option $used): bool
    {
        $isThroughTunnel = $used->filter(static fn (JournalTunnel $tunnel): bool => $tunnel->is_turned_on)->isDefined();

        return $this->own->isPublic() && ! $isThroughTunnel;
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
     * The services in the order they are offered.
     *
     * @param  Collection<string, JournalTunnel>  $tunnels
     * @param  Option<JournalTunnel>  $chosen
     * @param  AddressedChats  $chats
     * @return list<TunnelServiceData>
     */
    private function servicesOf(Collection $tunnels, Option $chosen, AddressedChats $chats): array
    {
        return array_map(
            fn (Tunnel $service): TunnelServiceData => $this->offers->read(
                $service,
                Option::fromValue($tunnels->get($service->key())),
                $chosen,
                $chats,
            ),
            array_values(array_filter(
                $this->services->all(),
                static fn (Tunnel $service): bool => $tunnels->get($service->key())->is_service_on ?? true,
            )),
        );
    }
}
