<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Reflection\Contracts\ReflectorFactory;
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
use Throwable;

/**
 * Keeps the messages a command collected in its own transaction until they are sent, so a crash between the commit and
 * their sending loses none; one only for the screen, or one that cannot be stored, such as one holding a closure, stays
 * in memory alone.
 */
final readonly class BusOutbox
{
    /**
     * How long a kept message waits for its command to send it before the outbox sends it itself, in seconds.
     */
    private const int LEFT_AFTER_SECONDS = 60;

    /**
     * The most left messages one round sends.
     */
    private const int ROUND_LIMIT = 200;

    public function __construct(
        private ConnectionInterface $database,
        private ReflectorFactory $reflectors,
        private StringEncrypter $encrypter,
        private Repository $context,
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
     * Lets go of the messages that were sent.
     *
     * @param  list<string>  $ids
     */
    public function forget(array $ids): void
    {
        if ($ids !== []) {
            $this->database->table('bus_outbox')->whereIn('id', $ids)->delete();
        }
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
     * were sent. One that fails on the code itself or whose record exists already is let go of too, any other failure is
     * tried again.
     *
     * @param  Closure(BusMessage): void  $send
     */
    public function sendLeft(Closure $send): void
    {
        $left = $this->leftMessages()
            ->orderBy('id')
            ->limit(self::ROUND_LIMIT)
            ->pluck('message', 'id');

        foreach ($left as $id => $stored) {
            // Its command may have sent it while the ones before it were sent here.
            if ($this->leftMessages()->where('id', $id)->doesntExist()) {
                continue;
            }

            try {
                foreach ($this->restored((string) $stored) as $kept) {
                    $kept->sendWith($send, $this->context);
                }
            } catch (Error|UniqueConstraintViolationException $failure) {
                report($failure);
            } catch (Throwable $failure) {
                report($failure);

                continue;
            }

            $this->forget([(string) $id]);
        }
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
     * The message the stored form holds; none for a form that can never be a message again, which is let go of. One kept
     * before is only the message itself, and goes out under what holds now.
     *
     * @param  string  $stored
     * @return list<KeptMessage>
     */
    private function restored(string $stored): array
    {
        $kept = @unserialize($this->serializedIn($stored));

        return match (true) {
            $kept instanceof KeptMessage => [$kept],
            $kept instanceof BusMessage => [KeptMessage::of($kept, $this->context)],
            default => [],
        };
    }

    /**
     * The serialized form the stored one holds; one kept before messages were encrypted is only in base64.
     */
    private function serializedIn(string $stored): string
    {
        try {
            return $this->encrypter->decryptString($stored);
        } catch (DecryptException) {
            return base64_decode($stored);
        }
    }

    /**
     * The message as it is stored, encrypted because it may hold a secret of the agent's tool; none for one only for the
     * screen, or one that cannot be stored.
     *
     * @param  BusMessage  $message
     * @return list<string>
     */
    private function storedFormOf(BusMessage $message): array
    {
        if ($this->reflectors->make($message)->hasAttribute(DisplayOnly::class)) {
            return [];
        }

        try {
            return [$this->encrypter->encryptString(serialize(KeptMessage::of($message, $this->context)))];
        } catch (Throwable) {
            return [];
        }
    }
}
