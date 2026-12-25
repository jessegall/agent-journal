<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Http\Actions\ReaderActionAddress;
use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Commands\CloseTunnel\CloseTunnelCommand;
use Domain\JournalLinks\Contracts\Tunnel;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One way the tunnel can be: off, or open through a service, with the address that chooses it.
 */
#[TypeScript]
final class TunnelChoiceData extends JournalData
{
    /**
     * What stands for no tunnel.
     */
    public const string OFF = 'off';

    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly string $href,
    ) {}

    /**
     * Everything the tunnel can be: off, or open through one of the services.
     *
     * @param  list<Tunnel>  $services
     * @return list<self>
     */
    public static function choicesOf(array $services): array
    {
        return [self::off(), ...array_map(self::through(...), $services)];
    }

    /**
     * No tunnel.
     */
    private static function off(): self
    {
        $close = ReaderActionAddress::withoutRecord(CloseTunnelCommand::class, ReaderActionAddress::QUIET);

        return new self(self::OFF, __('journal-links.address.off'), $close);
    }

    /**
     * A tunnel through the service.
     */
    private static function through(Tunnel $service): self
    {
        $choose = ReaderActionAddress::withoutRecord(ChooseTunnelCommand::class, [
            'provider' => $service->key(),
            ...ReaderActionAddress::QUIET,
        ]);

        return new self($service->key(), $service->name(), $choose);
    }
}
