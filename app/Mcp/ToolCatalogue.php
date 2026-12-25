<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\JournalClass;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\Contracts\ToolGroupSource;
use Illuminate\Container\Attributes\Scoped;
use Laravel\Mcp\Server\Tool;

/**
 * Every tool an agent can have here, in groups: those of each domain that runs, those of the journal itself, and those of
 * the plugins. It is for a reader, whichever tools they may call. Read once in a request.
 */
#[Scoped]
final class ToolCatalogue
{
    /**
     * The key of the tools of the journal itself.
     */
    public const string JOURNAL = 'journal';

    /**
     * @var list<ToolGroup>
     */
    private array $groups;

    public function __construct(private readonly Journal $journal) {}

    /**
     * Every group that holds a tool, in the order of their names.
     *
     * @return list<ToolGroup>
     */
    public function groups(): array
    {
        return $this->groups ??= $this->readGroups();
    }

    /**
     * The group with the key; none when nothing of that name has a tool.
     *
     * @param  string  $key
     * @return Option<ToolGroup>
     */
    public function groupOf(string $key): Option
    {
        return Option::fromValue(
            array_find($this->groups(), static fn (ToolGroup $group): bool => $group->key === $key),
        );
    }

    /**
     * The group that holds the tool with the name; none for a tool that is not there.
     *
     * @param  string  $name
     * @return Option<ToolGroup>
     */
    public function groupWith(string $name): Option
    {
        $group = array_find(
            $this->groups(),
            static fn (ToolGroup $group): bool => $group->toolNamed($name)->isDefined(),
        );

        return Option::fromValue($group);
    }

    /**
     * How many tools there are.
     */
    public function count(): int
    {
        return array_sum(array_map(static fn (ToolGroup $group): int => count($group->tools), $this->groups()));
    }

    /**
     * The groups of the journal, of the domains and of the sources.
     *
     * @return list<ToolGroup>
     */
    private function readGroups(): array
    {
        $sources = $this->journal->extensions()
            ->implementing(ToolGroupSource::class)
            ->gather(static fn (ToolGroupSource $source): array => $source->groups());

        $groups = [
            ...$this->groupOwnedBy(JournalClass::ENGINE, self::JOURNAL, __('core.mcp.tool_catalogue.journal')),
            ...$sources,
        ];

        foreach ($this->journal->domains()->make() as $domain) {
            array_push($groups, ...$this->groupOfDomain($domain));
        }

        usort($groups, static fn (ToolGroup $first, ToolGroup $second): int => $first->title <=> $second->title);

        return $groups;
    }

    /**
     * The tools of the domain; none for a domain without one.
     *
     * @param  Domain  $domain
     * @return Option<ToolGroup>
     */
    private function groupOfDomain(Domain $domain): Option
    {
        return $this->groupOwnedBy($domain::class, DomainRegistry::keyOf($domain), $domain->title());
    }

    /**
     * The tools that belong to the owner, under its key and title; none for an owner without a tool.
     *
     * @param  class-string<Domain>|JournalClass::ENGINE  $owner
     * @param  string  $key
     * @param  string  $title
     * @return Option<ToolGroup>
     */
    private function groupOwnedBy(string $owner, string $key, string $title): Option
    {
        /**
         * @var list<Tool> $tools
         */
        $tools = $this->journal->tools()->ownedBy([$owner])->make();

        if ($tools === []) {
            return new None();
        }

        return new Some(ToolGroup::of($key, $title, $tools));
    }
}
