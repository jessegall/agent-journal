<?php

declare(strict_types=1);

namespace Domain\Scripts\Attributes;

use App\Engine\Actors\Contracts\ActorType;
use App\Engine\Reflection\Reflector;
use Attribute;
use Domain\Scripts\Language\ScriptNode;

/**
 * How a keyword of the script language is written and the node it becomes.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Keyword
{
    /**
     * @var list<class-string<ActorType>>
     */
    public array $recipients;

    /**
     * @param  string  $words  the word or words, such as IF
     * @param  class-string<ScriptNode>  $node
     * @param  class-string<ActorType>  ...$recipients  the types of actor it has a meaning for; every type when it names none
     */
    public function __construct(public string $words, public string $node, string ...$recipients)
    {
        $this->recipients = array_values($recipients);
    }

    /**
     * What the keyword says about itself.
     *
     * @param  class-string|object  $subject
     * @return self
     */
    public static function of(string|object $subject): self
    {
        return Reflector::of($subject)->attribute(self::class);
    }
}
