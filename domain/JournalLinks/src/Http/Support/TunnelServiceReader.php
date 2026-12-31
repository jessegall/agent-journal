<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SignIns\Data\SignInFormData;
use App\Engine\SignIns\SavedKeyReader;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Contracts\SharedAddressTunnel;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Data\AddressQuestionData;
use Domain\JournalLinks\Data\TunnelServiceData;
use Domain\JournalLinks\Dto\AddressUsage;
use Domain\JournalLinks\Enums\TunnelServiceStatus;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tunnels\Tunler;

/**
 * Reads a service that can lead an address here, with whose sign-in it has and what has to be confirmed before it is used.
 */
final readonly class TunnelServiceReader
{
    public function __construct(
        private SavedKeyReader $savedKeys,
        private AddressQuestionReader $questions,
        private MachineSignInReader $machine,
    ) {}

    /**
     * The service with the tunnel it has here.
     *
     * @param  Tunnel  $service
     * @param  AddressUsage  $chats
     * @param  Option<JournalTunnel>  $tunnel  none while it was never used
     * @param  Option<JournalTunnel>  $chosen
     * @return TunnelServiceData
     */
    public function read(
        Tunnel $service,
        AddressUsage $chats,
        Option $tunnel = new None(),
        Option $chosen = new None(),
    ): TunnelServiceData {
        $signedIn = $tunnel->filter(static fn (JournalTunnel $known): bool => $known->isSignedIn());
        $used = $signedIn->filter(static fn (JournalTunnel $known): bool => $known->is_chosen);
        // Another account at the service in use is confirmed, so the form says what was asked about.
        $asked = $used->map(static fn (): array => ['seen' => $chats->mark])->getOrElse([]);
        $storeHref = route('journal-tunnels.sign-in', [$service->key(), ...$asked]);
        $status = TunnelServiceStatus::of($tunnel);

        return TunnelServiceData::from([
            'key' => $service->key(),
            'name' => $service->name(),
            'icon' => $service->icon(),
            'line' => $signedIn->map(self::ownerLineOf(?, $service))
                ->getOrCall($service->line(...)),
            'isUsed' => $used->isDefined(),
            'isOpen' => $used->filter(static fn (JournalTunnel $known): bool => $known->is_turned_on)->isDefined(),
            'canSignIn' => $signedIn
                ->filterNot(static fn (JournalTunnel $known): bool => $known->needsUser())
                ->isEmpty(),
            'state' => $signedIn->map(static fn (): string => $status->label()),
            'use' => self::useOf($chats, $status, $tunnel),
            'useQuestion' => $this->useQuestionOf($service, $chats, $tunnel, $chosen),
            'opens' => self::opensWith($chats, $status, $chosen),
            'caution' => self::cautionOf($service),
            'form' => SignInFormData::of($service, $storeHref, $this->savedKeys->picker()),
            'signedInAs' => $used->map(self::filledInFor(...))->getOrElse([]),
            'found' => $this->machine->found($service),
            'machineLine' => $this->machine->line($service, $tunnel),
            'signedInAt' => $signedIn->flatMap(static fn (JournalTunnel $known): Option => $known->signed_in_at),
            'question' => $this->questionOf($service, $chats, $tunnel, $chosen),
            'warning' => self::warningOf($chats, $tunnel),
        ]);
    }

    /**
     * The button that has the journal use the service in one press, asking first what it ends; none while the service
     * cannot be used as it is.
     *
     * @param  Tunnel  $service
     * @param  AddressUsage  $chats
     * @param  Option<JournalTunnel>  $tunnel
     * @param  Option<JournalTunnel>  $chosen
     * @return Option<PageActionData>
     */
    public function offer(
        Tunnel $service,
        AddressUsage $chats,
        Option $tunnel = new None(),
        Option $chosen = new None(),
    ): Option {
        $status = TunnelServiceStatus::of($tunnel);
        $question = $this->useQuestionOf($service, $chats, $tunnel, $chosen);

        $isFailed = $status->isOneOf(
            TunnelServiceStatus::Failed,
            TunnelServiceStatus::PagesUnreachable,
            TunnelServiceStatus::ViewerUnreachable,
        );

        if ($isFailed) {
            return $tunnel->map(self::opening(?, 'try_again'));
        }

        return self::useOf($chats, $status, $tunnel)->map(self::askedFirst(?, $question));
    }

    /**
     * What else opens when the journal takes the service, by a press or by the first sign-in; none while nothing does,
     * and for a service that would not be taken.
     *
     * @param  AddressUsage  $chats
     * @param  TunnelServiceStatus  $status
     * @param  Option<JournalTunnel>  $chosen
     * @return Option<string>
     */
    public static function opensWith(
        AddressUsage $chats,
        TunnelServiceStatus $status,
        Option $chosen = new None(),
    ): Option {
        $isFirstSignIn = $status->is(TunnelServiceStatus::SignedOut)
            && $chosen->filter(static fn (JournalTunnel $current): bool => $current->isSignedIn())->isEmpty();

        $isTaken = $isFirstSignIn
            || $status->is(TunnelServiceStatus::SignedIn)
            || $status->is(TunnelServiceStatus::TurnedOff);

        // A journal with a domain of its own has its chats and invites there, whatever tunnel opens.
        $hosted = $chats->isOwnAddress ? 0 : $chats->hostedCount;
        $invites = $chats->isOwnAddress ? 0 : $chats->inviteCount;

        $openedChats = Option::when(
            $hosted > 0,
            static fn (): string => trans_choice('journal-links.tunnels.opened.chats', $hosted),
        );

        $openedInvites = Option::when(
            $invites > 0,
            static fn (): string => trans_choice('journal-links.tunnels.opened.invites', $invites),
        );

        $openedMachines = $chats->machines->map(static fn (): string => __('journal-links.tunnels.opened.machines'));

        $opened = [...$openedChats, ...$openedInvites, ...$openedMachines];

        return Option::when(
            $isTaken && $opened !== [],
            __('journal-links.tunnels.opens', ['what' => implode(' · ', $opened)]),
        );
    }

    /**
     * What to know about the address of the service; none for most.
     *
     * @param  Tunnel  $service
     * @return Option<string>
     */
    public static function cautionOf(Tunnel $service): Option
    {
        if (! $service instanceof SharedAddressTunnel) {
            return new None();
        }

        return new Some($service->addressCaution());
    }

    /**
     * Use for a service somebody signed in to that the journal does not go through, and Turn on for the one it goes
     * through while that is off.
     *
     * @param  AddressUsage  $chats
     * @param  TunnelServiceStatus  $status
     * @param  Option<JournalTunnel>  $tunnel
     * @return Option<PageActionData>
     */
    private static function useOf(AddressUsage $chats, TunnelServiceStatus $status, Option $tunnel = new None()): Option
    {
        return match ($status) {
            TunnelServiceStatus::SignedIn => $tunnel->map(
                static fn (JournalTunnel $known): PageActionData => self::opening(
                    $known,
                    'use',
                    new Some($chats->mark),
                ),
            ),
            TunnelServiceStatus::TurnedOff => $tunnel->map(self::opening(?, 'turn_on')),
            default => new None(),
        };
    }

    /**
     * What is confirmed before the journal leaves another service for this one; none when it leaves none.
     *
     * @param  Tunnel  $service
     * @param  AddressUsage  $chats
     * @param  Option<JournalTunnel>  $tunnel
     * @param  Option<JournalTunnel>  $chosen
     * @return Option<AddressQuestionData>
     */
    private function useQuestionOf(
        Tunnel $service,
        AddressUsage $chats,
        Option $tunnel = new None(),
        Option $chosen = new None(),
    ): Option {
        $isMove = $chosen->filter(static fn (JournalTunnel $current): bool => $current->provider !== $service->key())
            ->isDefined();

        return $this->questionOf($service, $chats, $tunnel, $chosen)->filter(static fn (): bool => $isMove);
    }

    /**
     * The action with the question it asks as its confirmation.
     */
    private static function confirmed(PageActionData $action, AddressQuestionData $question): PageActionData
    {
        $ends = implode(', ', array_column($question->ends, 'name'));
        $lines = ["{$question->endsLabel}: {$ends}"];
        $stays = implode(', ', array_column($question->stays, 'name'));

        if ($question->stays !== []) {
            $lines[] = __('journal-links.tunnels.question.kept', ['names' => $stays]);
        }

        return $action
            ->withConfirm($question->title)
            ->withConfirmLine(implode(' · ', $lines))
            ->withConfirmLabel($question->confirm);
    }

    /**
     * What is confirmed before the journal goes to the service, or before another account signs in to the one in use;
     * none for a sign-in that leaves the journal where it is.
     *
     * @param  Tunnel  $service
     * @param  AddressUsage  $chats
     * @param  Option<JournalTunnel>  $tunnel
     * @param  Option<JournalTunnel>  $chosen
     * @return Option<AddressQuestionData>
     */
    private function questionOf(
        Tunnel $service,
        AddressUsage $chats,
        Option $tunnel = new None(),
        Option $chosen = new None(),
    ): Option {
        $isReady = $tunnel->filter(static fn (JournalTunnel $known): bool => $known->isSignedIn())->isDefined();

        foreach ($chosen as $current) {
            if ($current->provider !== $service->key()) {
                $question = $this->questions->switching($chats, $current, $service, $tunnel);

                return $question->filter(static fn (): bool => $isReady || ! $current->isSignedIn());
            }

            return $this->questions->changingAccount($chats, $current)->filter($current->isSignedIn(...));
        }

        return new None();
    }

    /**
     * What another account at the service the journal uses ends; none while that is nothing.
     *
     * @param  AddressUsage  $chats
     * @param  Option<JournalTunnel>  $tunnel
     * @return Option<string>
     */
    private static function warningOf(AddressUsage $chats, Option $tunnel = new None()): Option
    {
        return $tunnel
            ->filter(static fn (JournalTunnel $known): bool => $known->is_chosen && $known->hasAddress())
            ->filter(static fn (): bool => $chats->hostedCount > 0)
            ->map(static fn (): string => trans_choice('journal-links.tunnels.question.warning', $chats->hostedCount));
    }

    /**
     * What was filled in to sign in, by the name of its field.
     *
     * @param  JournalTunnel  $tunnel
     * @return array<string, string>
     */
    private static function filledInFor(JournalTunnel $tunnel): array
    {
        return Tunler::answersOf($tunnel->username, $tunnel->server);
    }

    /**
     * The user name with the server, or that somebody signed in and what that gives.
     */
    private static function ownerLineOf(JournalTunnel $tunnel, Tunnel $service): string
    {
        $parts = [...$tunnel->username, ...$tunnel->server];

        if ($parts === []) {
            $parts = [__('journal-links.tunnel.signed_in'), $service->line()];
        }

        return implode(' · ', $parts);
    }

    /**
     * Opens the tunnel in place of any other, and only while what was asked about still holds.
     *
     * @param  JournalTunnel  $tunnel
     * @param  string  $words
     * @param  Option<string>  $seen
     * @return PageActionData
     */
    public static function opening(JournalTunnel $tunnel, string $words, Option $seen = new None()): PageActionData
    {
        $open = ReaderActionAddress::withoutRecord(ChooseTunnelCommand::class, [
            'provider' => $tunnel->provider,
            ...$seen->map(static fn (string $mark): array => ['seen' => $mark])->getOrElse([]),
            ...ReaderActionAddress::QUIET,
        ]);

        return PageActionData::post(__("journal-links.tunnels.{$words}"), $open);
    }

    /**
     * The action, which asks first when there is a question.
     *
     * @param  PageActionData  $use
     * @param  Option<AddressQuestionData>  $question
     * @return PageActionData
     */
    private static function askedFirst(PageActionData $use, Option $question = new None()): PageActionData
    {
        return $question->map(self::confirmed($use, ?))->getOrElse($use);
    }
}
