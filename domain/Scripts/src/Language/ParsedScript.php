<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Scripting\RegisteredScope;
use App\Engine\Scripting\ScriptNode;
use App\Engine\States\Enums\HookType;
use Domain\Scripts\Language\Grammar\Nodes\HandlerNode;
use Domain\Scripts\Nodes\BlockNode;
use Domain\Scripts\Nodes\GlobalScopeNode;
use Domain\Scripts\Nodes\LocalScopeNode;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A script read into its handlers and the lines at its top, with the resolver of the names it writes.
 */
final readonly class ParsedScript
{
    /**
     * @param  list<HandlerNode>  $handlers
     * @param  ScriptNameResolver  $names
     * @param  list<ScriptNode>  $lines
     * @param  list<ScriptSyntaxError>  $mistakes  what did not read, in the order it was found
     * @param  string  $text
     */
    public function __construct(
        public array $handlers,
        public ScriptNameResolver $names,
        public array $lines,
        public array $mistakes,
        public string $text,
    ) {}

    /**
     * The handlers that wait for the source, in the order they were written.
     *
     * @param  string|HookType  $source
     * @return list<HandlerNode>
     */
    public function handlersOf(string|HookType $source): array
    {
        $handlers = array_filter($this->handlers, static fn (HandlerNode $handler): bool => $handler->isFor($source));

        return array_values($handlers);
    }

    /**
     * The trigger of the source the script waits for; none when no handler waits for it.
     *
     * @param  string|HookType  $source
     * @return Option<RegisteredTrigger>
     */
    public function triggerOf(string|HookType $source): Option
    {
        $handler = Option::fromValue($this->handlersOf($source)[0] ?? null);

        return $handler->flatMap(static fn (HandlerNode $found): Option => $found->trigger);
    }

    /**
     * Every GLOBAL SCOPE of the script, in their order.
     *
     * @return list<GlobalScopeNode>
     */
    public function globalScopes(): array
    {
        $scopes = array_filter($this->lines, static fn (ScriptNode $line): bool => $line instanceof GlobalScopeNode);

        return array_values($scopes);
    }

    /**
     * The scope the LOCAL SCOPE above the handler names, else the one of the script; none when neither names one.
     *
     * @param  HandlerNode  $handler
     * @return Option<string>
     */
    public function scopeNameOf(HandlerNode $handler): Option
    {
        $local = $this->localScopeOf($handler)->getOrElse(null);
        $global = $this->globalScopes()[0] ?? null;
        $chosen = $local ?? $global;

        return Option::fromValue($chosen)->map(static fn (LocalScopeNode|GlobalScopeNode $scope): string => $scope->scope);
    }

    /**
     * The LOCAL SCOPE that stands above the handler, with nothing else between them; none without one.
     *
     * @param  HandlerNode  $handler
     * @return Option<LocalScopeNode>
     */
    public function localScopeOf(HandlerNode $handler): Option
    {
        $before = array_filter($this->items(), static fn (ScriptNode $item): bool => $item->line < $handler->line);

        return Option::fromValue(array_last($before))->flatMap(self::asLocalScope(...));
    }

    /**
     * Every line at the top of the script and every handler, in the order they stand.
     *
     * @return list<ScriptNode>
     */
    public function items(): array
    {
        $items = [
            ...$this->lines,
            ...$this->handlers,
        ];

        usort($items, static fn (ScriptNode $first, ScriptNode $second): int => $first->line <=> $second->line);

        return $items;
    }

    /**
     * The scope the handler runs in; none when it names none or one the journal does not have.
     *
     * @param  HandlerNode  $handler
     * @return Option<RegisteredScope>
     */
    public function scopeOf(HandlerNode $handler): Option
    {
        return $this->scopeNameOf($handler)->flatMap($this->names->scopeOf(...));
    }

    /**
     * The blocks of the handlers, each with the scope and the trigger it runs for; a handler that names no scope makes
     * none, as it runs for nobody.
     *
     * @return list<BlockNode>
     */
    public function blocks(): array
    {
        $blocks = array_map($this->blocksOf(...), $this->handlers);

        return array_merge(...$blocks);
    }

    /**
     * Whether a handler runs for nobody, as neither it nor the script names a scope.
     */
    public function hasHandlerWithoutScope(): bool
    {
        return array_any($this->handlers, fn (HandlerNode $handler): bool => $this->scopeNameOf($handler)->isEmpty());
    }

    /**
     * The line as a LOCAL SCOPE; none for any other line.
     *
     * @param  ScriptNode  $item
     * @return Option<LocalScopeNode>
     */
    private static function asLocalScope(ScriptNode $item): Option
    {
        if (! $item instanceof LocalScopeNode) {
            return None::create();
        }

        return new Some($item);
    }

    /**
     * The block of the handler in the scope it runs in, or none when it names no scope or no known trigger.
     *
     * @param  HandlerNode  $handler
     * @return list<BlockNode>
     */
    private function blocksOf(HandlerNode $handler): array
    {
        $scope = $this->scopeOf($handler);
        $blocks = $scope->map(static fn (RegisteredScope $found): array => $handler->blocksIn($found->name()));

        return $blocks->getOrElse([]);
    }
}
