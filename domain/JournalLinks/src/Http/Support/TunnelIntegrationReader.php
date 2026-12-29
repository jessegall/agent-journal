<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use Domain\JournalLinks\Commands\SignOutOfTunnel\SignOutOfTunnelCommand;
use Domain\JournalLinks\Commands\SwitchTunnelService\SwitchTunnelServiceCommand;
use Domain\JournalLinks\Contracts\IdleAccountEnder;
use Domain\JournalLinks\Contracts\SignInEnder;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Data\TunnelIntegrationData;
use Domain\JournalLinks\Enums\TunnelServiceStatus;
use Domain\JournalLinks\Http\Settings\TunnelsSection;
use Domain\JournalLinks\Models\JournalTunnel;
use Illuminate\Support\Carbon;

/**
 * Reads a service of tunnels for its page among the integrations.
 */
final readonly class TunnelIntegrationReader
{
    public function __construct(
        private TunnelServiceReader $services,
        private AddressedChatReader $chats,
        private AddressQuestionReader $questions,
        private ActorNameReader $names,
    ) {}

    /**
     * The service with its sign-in and what can be done with it.
     */
    public function read(Tunnel $service): TunnelIntegrationData
    {
        $tunnels = JournalTunnel::query()->get()->toBase()->keyBy('provider');
        $tunnel = Option::fromValue($tunnels->get($service->key()));
        $signedIn = $tunnel->filter(static fn (JournalTunnel $known): bool => $known->isSignedIn());
        $working = $tunnel->filter(static fn (JournalTunnel $known): bool => $known->isOpen());
        $chosen = Option::fromValue($tunnels->firstWhere('is_chosen', true));

        $chats = $this->chats->read();
        $status = TunnelServiceStatus::of($tunnel);
        $isOn = $status->isNot(TunnelServiceStatus::Off);
        $switchKey = $isOn ? 'turn_off' : 'turn_on';
        $switch = self::switching($service, ! $isOn, __("journal-links.service.{$switchKey}"));

        return TunnelIntegrationData::from([
            'service' => $this->services->read($service, $chats, $tunnel, $chosen),
            'isOn' => $isOn,
            'switch' => $switch,
            'offQuestion' => $working->flatMap(fn (): Option => $this->questions->switchingOff($chats, $service)),
            'state' => $status->label(),
            'tone' => $status->tone(),
            'isSignedIn' => $signedIn->isDefined(),
            'username' => $signedIn->flatMap(static fn (JournalTunnel $known): Option => $known->username),
            'server' => $signedIn->flatMap(static fn (JournalTunnel $known): Option => $known->server),
            'signedInAt' => $signedIn->flatMap(static fn (JournalTunnel $known): Option => $known->signed_in_at),
            'signedInBy' => $signedIn
                ->flatMap(static fn (JournalTunnel $known): Option => $known->signer_actor_id)
                ->map($this->names->nameOrGone(...)),
            'signedInFrom' => $signedIn
                ->filter(static fn (JournalTunnel $known): bool => $known->isFromMachine())
                ->map(static fn (): string => __('journal-links.machine.from')),
            'keptUntil' => $signedIn->flatMap(
                self::keptUntil($service, ?),
            ),
            'signOut' => $signedIn->map(static fn (): PageActionData => self::signingOut($service)),
            'signOutQuestion' => $working->flatMap(fn (): Option => $this->questions->signingOut($chats, $service)),
            'signOutNote' => $signedIn
                ->map(self::noteOnSigningOut($service, ?)),
            'tunnelsHref' => route(TunnelsSection::ROUTE),
        ]);
    }

    /**
     * Turns the service on or off, under the words.
     */
    public static function switching(Tunnel $service, bool $isOn, string $label): PageActionData
    {
        $address = ReaderActionAddress::withoutRecord(SwitchTunnelServiceCommand::class, [
            'provider' => $service->key(),
            'isOn' => (int) $isOn,
            ...ReaderActionAddress::QUIET,
        ]);

        return PageActionData::post($label, $address);
    }

    /**
     * Signs out of the service.
     */
    private static function signingOut(Tunnel $service): PageActionData
    {
        $address = ReaderActionAddress::withoutRecord(SignOutOfTunnelCommand::class, [
            'provider' => $service->key(),
            ...ReaderActionAddress::QUIET,
        ]);

        return PageActionData::post(__('journal-links.service.sign_out'), $address);
    }

    /**
     * Whether signing out ends the key at the service, or only here.
     */
    private static function noteOnSigningOut(Tunnel $service, JournalTunnel $tunnel): string
    {
        $endsThere = $service instanceof SignInEnder && ! $tunnel->is_key_shared;

        $words = $endsThere ? 'journal-links.service.ends_there' : 'journal-links.service.ends_here';

        $note = __($words, ['service' => $service->name()]);

        if ($tunnel->isFromMachine()) {
            return implode(' · ', [__('journal-links.machine.shared'), $note]);
        }

        return $note;
    }

    /**
     * Until when the service keeps the account of a tunnel that is closed; none while it is open, or for a service that
     * keeps every account.
     *
     * @param  Tunnel  $service
     * @param  JournalTunnel  $tunnel
     * @return Option<string>
     */
    private static function keptUntil(Tunnel $service, JournalTunnel $tunnel): Option
    {
        if (! $service instanceof IdleAccountEnder || $tunnel->isOpen()) {
            return new None();
        }

        $days = $service->idleDays();

        return $tunnel->closed_at->map(static fn (string $at): string => Carbon::parse($at)->addDays($days)->toJSON());
    }
}
