<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\DomainRegistry;
use App\Engine\Domains\DomainFolder;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Mcp\Contracts\ToolIndex;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Exceptions\ToolMarkConflict;
use Domain\Chat\Marks\ChatMarkFactory;

/**
 * The one mark of every tool of the journal: the mark that names the tool, or the plain request of its domain.
 */
final class ToolMarkRegistry
{
    /**
     * Every mark with a key of its own, by that key.
     *
     * @var array<string, ToolMark>
     */
    private array $marks = [];

    /**
     * The domain of each mark, by the mark's key.
     *
     * @var array<string, string>
     */
    private array $owners = [];

    /**
     * The mark of each tool class.
     *
     * @var array<string, ToolMark>
     */
    private array $marksByTool = [];

    public function __construct(private ToolIndex $index, DomainRegistry $domains)
    {
        $this->keep(ToolIndex::ENGINE, ChatMarkFactory::ofProcess());

        foreach (ChatMarkFactory::ofChat() as $mark) {
            $this->keep(ChatDomain::class, $mark);
        }

        foreach ($domains->extensionsOf(ToolMark::class) as $mark) {
            $this->keep(DomainFolder::domainClassOf($mark::class), $mark);
        }

        $this->keepRequests($domains);
    }

    /**
     * The mark of the tool an agent called by the name, as a hook names it; none for a tool the journal does not know.
     *
     * @param  string  $toolName
     * @return Option<ToolMark>
     */
    public function markOf(string $toolName): Option
    {
        $isJournalTool = JournalTool::isNamed($toolName);

        return $this->markNamed(JournalTool::nameOf($toolName))->filter(static fn (): bool => $isJournalTool);
    }

    /**
     * The mark of the tool an agent calls by the name, such as search; none for a name the journal does not know.
     *
     * @param  string  $name
     * @return Option<ToolMark>
     */
    public function markNamed(string $name): Option
    {
        return $this->index->classNamed($name)->map(fn (string $class): ToolMark => $this->marksByTool[$class]);
    }

    /**
     * The mark with the key, such as memory.saved; none for a key no running domain gives.
     *
     * @param  string  $key
     * @return Option<ToolMark>
     */
    public function markWithKey(string $key): Option
    {
        return Option::fromArraysValue($this->marks, $key);
    }

    /**
     * The class of the domain that gives the mark with the key; none for a key no running domain gives.
     *
     * @param  string  $key
     * @return Option<string>
     */
    public function ownerOfKey(string $key): Option
    {
        return Option::fromArraysValue($this->owners, $key);
    }

    /**
     * Keeps the mark under its key and for each of its tools; a key or a tool two marks share is refused.
     */
    private function keep(string $owner, ToolMark $mark): void
    {
        $key = $mark->key();

        foreach ($this->ownerOfKey($key) as $previousOwner) {
            throw ToolMarkConflict::sameKey($key, $previousOwner, $owner);
        }

        foreach ($mark->tools() as $tool) {
            foreach (Option::fromArraysValue($this->marksByTool, $tool) as $previous) {
                throw ToolMarkConflict::twoMarks($tool, $previous->key(), $key);
            }

            $this->marksByTool[$tool] = $mark;
        }

        $this->marks[$key] = $mark;

        $this->owners[$key] = $owner;
    }

    /**
     * Gives every tool without a mark its plain request, with the icon its domain has in the navigation.
     */
    private function keepRequests(DomainRegistry $domains): void
    {
        $owners = $this->index->owners();
        $icons = [ToolIndex::ENGINE => Icon::Journal];

        foreach ($domains->providing(Domain::class) as $domain) {
            $navigation = $domain->navigation();

            $icons[$domain::class] = $navigation->icon()->getOrElse(Icon::Journal);
        }

        foreach ($this->index->names() as $name) {
            foreach ($this->index->classNamed($name) as $tool) {
                $this->marksByTool[$tool] ??= ChatMarkFactory::ofRequest($name, $icons[$owners[$tool]]);
            }
        }
    }
}
