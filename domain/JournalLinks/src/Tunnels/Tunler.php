<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SignIns\Contracts\PastedKeyService;
use App\Engine\SignIns\Contracts\SignInLine;
use App\Engine\SignIns\Data\SignInFieldData;
use App\Engine\SignIns\Data\SignInStepData;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Dto\SignInDetails;
use App\Engine\SignIns\Enums\SignInFieldType;
use App\Engine\SignIns\Exceptions\SignInRefused;
use App\Enums\Icon;
use Domain\JournalLinks\Contracts\IdleAccountEnder;
use Domain\JournalLinks\Contracts\SignInEnder;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Dto\TunlerLogin;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Dto\TunnelRequest;
use Domain\JournalLinks\Enums\TunnelFault;
use Domain\JournalLinks\Enums\TunnelStatus;
use Illuminate\Support\Str;
use Override;
use SensitiveParameter;

/**
 * Tunler, which leads a name on a server of the user's own to the door. The name stays with the account that took it
 * first, so the address is the same at each start.
 */
final readonly class Tunler implements IdleAccountEnder, PastedKeyService, SignInEnder, SignInLine, Tunnel
{
    public const string SERVER = 'server';

    public const string USERNAME = 'username';

    public const string PASSWORD = 'password';

    /**
     * The password of the server itself, which makes a new account.
     */
    public const string MASTER_PASSWORD = 'master_password';

    /**
     * A secret someone made at the server themselves.
     */
    public const string SECRET = 'secret';

    /**
     * The name of a server on the internet.
     */
    private const string SERVER_NAME = '/^([a-z0-9-]+\.)+[a-z][a-z0-9-]+$/D';

    /**
     * What a user name may be at the server.
     */
    private const string USERNAME_FORM = '/^[a-z0-9]([a-z0-9._@+-]{0,62}[a-z0-9])?$/D';

    /**
     * After how many days a server deletes an account, unless whoever runs it chose otherwise.
     */
    private const int IDLE_DAYS = 30;

    private const string FILE = '/opt/sharing/bin/tunler';

    private const string ADDRESS = '~ tunnel up: (https://[a-z0-9.-]+) -> ~i';

    /**
     * What it prints while the name is open somewhere else, before it tries again.
     */
    private const string IN_USE = '/ \(409 .*; reconnecting in /';

    /**
     * How it ends for a name of another account, or one nobody may have.
     */
    private const string NAME_TAKEN = '/^rejected by server: .*\((403|400) /';

    /**
     * What it prints when it lost its server, before it tries again.
     */
    private const string TRIES_AGAIN = '/; reconnecting in /';

    /**
     * How the refusal of a key ends, or what it says without one.
     */
    private const string NO_KEY = '~^rejected by server: .*\(401 |^not logged in to ~';

    /**
     * The answers that fill in the username and the server, as far as they are known.
     *
     * @param  Option<string>  $username
     * @param  Option<string>  $server
     * @return array<string, string>
     */
    public static function answersOf(Option $username = new None(), Option $server = new None()): array
    {
        $answers = [];

        foreach ($username as $known) {
            $answers[self::USERNAME] = $known;
        }

        foreach ($server as $known) {
            $answers[self::SERVER] = $known;
        }

        return $answers;
    }

    public function __construct(private TunlerServer $servers) {}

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
    public function icon(): Icon
    {
        return Icon::Tunler;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function line(): string
    {
        return __('journal-links.tunler.line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function signInFields(): array
    {
        $newAccount = SignInStepData::from([
            'title' => __('journal-links.tunler.new_account'),
            'submit' => __('journal-links.tunler.create_account'),
        ]);

        return [
            self::serverField(),
            self::field(self::USERNAME, SignInFieldType::Text),
            self::field(self::PASSWORD, SignInFieldType::Password),
            self::field(self::MASTER_PASSWORD, SignInFieldType::Password, new Some($newAccount)),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pastedKeyFields(): array
    {
        return [self::serverField(), self::field(self::SECRET, SignInFieldType::Key)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function signIn(#[SensitiveParameter] SignInAnswers $answers): SignIn
    {
        $server = self::serverNameIn($answers);

        if ($answers->find(self::SECRET)->isDefined()) {
            return $this->signInWithSecret($server, $answers);
        }

        $login = new TunlerLogin(
            $server,
            self::usernameIn($answers),
            $answers->valueOf(self::PASSWORD),
            $answers->find(self::MASTER_PASSWORD),
        );

        $this->servers->assertAnswersAt($server);

        $details = new SignInDetails(new Some($login->username), new Some($server));

        return new SignIn($this->servers->secretFor($login), $details, isKeyShared: false);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function end(#[SensitiveParameter] SignIn $signIn): void
    {
        $this->servers->endSecret($signIn->server()->get(), $signIn->key);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function idleDays(): int
    {
        return self::IDLE_DAYS;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function script(): string
    {
        return dirname(__DIR__, 2).'/resources/sign-ins/lib/tunler.sh';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function canBeLookedFor(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nothingFound(): string
    {
        return __('journal-links.tunler.nothing_found');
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
            'TUNLER_HOST' => $signIn->server()->get(),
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

        $fault = match (1) {
            preg_match(self::IN_USE, $line) => new Some(TunnelFault::InUse),
            preg_match(self::NAME_TAKEN, $line) => new Some(TunnelFault::NameTaken),
            preg_match(self::TRIES_AGAIN, $line) => new Some(TunnelFault::NotReached),
            default => new None(),
        };

        return $fault->map(TunnelReading::closedFor(...));
    }

    /**
     * Signs in with a secret that was made at the server, which goes on working wherever else it is used.
     *
     * @param  string  $server
     * @param  SignInAnswers  $answers
     * @return SignIn
     *
     * @throws SignInRefused
     */
    private function signInWithSecret(string $server, #[SensitiveParameter] SignInAnswers $answers): SignIn
    {
        $key = $answers->keyOf(self::SECRET);
        $username = $answers->find(self::USERNAME)->map(static fn (): string => self::usernameIn($answers));

        $this->servers->assertAnswersAt($server);
        $this->servers->assertTakes($server, $key);

        return new SignIn($key, new SignInDetails($username, new Some($server)));
    }

    /**
     * The field of the server, which both ways to sign in start with.
     */
    private static function serverField(): SignInFieldData
    {
        return self::field(self::SERVER, SignInFieldType::Text);
    }

    /**
     * The field with its label and its note.
     *
     * @param  string  $name
     * @param  SignInFieldType  $type
     * @param  Option<SignInStepData>  $laterStep
     * @return SignInFieldData
     */
    private static function field(string $name, SignInFieldType $type, Option $laterStep = new None()): SignInFieldData
    {
        $label = __("journal-links.tunler.fields.{$name}");
        $note = new Some(__("journal-links.tunler.notes.{$name}"));

        return SignInFieldData::from([
            'name' => $name,
            'label' => $label,
            'type' => $type,
            'note' => $note,
            'laterStep' => $laterStep,
        ]);
    }

    /**
     * The user name as the server writes it.
     *
     * @param  SignInAnswers  $answers
     * @return string
     *
     * @throws SignInRefused
     */
    private static function usernameIn(SignInAnswers $answers): string
    {
        $username = strtolower(trim($answers->valueOf(self::USERNAME)));

        if (preg_match(self::USERNAME_FORM, $username) !== 1) {
            throw SignInRefused::at(self::USERNAME, __('journal-links.tunler.refused.characters'));
        }

        return $username;
    }

    /**
     * The bare name of the server that was filled in, with or without the https in front of it that is copied along.
     *
     * @param  SignInAnswers  $answers
     * @return string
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
            throw SignInRefused::at(self::SERVER, __('journal-links.tunler.refused.no_server'));
        }

        return $server;
    }
}
