<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Attributes\CommandEffectAttribute;
use App\Deprecated\Bus\Attributes\Commands\RequiresRequestKey;
use App\Deprecated\Bus\Attributes\NeedsOneSnapshot;
use App\Deprecated\Bus\Attributes\ReceiptPartition;
use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Bus\Concerns\Reflects;
use App\Deprecated\Bus\Exceptions\CommandDeclarationInvalid;
use App\Deprecated\States\Engine\Enums\CommandEffectType;
use App\Deprecated\Support\ReceiptRetention;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Bus\CommandOwner;

/**
 * One command an owner lists, with the handler found for it.
 *
 * @deprecated
 */
final readonly class DeclaredCommand
{
    use Reflects;

    /**
     * @param  class-string  $command
     * @param  class-string  $handler
     */
    private function __construct(
        public string $command,
        public CommandOwner $owner,
        public string $handler,
    ) {}

    /**
     * Reads the command's declaration once and refuses any other form.
     *
     * @param  class-string  $command
     * @param  class-string  $handler
     *
     * @throws CommandDeclarationInvalid
     */
    public static function read(string $command, CommandOwner $owner, string $handler): self
    {
        return new self($command, $owner, $handler);
    }

    public function needsSnapshot(): bool
    {
        return $this->reflect($this->command)->hasAttribute(NeedsOneSnapshot::class);
    }

    public function effect(): CommandEffectType
    {
        return $this->reflect($this->command)->attributes(CommandEffectAttribute::class)->first()
            ->map(fn (CommandEffectAttribute $declared) => $declared->type)
            ->getOrElse(CommandEffectType::StateChange);
    }

    public function hasActorScopedReceipt(): bool
    {
        return $this->reflect($this->command)->hasAttribute(RetainedActorRequestKey::class);
    }

    /**
     * Whether every call of the command must carry a request key: one that keeps its receipt, or its actor's.
     */
    public function isRequestKeyRequired(): bool
    {
        return $this->reflect($this->command)->hasAttribute(RequiresRequestKey::class)
            || $this->hasActorScopedReceipt();
    }

    /**
     * The retention a command's RequiresRequestKey or RetainedActorRequestKey declares, or the standard one.
     *
     * @throws CommandDeclarationInvalid when it declares both
     */
    public function retention(): ReceiptRetention
    {
        $declaration = $this->reflect($this->command);
        $requiresKey = $declaration->hasAttribute(RequiresRequestKey::class);
        $retainsKey = $declaration->hasAttribute(RetainedActorRequestKey::class);

        if ($this->requiresAndRetainsKey($requiresKey, $retainsKey)) {
            $conflictingAttributes = 'it declares both RequiresRequestKey and RetainedActorRequestKey';

            throw CommandDeclarationInvalid::for($this->command, $conflictingAttributes);
        }

        if ($retainsKey) {
            $attribute = $declaration->attribute(RetainedActorRequestKey::class);

            return ReceiptRetention::retainedForActor(
                $this->command,
                $attribute,
            );
        }

        if ($requiresKey) {
            return ReceiptRetention::declaredBy($this->command, $declaration->attribute(RequiresRequestKey::class));
        }

        return ReceiptRetention::standard();
    }

    /**
     * The receipt partition the command declares; none for a command receipted under the request's key alone.
     */
    public function receiptPartition(): ReceiptPartition|null
    {
        return $this->reflect($this->command)->attributes(ReceiptPartition::class)->first()->getOrElse(null);
    }

    /**
     * What PHP declares about the command class.
     *
     * @return Reflector<object>
     */
    public function declaration(): Reflector
    {
        return $this->reflect($this->command);
    }

    private function requiresAndRetainsKey(bool $requiresKey, bool $retainsKey): bool
    {
        return $requiresKey && $retainsKey;
    }
}
