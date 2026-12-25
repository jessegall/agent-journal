<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Enums\StateTone;
use Domain\JournalLinks\Data\AddressedChatData;
use Domain\JournalLinks\Data\AddressUseData;
use Domain\JournalLinks\Dto\AddressUsage;
use Domain\JournalLinks\Enums\AddressStatus;

/**
 * Reads what uses the public address of the journal, and whether that works.
 */
final readonly class AddressUseReader
{
    /**
     * The shared chats and invites that need the address, and the shared chats that go on without it.
     *
     * @param  AddressUsage  $chats
     * @param  AddressStatus  $status
     * @return list<AddressUseData>
     */
    public function usesOf(AddressUsage $chats, AddressStatus $status): array
    {
        $uses = [
            ...self::useOf('hosted', $chats->hosted, $status, $chats->endsAt),
            ...self::useOf('invites', $chats->invites, $status),
            self::dependent('new', __('journal-links.tunnels.uses.new.line'), $status),
        ];

        if ($chats->joined !== []) {
            $line = self::namesOf($chats->joined).' · '.__('journal-links.tunnels.uses.joined.needs_none');

            $uses[] = self::working('joined', $line);
        }

        return $uses;
    }

    /**
     * What the address does for the chats or invites; empty when there are none.
     *
     * @param  string  $type
     * @param  list<AddressedChatData>  $chats
     * @param  AddressStatus  $status
     * @param  Option<string>  $endsAt
     * @return list<AddressUseData>
     */
    private static function useOf(string $type, array $chats, AddressStatus $status, Option $endsAt = new None()): array
    {
        if ($chats === []) {
            return [];
        }

        return [self::dependent($type, self::namesOf($chats), $status, $endsAt)];
    }

    /**
     * Something that works as long as the address does.
     *
     * @param  string  $type
     * @param  string  $line
     * @param  AddressStatus  $status
     * @param  Option<string>  $endsAt  when it ends for good while the address stays closed
     * @return AddressUseData
     */
    private static function dependent(
        string $type,
        string $line,
        AddressStatus $status,
        Option $endsAt = new None(),
    ): AddressUseData {
        if ($status->is(AddressStatus::On)) {
            return self::working($type, $line);
        }

        $name = __("journal-links.tunnels.uses.{$type}.name");

        if ($status->is(AddressStatus::Starting)) {
            return AddressUseData::from([
                'name' => $name,
                'line' => $line,
                'state' => __('journal-links.tunnels.uses.waiting'),
                'tone' => StateTone::Waiting,
            ]);
        }

        $state = __("journal-links.tunnels.uses.{$type}.stopped");

        return AddressUseData::from([
            'name' => $name,
            'line' => $line,
            'state' => $state,
            'tone' => StateTone::Warn,
            'endsAt' => $endsAt,
        ]);
    }

    /**
     * Something that works.
     */
    private static function working(string $type, string $line): AddressUseData
    {
        $name = __("journal-links.tunnels.uses.{$type}.name");

        return AddressUseData::from([
            'name' => $name,
            'line' => $line,
            'state' => __('journal-links.tunnels.uses.works'),
            'tone' => StateTone::Good,
        ]);
    }

    /**
     * Their names in one line.
     *
     * @param  list<AddressedChatData>  $chats
     * @return string
     */
    private static function namesOf(array $chats): string
    {
        return implode(', ', array_column($chats, 'name'));
    }
}
