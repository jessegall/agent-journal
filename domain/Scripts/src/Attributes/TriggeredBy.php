<?php

declare(strict_types=1);

namespace Domain\Scripts\Attributes;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Reflection\Reflector;
use App\Engine\States\Enums\HookType;
use Attribute;

/**
 * What sets a trigger off, and the types of actor it happens for.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class TriggeredBy
{
    /**
     * @var list<string>
     */
    public array $recipients;

    /**
     * @param  class-string<BusMessage>|HookType  $source  the event class, the command class or the type of hook it stands for
     * @param  string  ...$recipients  the keys of the types of actor, such as Agent
     */
    public function __construct(public string|HookType $source, string ...$recipients)
    {
        $this->recipients = array_values($recipients);
    }

    /**
     * What sets the trigger off.
     *
     * @param  class-string|object  $subject
     * @return self
     */
    public static function of(string|object $subject): self
    {
        return Reflector::of($subject)->attribute(self::class);
    }
}
