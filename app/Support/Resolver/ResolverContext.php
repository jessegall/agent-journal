<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Actors\ActorProviderRegistry;
use App\Actors\Contracts\Actor;
use App\Actors\Contracts\CurrentActor;
use App\Actors\Exceptions\ActorContextMissing;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\Scopes\EntryValue;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

/**
 * What the running entry knows when its resolvers read: its values by name, such as the command, the event or the
 * page, as the entry gives them, and who it is signed in as. It knows no type of its own; a scope reads a value along
 * its path, and a missing value is refused, never guessed.
 */
final readonly class ResolverContext
{
    /**
     * @param  array<string, object>  $entries  the entry's values by name
     */
    private function __construct(private array $entries) {}

    /**
     * An entry holding these values and no one signed in.
     *
     * @param  array<string, object>  $entries
     */
    public static function of(array $entries): self
    {
        return new self($entries);
    }

    /**
     * The class of the value the entry holds under the name, none when it holds none.
     *
     * @return Option<class-string>
     */
    public function classOf(string $name): Option
    {
        return Option::fromArraysValue($this->entries, $name)->map(static fn (object $held) => $held::class);
    }

    /**
     * This entry holding one more value under the name: a resolver property of the class being built, which a later
     * property's scope reads by that name.
     */
    public function with(string $name, object $entry): self
    {
        return new self([...$this->entries, $name => $entry]);
    }

    /**
     * An entry holding these values and, when someone is signed in, who it is under authentication.
     *
     * @param  array<string, object>  $entries
     */
    public static function signedIn(CurrentActor $signedIn, array $entries): self
    {
        if ($signedIn->hasActor()) {
            $entries['authentication'] = new Authentication($signedIn->actor());
        }

        return new self($entries);
    }

    /**
     * The actor the entry is signed in as.
     *
     * @throws ActorContextMissing when the entry is signed in as no one
     */
    public function authenticatedActor(): Actor
    {
        $missing = ActorContextMissing::forRequest();
        $authentication = Option::fromArraysValue($this->entries, 'authentication')->getOrThrow($missing);

        if (! $authentication instanceof Authentication) {
            throw $missing;
        }

        return Container::getInstance()->make(ActorProviderRegistry::class)->get($authentication->actor);
    }

    /**
     * The value at the path: the entry its first word names, resolved first when it is a resolver, then each next word
     * a public property of the value before it, a getter of it that takes nothing, or a model's column. An option on
     * the way is read through, and an empty one, such as a column that holds nothing, is the answer.
     *
     * @throws EntryValueRefused at the first word the entry does not hold
     */
    public function value(EntryValue $value): mixed
    {
        $words = explode('.', $value->path);
        $entry = array_shift($words);
        $held = Option::fromArraysValue($this->entries, $entry)->getOrThrow(EntryValueRefused::missing($value->path, $entry));
        $found = $held instanceof Resolver ? $held->resolve() : $held;

        foreach ($words as $word) {
            if ($found instanceof Option && $found->isEmpty()) {
                return $found;
            }

            $holder = $found instanceof Option ? $found->get() : $found;
            $found = self::valueAt($holder, $word, $value->path);
        }

        return $found;
    }

    private static function valueAt(mixed $holder, string $word, string $path): mixed
    {
        if (! is_object($holder)) {
            throw EntryValueRefused::missing($path, $word);
        }

        if ($holder instanceof Model) {
            return Option::fromValue($holder->getAttribute($word));
        }

        $declaration = Reflector::of($holder);

        if (self::hasGetter($declaration, $word)) {
            return $holder->{$word}();
        }

        if (! $declaration->hasProperty($word) || ! isset($holder->{$word})) {
            throw EntryValueRefused::missing($path, $word);
        }

        return $holder->{$word};
    }

    /**
     * Whether the value has a getter of the word: a public method that takes nothing.
     *
     * @param  Reflector<object>  $declaration
     */
    public static function hasGetter(Reflector $declaration, string $word): bool
    {
        return $declaration->hasPublicInstanceMethod($word) && $declaration->method($word)->requiredParameterCount() === 0;
    }
}
