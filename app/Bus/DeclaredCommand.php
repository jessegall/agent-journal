<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\CommandEffectAttribute;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\Commands\RequiresRequestKey;
use App\Bus\Attributes\NeedsOneSnapshot;
use App\Bus\Attributes\ReceiptPartition;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Concerns\Reflects;
use App\Bus\Enums\CommandEntry;
use App\Bus\Exceptions\CommandDeclarationInvalid;
use App\States\Engine\Enums\CommandEffectType;
use App\Support\ReceiptRetention;
use App\Support\Reflection\Reflector;

/**
 * One command an owner lists, with the handler of its name, and what its attributes declare: an application
 * command declares at most one Authorize and no CommandEntryAttribute, a trusted command one non-application CommandEntryAttribute and no Authorize.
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
        public Authorize|null $authorize,
        public CommandEntry $entry,
        public CommandEntryAttribute|null $runContext = null,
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
        $declaration = Reflector::of($command);
        $authorizations = $declaration->attributes(Authorize::class);
        $entries = $declaration->attributes(CommandEntryAttribute::class);

        $declaredEntry = $entries->first();
        $entry = $declaredEntry->map(self::entryOf(...))->getOrElse(CommandEntry::Application);
        $runContext = $declaredEntry->filter(self::hasReason(...))->getOrElse(null);

        $fault = match (true) {
            count($authorizations) > 1 || count($entries) > 1 => 'it declares Authorize or Entry twice',
            count($authorizations) > 0 && $entry !== CommandEntry::Application => 'it declares both Authorize and Entry',
            count($entries) > 0 && $entry === CommandEntry::Application && $runContext === null => 'an application command names Entry only with the reason the journal runs it for',
            default => null,
        };

        if ($fault !== null) {
            throw CommandDeclarationInvalid::for($command, $fault);
        }

        $authorize = $authorizations->first()->getOrElse(null);

        return new self($command, $owner, $handler, $authorize, $entry, $runContext);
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

    private static function entryOf(CommandEntryAttribute $declared): CommandEntry
    {
        return $declared->entry;
    }

    private static function hasReason(CommandEntryAttribute $declared): bool
    {
        return $declared->hasReason();
    }
}
