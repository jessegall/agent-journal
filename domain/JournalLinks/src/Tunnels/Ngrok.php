<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tunnels;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SignIns\Contracts\SignInLine;
use App\Engine\SignIns\Data\SignInFieldData;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Enums\SignInFieldType;
use App\Enums\Icon;
use Domain\JournalLinks\Contracts\SharedAddressTunnel;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Dto\NgrokLogEntry;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Dto\TunnelRequest;
use Domain\JournalLinks\Enums\TunnelFault;
use Domain\JournalLinks\Enums\TunnelStatus;
use Illuminate\Support\Str;
use Override;
use SensitiveParameter;

/**
 * Ngrok, which leads an address of its own to the door. What it prints is never repeated: it writes a key it refuses
 * out in full.
 */
final readonly class Ngrok implements SharedAddressTunnel, SignInLine, Tunnel
{
    private const string KEY = 'authtoken';

    private const string FILE = '/opt/sharing/bin/ngrok';

    private const string SETTINGS = 'resources/tunnels/ngrok.yml';

    private const string ADDRESS = '~^https://[a-z0-9.-]+$~iD';

    /**
     * How a line of its log starts; what it prints beside that is plain text.
     */
    private const string ENTRY = '/^\{/';

    /**
     * The codes of its refusals that are about the key: one that is none, one that is not valid, and none at all.
     */
    private const string NO_KEY = '/ERR_NGROK_(105|107|4018)\b/';

    /**
     * The code of any refusal, with its number.
     */
    private const string CODE = '/ERR_NGROK_(\d+)\b/';

    /**
     * What a number says of the tunnel, as its documentation gives them.
     */
    private const array FAULTS = [
        '108' => TunnelFault::TooMany,
        '120' => TunnelFault::TooOld,
        '121' => TunnelFault::TooOld,
        '334' => TunnelFault::InUse,
    ];

    /**
     * What it writes in its log once the tunnel is there.
     */
    private const string STARTED = '/^started tunnel$/D';

    /**
     * What it writes in its log once it reached its server, also when the line broke before.
     */
    private const string CONNECTED = '/^client session established$/D';

    /**
     * What it writes in its log when it lost its server or does not reach it.
     */
    private const string LOST = '~^(session closed, starting reconnect loop|failed to reconnect session'
        .'|heartbeat timeout, terminating session)$~D';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'ngrok';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return __('journal-links.ngrok.name');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function icon(): Icon
    {
        return Icon::Ngrok;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function line(): string
    {
        return __('journal-links.ngrok.line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addressCaution(): string
    {
        return __('journal-links.ngrok.caution');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function signInFields(): array
    {
        $label = __('journal-links.ngrok.authtoken');
        $note = new Some(__('journal-links.ngrok.authtoken_note'));

        return [SignInFieldData::from([
            'name' => self::KEY,
            'label' => $label,
            'type' => SignInFieldType::Key,
            'note' => $note,
        ])];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function signIn(#[SensitiveParameter] SignInAnswers $answers): SignIn
    {
        return new SignIn($answers->keyOf(self::KEY));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function script(): string
    {
        return dirname(__DIR__, 2).'/resources/sign-ins/lib/ngrok.sh';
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
        return __('journal-links.ngrok.nothing_found');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function command(TunnelRequest $request): array
    {
        $settings = dirname(__DIR__, 2).'/'.self::SETTINGS;

        // Its inspection would keep every request, with the codes in it.
        return [
            self::FILE,
            'http',
            $request->door,
            "--config={$settings}",
            '--inspect=false',
            '--log=stdout',
            '--log-format=json',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function environment(#[SensitiveParameter] SignIn $signIn): array
    {
        return ['NGROK_AUTHTOKEN' => $signIn->key];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(#[SensitiveParameter] string $line): Option
    {
        if (preg_match(self::NO_KEY, $line) === 1) {
            return new Some(new TunnelReading(TunnelStatus::Refused));
        }

        foreach (self::faultIn($line) as $fault) {
            return new Some(TunnelReading::closedFor($fault));
        }

        if (preg_match(self::ENTRY, $line) !== 1 || ! Str::isJson($line)) {
            return new None();
        }

        return self::readEntry(NgrokLogEntry::from(json_decode($line, associative: true)));
    }

    /**
     * What the code in the line says is wrong; none without a code, or for one that says nothing of the tunnel.
     *
     * @param  string  $line
     * @return Option<TunnelFault>
     */
    private static function faultIn(#[SensitiveParameter] string $line): Option
    {
        if (preg_match(self::CODE, $line, $found) !== 1) {
            return new None();
        }

        return Option::fromArraysValue(self::FAULTS, $found[1]);
    }

    /**
     * What an entry of its log says of the tunnel; none for one that says nothing of it.
     *
     * @param  NgrokLogEntry  $entry
     * @return Option<TunnelReading>
     */
    private static function readEntry(NgrokLogEntry $entry): Option
    {
        return match (true) {
            $entry->hasMessage(self::STARTED) => self::opened($entry),
            $entry->hasMessage(self::CONNECTED) => new Some(TunnelReading::opened()),
            $entry->hasMessage(self::LOST) => new Some(TunnelReading::closedFor(TunnelFault::NotReached)),
            default => new None(),
        };
    }

    /**
     * The open tunnel with the address the entry gives; none for one that is no address of the internet.
     *
     * @param  NgrokLogEntry  $entry
     * @return Option<TunnelReading>
     */
    private static function opened(NgrokLogEntry $entry): Option
    {
        return $entry->url
            ->filter(static fn (mixed $url): bool => is_string($url) && preg_match(self::ADDRESS, $url) === 1)
            ->map(static fn (string $url): TunnelReading => new TunnelReading(TunnelStatus::Open, new Some($url)));
    }
}
