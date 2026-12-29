<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\JournalInvite;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\JournalTunnel;

/**
 * A short mark of the choice of service, its address and what a change of it affects, to see whether what a user
 * approved still holds.
 */
final readonly class AddressFingerprint
{
    private const int LENGTH = 16;

    public function __construct(private MachineTunnel $machines, private TunnelAddressDependents $dependents) {}

    /**
     * The mark of the present choice.
     */
    public function current(): string
    {
        $chosen = JournalTunnel::query()->chosen()->option();

        $affected = [
            ...JournalLink::query()->openAs(JournalLinkRole::Host)->pluck('id')->sort()->values()->all(),
            ...JournalInvite::query()->open()->pluck('id')->sort()->values()->all(),
        ];

        $facts = [
            $chosen->map(static fn (JournalTunnel $tunnel): string => $tunnel->provider)->getOrElse('none'),
            $chosen->flatMap(static fn (JournalTunnel $tunnel): Option => $tunnel->address)->getOrElse('none'),
            (string) (int) $this->machines->isOn(),
            (string) $this->dependents->count(),
            ...$affected,
        ];

        return substr(hash('sha256', implode("\n", $facts)), 0, self::LENGTH);
    }

    /**
     * Refuses a change that was confirmed about something that no longer holds; one that names no mark asked nothing.
     *
     * @param  Option<string>  $seen
     *
     * @throws JournalLinkRefused
     */
    public function requireStill(Option $seen = new None()): void
    {
        foreach ($seen as $mark) {
            if ($mark !== $this->current()) {
                throw JournalLinkRefused::changedSinceAsked();
            }
        }
    }
}
