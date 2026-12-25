<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Resolvers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SignIns\Data\SignInFormData;
use App\Engine\SignIns\SavedKeyReader;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Commands\CloseTunnel\CloseTunnelCommand;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Data\PublicAddressData;
use Domain\JournalLinks\Data\TunnelsData;
use Domain\JournalLinks\Data\TunnelServiceData;
use Domain\JournalLinks\Enums\AddressStatus;
use Domain\JournalLinks\Http\Support\AddressUseReader;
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
        private SavedKeyReader $savedKeys,
        private AddressUseReader $uses,
    ) {}

    /**
     * What the page shows now.
     */
    #[Override]
    public function resolve(): TunnelsData
    {
        $tunnels = JournalTunnel::query()->get()->toBase()->keyBy('provider');
        $used = Option::fromValue($tunnels->firstWhere('is_chosen', true));
        $status = AddressStatus::of($used, $this->own);

        return new TunnelsData(
            $this->addressOf($used, $status),
            $this->servicesOf($tunnels, $used),
            $this->uses->usesOf($status),
        );
    }

    /**
     * The address, its state and what can be done about it.
     *
     * @param  Option<JournalTunnel>  $used
     * @param  AddressStatus  $status
     * @return PublicAddressData
     */
    private function addressOf(Option $used, AddressStatus $status): PublicAddressData
    {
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

        return PublicAddressData::from([
            'state' => $status->label(),
            'tone' => $status->tone(),
            'note' => $used->map($this->noteOf(...))->getOrElse(__('journal-links.tunnels.no_service')),
            'since' => $used->flatMap(static fn (JournalTunnel $tunnel): Option => $tunnel->changed_at)
                ->filter(static fn (): bool => $isWorking),
            'address' => $used->flatMap(static fn (JournalTunnel $tunnel): Option => $tunnel->address),
            'isWorking' => $isWorking,
            'needsSignIn' => $status->is(AddressStatus::NeedsUser),
            'close' => self::closingFrom($status),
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
            $tunnel->needsUser() => Option::fromValue(__('journal-links.tunnel.refused', ['service' => $service])),
            $tunnel->isStopped() => Option::fromValue(__('journal-links.tunnels.not_reached')),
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
            return new Some(self::opening($tunnel, 'try_again'));
        }

        $canTurnOn = $status->is(AddressStatus::Off) && $tunnel->isSignedIn();

        return Option::when($canTurnOn, self::opening($tunnel, 'turn_on'));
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
     * Opens the tunnel in place of any other.
     */
    private static function opening(JournalTunnel $tunnel, string $words): PageActionData
    {
        $open = ReaderActionAddress::withoutRecord(ChooseTunnelCommand::class, [
            'provider' => $tunnel->provider,
            ...ReaderActionAddress::QUIET,
        ]);

        return PageActionData::post(__("journal-links.tunnels.{$words}"), $open);
    }

    /**
     * The services in the order they are offered; none for a journal with a public address of its own.
     *
     * @param  Collection<string, JournalTunnel>  $tunnels
     * @param  Option<JournalTunnel>  $used
     * @return list<TunnelServiceData>
     */
    private function servicesOf(Collection $tunnels, Option $used): array
    {
        if ($this->isOwnAddressUsed($used)) {
            return [];
        }

        return array_map(
            fn (Tunnel $service): TunnelServiceData => $this->serviceOf(
                $service,
                Option::fromValue($tunnels->get($service->key())),
            ),
            $this->services->all(),
        );
    }

    /**
     * The service with the tunnel it has here.
     *
     * @param  Tunnel  $service
     * @param  Option<JournalTunnel>  $tunnel  none while it was never used
     * @return TunnelServiceData
     */
    private function serviceOf(Tunnel $service, Option $tunnel): TunnelServiceData
    {
        $signedIn = $tunnel->filter(static fn (JournalTunnel $known): bool => $known->isSignedIn());
        $used = $signedIn->filter(static fn (JournalTunnel $known): bool => $known->is_chosen);
        $storeHref = route('journal-tunnels.sign-in', $service->key());

        return TunnelServiceData::from([
            'key' => $service->key(),
            'name' => $service->name(),
            'line' => $signedIn->map(static fn (JournalTunnel $known): string => self::whoseIs($known, $service))
                ->getOrCall($service->line(...)),
            'isUsed' => $used->isDefined(),
            'isOpen' => $used->filter(static fn (JournalTunnel $known): bool => $known->is_turned_on)->isDefined(),
            'canSignIn' => $signedIn->filter(static fn (JournalTunnel $known): bool => ! $known->needsUser())->isEmpty(),
            'use' => $signedIn->filter(static fn (JournalTunnel $known): bool => ! $known->is_chosen)
                ->map(static fn (JournalTunnel $known): PageActionData => self::opening($known, 'use')),
            'form' => SignInFormData::of($service, $storeHref, $this->savedKeys->picker()),
        ]);
    }

    /**
     * The user name with the server, or that somebody signed in and what that gives.
     */
    private static function whoseIs(JournalTunnel $tunnel, Tunnel $service): string
    {
        $parts = [...$tunnel->username, ...$tunnel->server];

        if ($parts === []) {
            $parts = [__('journal-links.tunnel.signed_in'), $service->line()];
        }

        return implode(' · ', $parts);
    }
}
