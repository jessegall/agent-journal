<?php

declare(strict_types=1);

namespace Domain\Scripts\Attributes;

use Attribute;

/**
 * The trigger of the engine a word of a script waits for, and the types of actor it happens for.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ScriptBinding
{
    /**
     * @var list<string>
     */
    public array $recipients;

    /**
     * @param  string  $key  the key of the trigger in the engine's catalogue
     * @param  string  ...$recipients  the keys of the types of actor, such as Agent
     */
    public function __construct(public string $key, string ...$recipients)
    {
        $this->recipients = array_values($recipients);
    }
}
