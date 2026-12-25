<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Data\AddressQuestionData;
use Domain\JournalLinks\Dto\AddressedChats;
use Domain\JournalLinks\Models\JournalTunnel;

/**
 * What is asked before the address of the journal changes or closes. Nothing is while nobody uses the address.
 */
final readonly class AddressQuestions
{
    /**
     * Before the journal goes to another service.
     *
     * @param  AddressedChats  $chats
     * @param  JournalTunnel  $used
     * @param  Tunnel  $service
     * @param  Option<JournalTunnel>  $next
     * @return Option<AddressQuestionData>
     */
    public function switching(AddressedChats $chats, JournalTunnel $used, Tunnel $service, Option $next): Option
    {
        $title = __('journal-links.tunnels.question.switch', ['service' => $service->name()]);
        $newAddress = $next->flatMap(static fn (JournalTunnel $tunnel): Option => $tunnel->address);

        return self::moving($chats, $title, 'and_switch', $used->address, $newAddress);
    }

    /**
     * Before another account signs in to the service the journal uses.
     *
     * @param  AddressedChats  $chats
     * @param  JournalTunnel  $used
     * @return Option<AddressQuestionData>
     */
    public function changingAccount(AddressedChats $chats, JournalTunnel $used): Option
    {
        $title = __('journal-links.tunnels.question.account');

        return self::moving($chats, $title, 'and_go_on', $used->address, new None());
    }

    /**
     * Before the tunnel is turned off.
     *
     * @param  AddressedChats  $chats
     * @return Option<AddressQuestionData>
     */
    public function turningOff(AddressedChats $chats): Option
    {
        $title = __('journal-links.tunnels.question.turn_off');

        return self::closing($chats, $title, __('journal-links.tunnels.turn_off'));
    }

    /**
     * Before the service is turned off.
     *
     * @param  AddressedChats  $chats
     * @param  Tunnel  $service
     * @return Option<AddressQuestionData>
     */
    public function switchingOff(AddressedChats $chats, Tunnel $service): Option
    {
        $title = __('journal-links.tunnels.question.service_off', ['service' => $service->name()]);

        return self::closing($chats, $title, __('journal-links.tunnels.turn_off'));
    }

    /**
     * Before somebody signs out of the service.
     *
     * @param  AddressedChats  $chats
     * @param  Tunnel  $service
     * @return Option<AddressQuestionData>
     */
    public function signingOut(AddressedChats $chats, Tunnel $service): Option
    {
        $title = __('journal-links.tunnels.question.sign_out', ['service' => $service->name()]);

        return self::closing($chats, $title, __('journal-links.service.sign_out'));
    }

    /**
     * Before the address goes to a new one, which ends what uses it.
     *
     * @param  AddressedChats  $chats
     * @param  string  $title
     * @param  string  $confirm  the text of the button that does it
     * @param  Option<string>  $oldAddress
     * @param  Option<string>  $newAddress
     * @return Option<AddressQuestionData>
     */
    private static function moving(
        AddressedChats $chats,
        string $title,
        string $confirm,
        Option $oldAddress,
        Option $newAddress,
    ): Option {
        return Option::when(! $chats->isEmpty() && $oldAddress->isDefined(), new AddressQuestionData(
            $title,
            __('journal-links.tunnels.question.ends'),
            $chats->dependents(),
            $chats->joined,
            trans_choice("journal-links.tunnels.question.{$confirm}", $chats->hostedCount),
            $oldAddress,
            $newAddress,
        ));
    }

    /**
     * Before the address closes, which stops what uses it until it opens again.
     *
     * @param  AddressedChats  $chats
     * @param  string  $title
     * @param  string  $confirm
     * @return Option<AddressQuestionData>
     */
    private static function closing(AddressedChats $chats, string $title, string $confirm): Option
    {
        return Option::when(! $chats->isEmpty(), new AddressQuestionData(
            $title,
            __('journal-links.tunnels.question.stops'),
            $chats->dependents(),
            $chats->joined,
            $confirm,
        ));
    }
}
