<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Closure;
use Error;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Date;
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
                    'created_at' => Date::now(),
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
     * Sends each message its command left unsent for a while, and lets go of those that were sent. One that fails on
     * the code itself or whose record exists already is let go of too, any other failure is tried again.
     *
     * @param  Closure(BusMessage): void  $send
     */
    public function sendLeft(Closure $send): void
    {
        $left = $this->database->table('bus_outbox')
            ->where('created_at', '<', Date::now()->subSeconds(self::LEFT_AFTER_SECONDS))
            ->orderBy('id')
            ->limit(self::ROUND_LIMIT)
            ->pluck('message', 'id');

        foreach ($left as $id => $stored) {
            $message = $this->restored((string) $stored);

            try {
                foreach ($message as $restored) {
                    $send($restored);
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
     * The message the stored form holds; none for a form that can never be a message again, which is let go of.
     *
     * @param  string  $stored
     * @return list<BusMessage>
     */
    private function restored(string $stored): array
    {
        $message = @unserialize($this->serializedIn($stored));

        if ($message instanceof BusMessage) {
            return [$message];
        }

        return [];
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
            return [$this->encrypter->encryptString(serialize($message))];
        } catch (Throwable) {
            return [];
        }
    }
}
