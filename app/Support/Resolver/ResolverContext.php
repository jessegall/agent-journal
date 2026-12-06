<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Actors\ActorProviderRegistry;
use App\Actors\Contracts\Actor;
use App\Actors\Contracts\CurrentActor;
use App\Actors\Exceptions\ActorContextMissing;
use App\Bus\Contracts\Command as CommandContract;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Dtos\ProjectSelection;
use App\Projects\Enums\ProjectSelectionType;
use App\Projects\ProjectTarget;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\Scopes\EntryValue;
use Illuminate\Container\Container;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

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
     * An entry that holds no values, signed in as no one and in no project: a scope that needs a value refuses.
     */
    public static function empty(): self
    {
        return new self([], None::create(), None::create());
    }

    /**
     * What a command knows when its handler reads: the command itself, who is signed in, and the project it targets.
     *
     * @param  CommandContract<mixed>  $command
     */
    public static function forCommand(CommandContract $command, CurrentActor $signedIn): self
    {
        $entries = ['command' => $command];

        if ($signedIn->hasActor()) {
            $entries['authentication'] = new Authentication($signedIn->actor());
        }

        $project = $command instanceof ProjectTarget ? Some::create($command->owner()) : None::create();

        return new self($entries, $project, None::create());
    }

    /**
     * What a state's event method knows when the resolvers it takes after its event read: the event itself.
     */
    public static function forEvent(object $event): self
    {
        return new self(['event' => $event], None::create(), None::create());
    }

    /**
     * What a page knows when its props read: who is signed in, the project selected, none for every project or none
     * chosen, and the page of records the request asks for.
     */
    public static function forPage(CurrentActor $signedIn, ProjectSelection $selection, RecordPage $page): self
    {
        $entries = [];

        if ($signedIn->hasActor()) {
            $entries['authentication'] = new Authentication($signedIn->actor());
        }

        $project = $selection->type === ProjectSelectionType::Project
            ? Some::create(ProjectOwner::ofProject($selection->projectId()))
            : None::create();

        return new self($entries, $project, Some::create($page));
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
