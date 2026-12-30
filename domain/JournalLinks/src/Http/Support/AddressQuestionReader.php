<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Data\AddressQuestionData;
use Domain\JournalLinks\Dto\AddressUsage;
use Domain\JournalLinks\Models\JournalTunnel;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads what is confirmed before the address of the journal changes or closes; nothing while nobody uses the address.
 */
#[Scoped]
final readonly class AddressQuestionReader
{
    /**
     * Before the journal goes to another service.
     *
     * @param  AddressUsage  $chats
     * @param  JournalTunnel  $used
     * @param  Tunnel  $service
     * @param  Option<JournalTunnel>  $next
     * @return Option<AddressQuestionData>
     */
    public function switching(
        AddressUsage $chats,
        JournalTunnel $used,
        Tunnel $service,
        Option $next = new None(),
    ): Option {
        $title = __('journal-links.tunnels.question.switch', ['service' => $service->name()]);
        $newAddress = $next->flatMap(static fn (JournalTunnel $tunnel): Option => $tunnel->address);

        return self::moving($chats, $title, 'and_switch', $used->address, $newAddress);
    }

    /**
     * Before another account signs in to the service the journal uses.
     *
     * @param  AddressUsage  $chats
     * @param  JournalTunnel  $used
     * @return Option<AddressQuestionData>
     */
    public function changingAccount(AddressUsage $chats, JournalTunnel $used): Option
    {
        $title = __('journal-links.tunnels.question.account');

        return self::moving($chats, $title, 'and_go_on', $used->address);
    }

    /**
     * Before the tunnel is turned off.
     *
     * @param  AddressUsage  $chats
     * @return Option<AddressQuestionData>
     */
    public function turningOff(AddressUsage $chats): Option
    {
        $title = __('journal-links.tunnels.question.turn_off');

        return self::closing($chats, $title, __('journal-links.tunnels.turn_off'));
    }

    /**
     * Before the service is turned off.
     *
     * @param  AddressUsage  $chats
     * @param  Tunnel  $service
     * @return Option<AddressQuestionData>
     */
    public function switchingOff(AddressUsage $chats, Tunnel $service): Option
    {
        $title = __('journal-links.tunnels.question.service_off', ['service' => $service->name()]);

        return self::closing($chats, $title, __('journal-links.tunnels.turn_off'));
    }

    /**
     * Before somebody signs out of the service.
     *
     * @param  AddressUsage  $chats
     * @param  Tunnel  $service
     * @return Option<AddressQuestionData>
     */
    public function signingOut(AddressUsage $chats, Tunnel $service): Option
    {
        $title = __('journal-links.tunnels.question.sign_out', ['service' => $service->name()]);

        return self::closing($chats, $title, __('journal-links.service.sign_out'));
    }

    /**
     * Before the address goes to a new one, which ends what uses it.
     *
     * @param  AddressUsage  $chats
     * @param  string  $title
     * @param  string  $confirm  the text of the button that does it
     * @param  Option<string>  $oldAddress
     * @param  Option<string>  $newAddress
     * @return Option<AddressQuestionData>
     */
    private static function moving(
        AddressUsage $chats,
        string $title,
        string $confirm,
        Option $oldAddress = new None(),
        Option $newAddress = new None(),
    ): Option {
        return Option::when(! $chats->isEmpty() && $oldAddress->isDefined(), AddressQuestionData::from([
            'title' => $title,
            'endsLabel' => __('journal-links.tunnels.question.ends'),
            'ends' => $chats->dependents(),
            'stays' => $chats->joined,
            'confirm' => trans_choice("journal-links.tunnels.question.{$confirm}", $chats->hostedCount),
            'oldAddress' => $oldAddress,
            'newAddress' => $newAddress,
        ]));
    }

    /**
     * Before the address closes, which stops what uses it until it opens again.
     *
     * @param  AddressUsage  $chats
     * @param  string  $title
     * @param  string  $confirm
     * @return Option<AddressQuestionData>
     */
    private static function closing(AddressUsage $chats, string $title, string $confirm): Option
    {
        return Option::when(! $chats->isEmpty(), AddressQuestionData::from([
            'title' => $title,
            'endsLabel' => __('journal-links.tunnels.question.stops'),
            'ends' => $chats->dependents(),
            'stays' => $chats->joined,
            'confirm' => $confirm,
        ]));
    }
}
