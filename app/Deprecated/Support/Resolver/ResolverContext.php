<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver;

use App\Deprecated\Actors\ActorProviderRegistry;
use App\Deprecated\Actors\Contracts\Actor;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Actors\Exceptions\ActorContextMissing;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\Exceptions\EntryValueRefused;
use Illuminate\Container\Container;
use PhpOption\Option;
use App\Deprecated\Support\Resolver\Authentication;
use App\Deprecated\Support\Resolver\EntryPath;

/**
 * What the running entry knows when its resolvers read: its values by name, such as the command, the event or the
 * page, as the entry gives them, and who it is signed in as. It knows no type of its own; a scope reads a value along
 * its path, and a missing value is refused, never guessed.
 *
 * @deprecated
 */
final readonly class ResolverContext
{
    private const array SUBJECTS = [
        'command',
        'event',
        'route',
        'page',
    ];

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
     * An entry holding these values and, when someone is signed in, who it is under authentication.
     *
     * @param  array<string, object>  $entries
     */
    public static function signedIn(CurrentActor $current, array $entries): self
    {
        if ($current->hasActor()) {
            $entries['authentication'] = new Authentication($current->actor());
        }

        return new self($entries);
    }

    /**
     * The name of the value handed to the running method: the command of a handler, the event of a state's method.
     */
    public function subject(): string
    {
        return self::subjectAmong(array_keys($this->entries));
    }

    /**
     * The first of the names that is a value handed to a method; the command when none is.
     *
     * @param  list<string>  $names
     */
    public static function subjectAmong(array $names): string
    {
        $handed = array_intersect(self::SUBJECTS, $names);

        return array_values($handed)[0] ?? self::SUBJECTS[0];
    }

    /**
     * The value handed to the running method: the command of a handler, the event of a state's method.
     *
     * @throws EntryValueRefused when the entry holds no such value
     */
    public function handed(): object
    {
        $subject = $this->subject();
        $missing = EntryValueRefused::missing($subject, $subject);

        return Option::fromArraysValue($this->entries, $subject)->getOrThrow($missing);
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

        if (! $this->isAuthentication($authentication)) {
            throw $missing;
        }

        return Container::getInstance()->make(ActorProviderRegistry::class)->get($authentication->actor);
    }

    /**
     * The value the bind names: each word of its path a public property of the value before it, or a getter of it (a
     * public method that takes nothing), starting in what the method is handed or in the entry value the bind names.
     *
     * @throws EntryValueRefused at the first word the entry does not hold
     */
    public function value(EntryPath $value): mixed
    {
        $words = explode('.', $value->path);
        $entry = $value->entry === '' ? $this->subject() : $value->entry;
        $found = Option::fromArraysValue($this->entries, $entry)->getOrThrow(EntryValueRefused::missing($value->path, $entry));

        foreach ($words as $word) {
            $found = self::valueAt($found, $word, $value->path);
        }

        return $found;
    }

    private static function valueAt(mixed $holder, string $word, string $path): mixed
    {
        if (! self::isHolderObject($holder)) {
            throw EntryValueRefused::missing($path, $word);
        }

        $declaration = Reflector::of($holder);

        if (self::hasGetter($declaration, $word)) {
            return $holder->{$word}();
        }

        if (self::hasUnreadableProperty($declaration, $word, $holder)) {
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

    /** @phpstan-assert-if-true Authentication $authentication */
    private function isAuthentication(mixed $authentication): bool
    {
        return $authentication instanceof Authentication;
    }

    /** @phpstan-assert-if-true object $holder */
    private static function isHolderObject(mixed $holder): bool
    {
        return is_object($holder);
    }

    /** @param  \App\Support\Reflection\Reflector<*>  $declaration */
    private static function hasUnreadableProperty(
        Reflector $declaration,
        string $word,
        object $holder,
    ): bool {
        return ! $declaration->hasProperty($word) || ! isset($holder->{$word});
    }
}
