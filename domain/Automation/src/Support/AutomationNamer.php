<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use Domain\Automation\Contracts\Action;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;

/**
 * Names an automation from what it does, for one nobody gave a name.
 */
#[Scoped]
final readonly class AutomationNamer
{
    /**
     * The most characters taken from the words an action works with.
     */
    private const int WORD_CHARACTER_LIMIT = 80;

    /**
     * The fields whose words say best what an action does, the clearest first.
     *
     * @var list<string>
     */
    private const array TELLING_FIELDS = ['title', 'role', 'text', 'work'];

    public function __construct(private ActionRegistry $actions) {}

    /**
     * The name of the draft: the one it was given, or else one from what it does; empty while neither is known.
     */
    public function nameOf(DraftDefinition $definition): string
    {
        $given = $definition->title();

        if ($given !== '') {
            return $given;
        }

        foreach ($definition->actionKey() as $key) {
            return $this->nameFor($key, $definition->input(self::TELLING_FIELDS));
        }

        return '';
    }

    /**
     * The first line of the words the action works with, or else the label of the action.
     *
     * @param  string  $key
     * @param  array<string, string>  $input
     * @return string
     */
    public function nameFor(string $key, array $input): string
    {
        foreach (self::TELLING_FIELDS as $field) {
            $line = Str::of($input[$field] ?? '')->trim()->before("\n")->squish();

            if ($line->isNotEmpty()) {
                return $line->limit(self::WORD_CHARACTER_LIMIT, '…')->toString();
            }
        }

        return $this->actions->available($key)
            ->map(static fn (Action $action): string => $action->describe()->label)
            ->getOrElse('');
    }
}
