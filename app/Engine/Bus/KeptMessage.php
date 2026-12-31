<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Bus\Contracts\BusMessage;
use Closure;
use Illuminate\Log\Context\Repository;

/**
 * A message as the outbox keeps it, with what its command ran under, such as who acted, so it is sent later as if the
 * command sent it.
 */
final readonly class KeptMessage
{
    /**
     * @param  BusMessage  $message
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $hiddenContext
     */
    private function __construct(
        private BusMessage $message,
        #[KeyedByName('the name of each context value')]
        private array $context,
        #[KeyedByName('the name of each context value')]
        private array $hiddenContext,
    ) {}

    /**
     * The message under what the current command runs under.
     */
    public static function of(BusMessage $message, Repository $context): self
    {
        return new self($message, $context->all(), $context->allHidden());
    }

    /**
     * The class of the message, by which a log names it.
     *
     * @return class-string<BusMessage>
     */
    public function type(): string
    {
        return $this->message::class;
    }

    /**
     * Sends the message under what its command ran under, and goes on as before once it is sent.
     *
     * @param  Closure(BusMessage): void  $send
     * @param  Repository  $context
     */
    public function sendWith(Closure $send, Repository $context): void
    {
        $context->scope(fn () => $send($this->message), $this->context, $this->hiddenContext);
    }
}
