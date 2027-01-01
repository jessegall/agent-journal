<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tunnels;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SignIns\Data\SignInFieldData;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Dto\SignInDetails;
use App\Engine\SignIns\Enums\SignInFieldType;
use App\Engine\SignIns\Exceptions\SignInRefused;
use App\Enums\Icon;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Dto\TunnelRequest;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\JournalLinksDomain;
use Override;
use SensitiveParameter;

/**
 * A made-up tunnel, whose user has one address at it that never changes.
 */
#[RequiresOptionalDomain(JournalLinksDomain::class)]
final readonly class Harbor implements Tunnel
{
    /**
     * The one pin it lets in.
     */
    private const string PIN = '4711';

    /**
     * What it prints once it is open, before its address.
     */
    private const string OPENED = 'the harbor is open at ';

    /**
     * The key used to choose this tunnel.
     */
    #[Override]
    public function key(): string
    {
        return 'harbor';
    }

    /**
     * The name shown beside the other tunnel choices.
     */
    #[Override]
    public function name(): string
    {
        return __('test_extension.harbor.name');
    }

    /**
     * The icon beside the tunnel name.
     */
    #[Override]
    public function icon(): Icon
    {
        return Icon::Connections;
    }

    /**
     * The description shown when a user chooses the tunnel.
     */
    #[Override]
    public function line(): string
    {
        return __('test_extension.harbor.line');
    }

    /**
     * The berth and PIN needed to sign in.
     */
    #[Override]
    public function signInFields(): array
    {
        return [
            new SignInFieldData('berth', __('test_extension.harbor.berth')),
            new SignInFieldData('pin', __('test_extension.harbor.pin'), SignInFieldType::Password),
        ];
    }

    /**
     * The signed-in berth and its public address.
     */
    #[Override]
    public function signIn(#[SensitiveParameter] SignInAnswers $answers): SignIn
    {
        $berth = $answers->valueOf('berth');

        if ($answers->valueOf('pin') !== self::PIN) {
            throw SignInRefused::at('pin', __('test_extension.harbor.wrong_pin'));
        }

        $details = SignInDetails::from([
            'username' => $berth,
            'address' => "https://{$berth}.harbor.example",
        ]);

        return new SignIn("key-of-{$berth}", $details);
    }

    /**
     * The command for the journal port being opened.
     */
    #[Override]
    public function command(TunnelRequest $request): array
    {
        return ['harbor', 'open', $request->door];
    }

    /**
     * The credential required by the tunnel command.
     */
    #[Override]
    public function environment(#[SensitiveParameter] SignIn $signIn): array
    {
        return ['HARBOR_KEY' => $signIn->key];
    }

    /**
     * Whether the tunnel has announced that it is open, with the address it printed, which stays the same.
     */
    #[Override]
    public function read(#[SensitiveParameter] string $line): Option
    {
        if (! str_starts_with($line, self::OPENED)) {
            return new None();
        }

        $address = substr($line, strlen(self::OPENED));

        return new Some(new TunnelReading(TunnelStatus::Open, new Some($address), isAddressKept: true));
    }
}
