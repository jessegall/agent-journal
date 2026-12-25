<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SignIns\Data\SignInFieldData;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Dto\SignInDetails;
use App\Engine\SignIns\Enums\SignInFieldType;
use App\Engine\SignIns\Exceptions\SignInRefused;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Dto\TunnelRequest;
use Domain\JournalLinks\Enums\TunnelStatus;
use Illuminate\Support\Str;
use Override;
use SensitiveParameter;

/**
 * Tunler, which leads a name on a server of the user's own to the door. The name stays with the account that took it
 * first, so the address is the same at each start.
 */
final readonly class Tunler implements Tunnel
{
    private const string SERVER = 'server';

    private const string SECRET = 'secret';

    /**
     * The name of a server on the internet.
     */
    private const string SERVER_NAME = '/^([a-z0-9-]+\.)+[a-z][a-z0-9-]+$/D';

    private const string FILE = '/opt/sharing/bin/tunler';

    private const string ADDRESS = '~ tunnel up: (https://[a-z0-9.-]+) -> ~i';

    /**
     * What it prints when it lost its server, before it tries again.
     */
    private const string TRIES_AGAIN = '/; reconnecting in /';

    /**
     * How the refusal of a key ends, or what it says without one.
     */
    private const string NO_KEY = '~^rejected by server: .*\(401 |^not logged in to ~';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'tunler';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return __('journal-links.tunler.name');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function signInFields(): array
    {
        $server = __('journal-links.tunler.server');
        $secret = __('journal-links.tunler.secret');

        return [
            new SignInFieldData(self::SERVER, $server, note: new Some(__('journal-links.tunler.server_note'))),
            new SignInFieldData(self::SECRET, $secret, SignInFieldType::Key),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function signIn(#[SensitiveParameter] SignInAnswers $answers): SignIn
    {
        $server = self::serverNameIn($answers);

        return new SignIn($answers->keyOf(self::SECRET), new SignInDetails(server: new Some($server)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function command(TunnelRequest $request): array
    {
        // The inspector would keep every request, with the codes in it.
        return [self::FILE, 'connect', $request->door, "--domain={$request->name}", '--no-save', '--inspect=0'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function environment(#[SensitiveParameter] SignIn $signIn): array
    {
        return [
            'TUNLER_HOST' => $signIn->details->server->get(),
            'TUNLER_SECRET' => $signIn->key,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(#[SensitiveParameter] string $line): Option
    {
        if (preg_match(self::ADDRESS, $line, $found) === 1) {
            return new Some(new TunnelReading(TunnelStatus::Open, new Some($found[1]), isAddressKept: true));
        }

        if (preg_match(self::NO_KEY, $line) === 1) {
            return new Some(new TunnelReading(TunnelStatus::Refused));
        }

        if (preg_match(self::TRIES_AGAIN, $line) === 1) {
            return new Some(new TunnelReading(TunnelStatus::Stopped));
        }

        return new None();
    }

    /**
     * The bare name of the server that was filled in, with or without the https in front of it that is copied along.
     *
     * @throws SignInRefused
     */
    private static function serverNameIn(SignInAnswers $answers): string
    {
        $server = Str::of($answers->valueOf(self::SERVER))
            ->trim()
            ->lower()
            ->chopStart('https://')
            ->chopEnd('/')
            ->toString();

        if (preg_match(self::SERVER_NAME, $server) !== 1) {
            throw SignInRefused::notValid(self::SERVER);
        }

        return $server;
    }
}
