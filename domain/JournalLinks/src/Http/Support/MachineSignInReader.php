<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\SignIns\Dto\FoundSignIn;
use App\Engine\SignIns\FoundSignInReader;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use Domain\JournalLinks\Commands\CancelTunnelLine\CancelTunnelLineCommand;
use Domain\JournalLinks\Commands\CreateTunnelLine\CreateTunnelLineCommand;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Data\FoundSignInData;
use Domain\JournalLinks\Data\MachineLineData;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tunnels\Tunler;

/**
 * Reads the sign-ins on the machine of the user that a service of tunnels can take over, and the line that does it.
 */
final readonly class MachineSignInReader
{
    public function __construct(private FoundSignInReader $found) {}

    /**
     * What was found of the service.
     *
     * @param  Tunnel  $service
     * @return list<FoundSignInData>
     */
    public function found(Tunnel $service): array
    {
        return array_map(self::offered($service, ?), $this->found->read($service));
    }

    /**
     * The line that is waited for; none while no machine is.
     *
     * @param  Tunnel  $service
     * @param  Option<JournalTunnel>  $tunnel
     * @return Option<MachineLineData>
     */
    public function line(Tunnel $service, Option $tunnel = new None()): Option
    {
        foreach ($tunnel as $waiting) {
            return $waiting->oneTimeCode()->map($this->lineOf($service, $waiting, ?));
        }

        return new None();
    }

    /**
     * The line with the code, and the question of the terminal for the sign-in it takes over.
     */
    private function lineOf(Tunnel $service, JournalTunnel $waiting, string $code): MachineLineData
    {
        $address = route('journal-tunnels.line', $code);

        $cancel = ReaderActionAddress::withoutRecord(CancelTunnelLineCommand::class, [
            'provider' => $service->key(),
            ...ReaderActionAddress::QUIET,
        ]);

        return MachineLineData::from([
            'command' => JournalTunnel::scriptCommand($address),
            'question' => $this->questionFor($service, $waiting),
            'expiresAt' => $waiting->code_expires_at,
            'cancel' => PageActionData::post(__('journal-links.machine.cancel'), $cancel),
        ]);
    }

    /**
     * The question for the sign-in that was chosen, with its user name where the program keeps one.
     */
    private function questionFor(Tunnel $service, JournalTunnel $waiting): string
    {
        $chosen = array_find(
            $this->found->read($service),
            static fn (FoundSignIn $found): bool => $found->number === $waiting->machine_number,
        );

        foreach (Option::fromValue($chosen) as $found) {
            foreach ($found->username as $username) {
                return __('core.sign_in.line.use_account', [
                    'service' => $service->name(),
                    'username' => $username,
                ]);
            }
        }

        return __('core.sign_in.line.use_key', ['service' => $service->name()]);
    }

    /**
     * The sign-in as it is offered.
     */
    private static function offered(Tunnel $service, FoundSignIn $found): FoundSignInData
    {
        $use = ReaderActionAddress::withoutRecord(CreateTunnelLineCommand::class, [
            'provider' => $service->key(),
            'number' => $found->number,
            ...ReaderActionAddress::QUIET,
        ]);

        return FoundSignInData::from([
            'line' => self::ownerLineOf($service, $found),
            'answers' => self::filledInBy($found),
            'use' => PageActionData::post(__('journal-links.machine.use'), $use),
        ]);
    }

    /**
     * The user name with the server, or that it is a key of the service.
     */
    private static function ownerLineOf(Tunnel $service, FoundSignIn $found): string
    {
        $parts = [...$found->username, ...$found->server];

        if ($parts === []) {
            return __('journal-links.machine.key', ['service' => $service->name()]);
        }

        return implode(' · ', $parts);
    }

    /**
     * What the sign-in fills in, by the name of the field.
     *
     * @param  FoundSignIn  $found
     * @return array<string, string>
     */
    private static function filledInBy(FoundSignIn $found): array
    {
        $answers = [];

        foreach ($found->username as $username) {
            $answers[Tunler::USERNAME] = $username;
        }

        foreach ($found->server as $server) {
            $answers[Tunler::SERVER] = $server;
        }

        return $answers;
    }
}
