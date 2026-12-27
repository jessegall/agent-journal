<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\SignIns\Data\SignInFormData;
use App\Engine\SignIns\SavedKeyReader;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Data\AddressQuestionData;
use Domain\JournalLinks\Data\TunnelServiceData;
use Domain\JournalLinks\Dto\AddressUsage;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tunnels\Tunler;

/**
 * Reads a service that can lead an address here, with whose sign-in it has and what has to be confirmed before it is used.
 */
final readonly class TunnelServiceReader
{
    public function __construct(
        private SavedKeyReader $savedKeys,
        private AddressQuestionReader $questions,
        private MachineSignInReader $machine,
    ) {}

    /**
     * The service with the tunnel it has here.
     *
     * @param  Tunnel  $service
     * @param  AddressUsage  $chats
     * @param  Option<JournalTunnel>  $tunnel  none while it was never used
     * @param  Option<JournalTunnel>  $chosen
     * @return TunnelServiceData
     */
    public function read(
        Tunnel $service,
        AddressUsage $chats,
        Option $tunnel = new None(),
        Option $chosen = new None(),
    ): TunnelServiceData {
        $signedIn = $tunnel->filter(static fn (JournalTunnel $known): bool => $known->isSignedIn());
        $used = $signedIn->filter(static fn (JournalTunnel $known): bool => $known->is_chosen);
        $storeHref = route('journal-tunnels.sign-in', $service->key());

        return TunnelServiceData::from([
            'key' => $service->key(),
            'name' => $service->name(),
            'icon' => $service->icon(),
            'line' => $signedIn->map(self::ownerLineOf(?, $service))
                ->getOrCall($service->line(...)),
            'isUsed' => $used->isDefined(),
            'isOpen' => $used->filter(static fn (JournalTunnel $known): bool => $known->is_turned_on)->isDefined(),
            'canSignIn' => $signedIn
                ->filterNot(static fn (JournalTunnel $known): bool => $known->needsUser())
                ->isEmpty(),
            'use' => $signedIn->filterNot(static fn (JournalTunnel $known): bool => $known->is_chosen)
                ->map(self::opening(?, 'use')),
            'form' => SignInFormData::of($service, $storeHref, $this->savedKeys->picker()),
            'signedInAs' => $used->map(self::filledInFor(...))->getOrElse([]),
            'found' => $this->machine->found($service),
            'machineLine' => $this->machine->line($service, $tunnel),
            'signedInAt' => $signedIn->flatMap(static fn (JournalTunnel $known): Option => $known->signed_in_at),
            'question' => $this->questionOf($service, $chats, $tunnel, $chosen),
            'warning' => self::warningOf($chats, $tunnel),
        ]);
    }

    /**
     * What is confirmed before the journal goes to the service, or before another account signs in to the one in use;
     * none for a sign-in that leaves the journal where it is.
     *
     * @param  Tunnel  $service
     * @param  AddressUsage  $chats
     * @param  Option<JournalTunnel>  $tunnel
     * @param  Option<JournalTunnel>  $chosen
     * @return Option<AddressQuestionData>
     */
    private function questionOf(
        Tunnel $service,
        AddressUsage $chats,
        Option $tunnel = new None(),
        Option $chosen = new None(),
    ): Option {
        $isReady = $tunnel->filter(static fn (JournalTunnel $known): bool => $known->isSignedIn())->isDefined();

        foreach ($chosen as $current) {
            if ($current->provider !== $service->key()) {
                $question = $this->questions->switching($chats, $current, $service, $tunnel);

                return $question->filter(static fn (): bool => $isReady || ! $current->isSignedIn());
            }

            return $this->questions->changingAccount($chats, $current)->filter($current->isSignedIn(...));
        }

        return new None();
    }

    /**
     * What another account at the service the journal uses ends; none while that is nothing.
     *
     * @param  AddressUsage  $chats
     * @param  Option<JournalTunnel>  $tunnel
     * @return Option<string>
     */
    private static function warningOf(AddressUsage $chats, Option $tunnel = new None()): Option
    {
        return $tunnel
            ->filter(static fn (JournalTunnel $known): bool => $known->is_chosen && $known->hasAddress())
            ->filter(static fn (): bool => $chats->hostedCount > 0)
            ->map(static fn (): string => trans_choice('journal-links.tunnels.question.warning', $chats->hostedCount));
    }

    /**
     * What was filled in to sign in, by the name of its field.
     *
     * @param  JournalTunnel  $tunnel
     * @return array<string, string>
     */
    private static function filledInFor(JournalTunnel $tunnel): array
    {
        $filled = [];

        foreach ($tunnel->username as $username) {
            $filled[Tunler::USERNAME] = $username;
        }

        foreach ($tunnel->server as $server) {
            $filled[Tunler::SERVER] = $server;
        }

        return $filled;
    }

    /**
     * The user name with the server, or that somebody signed in and what that gives.
     */
    private static function ownerLineOf(JournalTunnel $tunnel, Tunnel $service): string
    {
        $parts = [...$tunnel->username, ...$tunnel->server];

        if ($parts === []) {
            $parts = [__('journal-links.tunnel.signed_in'), $service->line()];
        }

        return implode(' · ', $parts);
    }

    /**
     * Opens the tunnel in place of any other.
     */
    public static function opening(JournalTunnel $tunnel, string $words): PageActionData
    {
        $open = ReaderActionAddress::withoutRecord(ChooseTunnelCommand::class, [
            'provider' => $tunnel->provider,
            ...ReaderActionAddress::QUIET,
        ]);

        return PageActionData::post(__("journal-links.tunnels.{$words}"), $open);
    }
}
