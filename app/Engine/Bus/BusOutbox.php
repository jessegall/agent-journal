<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\States\Contracts\OneStackEvent;
use App\Engine\States\Listeners\DeliverEventToStateStack;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Carbon\CarbonImmutable;
use Closure;
use Error;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Log\Context\Repository;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Keeps the messages a command collected in its own transaction until they are sent, so a crash between the commit and
 * their sending loses none; one nobody acts on, or one that cannot be stored, such as one holding a closure, stays in
 * memory alone.
 */
final readonly class BusOutbox
{
    /**
     * How long a kept message waits for its command to send it before the outbox sends it itself, in seconds.
     */
    private const int LEFT_AFTER_SECONDS = 60;

    /**
     * How long a left message that fails is tried again before the outbox gives it up, in hours.
     */
    private const int TRIED_HOURS = 24;

    /**
     * The most left messages one round sends.
     */
    private const int ROUND_LIMIT = 200;

    public function __construct(
        private ConnectionInterface $database,
        private StringEncrypter $encrypter,
        private Repository $context,
        private LoggerInterface $log,
        private SentMessages $sent,
        private DeferredDisplays $displays,
        private KeptMessageRule $rule,
    ) {}

    /**
     * Keeps the messages that must reach their receivers, and gives the id each was kept under, by its place.
     *
     * @param  list<BusMessage>  $messages
     * @return array<int, string>
     */
    public function keep(array $messages): array
    {
        $ids = [];
        $rows = [];

        foreach ($messages as $place => $message) {
            foreach ($this->storedFormOf($message) as $stored) {
                $ids[$place] = (string) Str::ulid();

                $rows[] = [
                    'id' => $ids[$place],
                    'message' => $stored,
                    'created_at' => CarbonImmutable::now(),
                ];
            }
        }

        if ($rows !== []) {
            $this->database->table('bus_outbox')->insert($rows);
        }

        return $ids;
    }

    /**
     * Lets go of the messages that were sent; the commands of one batch of hooks do so together at its end.
     *
     * @param  list<string>  $ids
     */
    public function forget(array $ids): void
    {
        if ($ids === []) {
            return;
        }

        $this->sent->add($ids);

        if (! $this->displays->keepForLast(self::class, $this->forgetSent(...))) {
            $this->forgetSent();
        }
    }

    /**
     * Deletes every message noted as sent.
     */
    private function forgetSent(): void
    {
        $this->database->table('bus_outbox')->whereIn('id', $this->sent->pullAll())->delete();
    }

    /**
     * Has the messages wait anew, as their command is still sending them.
     *
     * @param  list<string>  $ids
     */
    public function renew(array $ids): void
    {
        $this->database->table('bus_outbox')->whereIn('id', $ids)->update(['created_at' => CarbonImmutable::now()]);
    }

    /**
     * Sends each message its command left unsent for a while as whoever the command ran for, and lets go of those that
     * were sent. One that is refused, that fails on the code itself or whose record exists already is let go of too, any
     * other failure is tried again for a day, after those that were not tried yet.
     *
     * @param  Closure(BusMessage): void  $send
     */
    public function sendLeft(Closure $send): void
    {
        $left = $this->leftMessages()
            ->orderByRaw('tried_at nulls first, id')
            ->limit(self::ROUND_LIMIT)
            ->get(['id', 'message', 'created_at']);

        $this->noteTried($left->pluck('id')->values()->all());

        foreach ($left as $message) {
            // Its command may have sent it while the ones before it were sent here.
            if ($this->leftMessages()->where('id', $message->id)->doesntExist()) {
                continue;
            }

            try {
                foreach ($this->restored($message->message) as $kept) {
                    $this->send($kept, $send);
                }
            } catch (Error|UniqueConstraintViolationException $failure) {
                report($failure);
            } catch (Throwable $failure) {
                report($failure);

                if (CarbonImmutable::parse($message->created_at)->addHours(self::TRIED_HOURS)->isFuture()) {
                    continue;
                }
            }

            $this->forget([$message->id]);
        }
    }

    /**
     * Sends the message; one that is refused is only logged, as it would be refused each time.
     *
     * @param  KeptMessage  $kept
     * @param  Closure(BusMessage): void  $send
     */
    private function send(KeptMessage $kept, Closure $send): void
    {
        try {
            $kept->sendWith($send, $this->context);
        } catch (DomainRefusal $refusal) {
            $this->log->warning('A message that was left in the outbox was refused, so it is not sent again.', [
                'message' => $kept->type(),
                'refusal' => $refusal->refusal,
                'reason' => $refusal->getMessage(),
                RecordSystemLogEntryData::COULD_NOT_WORK => true,
            ]);
        }
    }

    /**
     * Notes that the messages are tried now, so the next round begins with others.
     *
     * @param  list<string>  $ids
     */
    private function noteTried(array $ids): void
    {
        $this->database->table('bus_outbox')->whereIn('id', $ids)->update(['tried_at' => CarbonImmutable::now()]);
    }

    /**
     * The messages their command left unsent for a while.
     */
    private function leftMessages(): Builder
    {
        return $this->database->table('bus_outbox')
            ->where('created_at', '<', CarbonImmutable::now()->subSeconds(self::LEFT_AFTER_SECONDS));
    }

    /**
     * The message the stored form holds; none for a form that can never be a message again, which is let go of.
     *
     * @param  string  $stored
     * @return list<KeptMessage>
     */
    private function restored(string $stored): array
    {
        try {
            $kept = @unserialize($this->encrypter->decryptString($stored));
        } catch (DecryptException) {
            return [];
        }

        if ($kept instanceof KeptMessage) {
            return [$kept];
        }

        return [];
    }

    /**
     * The message as it is stored, encrypted because it may hold a secret of the agent's tool; none for one that need not
     * survive a stop, or that cannot be stored.
     *
     * @param  BusMessage  $message
     * @return list<string>
     */
    private function storedFormOf(BusMessage $message): array
    {
        if (! $this->rule->mustSurvive($message::class, self::receiversPassedBy($message))) {
            return [];
        }

        try {
            return [$this->encrypter->encryptString(serialize(KeptMessage::of($message, $this->context)))];
        } catch (Throwable $failure) {
            report($failure);

            return [];
        }
    }

    /**
     * The listeners that do nothing with the message, as the states it is for had it already.
     *
     * @param  BusMessage  $message
     * @return list<class-string>
     */
    private static function receiversPassedBy(BusMessage $message): array
    {
        if ($message instanceof OneStackEvent && $message->isWalked) {
            return [DeliverEventToStateStack::class];
        }

        return [];
    }
}
