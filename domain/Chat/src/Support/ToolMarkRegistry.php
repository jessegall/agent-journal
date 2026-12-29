<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Exceptions\ToolMarkConflict;
use Domain\Chat\Marks\ChatMarkFactory;
use Illuminate\Container\Attributes\Scoped;

/**
 * The one mark of every tool of the journal: the mark that names the tool, or the plain request of its domain.
 */
#[Scoped]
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

    public function __construct(private readonly ToolIndex $index, private readonly Journal $journal)
    {
        $this->keep(JournalClass::ENGINE, ChatMarkFactory::ofProcess());

        foreach (ChatMarkFactory::ofChat() as $mark) {
            $this->keep(ChatDomain::class, $mark);
        }

        foreach ($journal->extensions()->implementing(ToolMark::class)->all() as $mark) {
            $this->keep($mark->owner, $mark->make());
        }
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
        return $this->index->classNamed($name)->map($this->markOfClass(?, $name));
    }

    /**
     * What a call of the tool did, in words; none for a tool the journal does not know.
     *
     * @param  string  $toolName  the name of the tool, as a hook names it
     * @return Option<string>
     */
    public function wordsOf(string $toolName): Option
    {
        $name = JournalTool::nameOf($toolName);

        return $this->index->classNamed($name)->map(JournalToolWords::of(?, $name));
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
     * The mark of the tool class: the one a domain gave it, or else its plain request, made when it is first asked for.
     *
     * @param  class-string  $class
     * @param  string  $name
     * @return ToolMark
     */
    private function markOfClass(string $class, string $name): ToolMark
    {
        return $this->marksByTool[$class] ??= ChatMarkFactory::ofRequest(
            JournalToolWords::of($class, $name),
            $this->iconOf($class),
        );
    }

    /**
     * The icon the domain of the tool has in the navigation; that of the journal for a tool of the engine.
     */
    private function iconOf(string $class): Icon
    {
        $tools = $this->journal->tools()->all();
        $tool = array_find($tools, static fn (JournalClass $found): bool => $found->name === $class);

        foreach ($this->journal->domains()->all() as $domain) {
            if ($domain->name === $tool?->owner) {
                return $domain->make()->navigation()->journalIcon()->getOrElse(Icon::Journal);
            }
        }

        return Icon::Journal;
    }
}
