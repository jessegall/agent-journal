<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Actors\ActorProviderRegistry;
use App\Actors\Contracts\Actor;
use App\Actors\Exceptions\ActorContextMissing;
use App\Projects\Dtos\ProjectOwner;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\Scopes\EntryValue;
use Illuminate\Container\Container;
use PhpOption\Option;

/**
 * What the running entry knows when its resolvers read: its named values (the command, the event, the route, the
 * page), who it is signed in as, the project it works in and the page of records it asks for. A missing value is
 * refused, never guessed.
 */
final readonly class ResolverContext
{
    /**
     * @param  array<string, object>  $entries  the entry's values by name, such as command or event
     * @param  Option<ProjectOwner>  $project  Global, one project, or none when the entry works in no project
     * @param  Option<RecordPage>  $page
     */
    public function __construct(
        private array $entries,
        private Option $project,
        private Option $page,
    ) {}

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
     * The project the entry works in: Global or one project.
     *
     * @throws EntryValueRefused when the entry works in no project
     */
    public function project(): ProjectOwner
    {
        return $this->project->getOrThrow(EntryValueRefused::noProject());
    }

    /**
     * @throws EntryValueRefused when the entry asks for no page
     */
    public function page(): RecordPage
    {
        return $this->page->getOrThrow(EntryValueRefused::noPage());
    }

    /**
     * The value at the path: the entry its first word names, then each next word a property of the value before it.
     *
     * @throws EntryValueRefused at the first word the entry does not hold
     */
    public function value(EntryValue $value): mixed
    {
        $words = explode('.', $value->path);
        $entry = array_shift($words);
        $found = Option::fromArraysValue($this->entries, $entry)->getOrThrow(EntryValueRefused::missing($value->path, $entry));

        foreach ($words as $word) {
            $found = self::propertyOf($found, $word, $value->path);
        }

        return $found;
    }

    private static function propertyOf(mixed $holder, string $word, string $path): mixed
    {
        $holds = is_object($holder) && Reflector::of($holder)->hasProperty($word) && isset($holder->{$word});

        if (! $holds) {
            throw EntryValueRefused::missing($path, $word);
        }

        return $holder->{$word};
    }
}
