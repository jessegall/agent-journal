<?php

declare(strict_types=1);

use Domain\Scripts\Language\ScriptRegistry;
use Illuminate\Container\Container;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Writes AS after the trigger of every block of every script and revision, with the name its values had before a
 * block named them itself (hook or event), and gives every compiled block that name.
 */
return new class extends Migration
{
    /**
     * @return void
     */
    public function up(): void
    {
        $registry = Container::getInstance()->make(ScriptRegistry::class);
        $names = [];

        foreach ($registry->triggers() as $trigger) {
            $names[$trigger->key()] = $trigger->valuesName();
            $names[$trigger->name()] = $trigger->valuesName();
        }

        DB::table('script_revisions')->get(['id', 'source', 'compiled'])->each(fn (stdClass $revision) => $this->nameRevision($revision, $names));

        DB::table('scripts')->get(['id', 'source'])->each(fn (stdClass $script) => $this->nameScript($script, $names));
    }

    /**
     * Writes the names in the source and the compiled script of the revision.
     *
     * @param  stdClass  $revision
     * @param  array<string, string>  $names
     * @return void
     */
    private function nameRevision(stdClass $revision, array $names): void
    {
        DB::table('script_revisions')->where('id', $revision->id)->update([
            'source' => $this->namedSource($revision, $names),
            'compiled' => $this->namedCompiled($revision->compiled, $names),
        ]);
    }

    /**
     * Writes the names in the source of the script.
     *
     * @param  stdClass  $script
     * @param  array<string, string>  $names
     * @return void
     */
    private function nameScript(stdClass $script, array $names): void
    {
        DB::table('scripts')->where('id', $script->id)->update(['source' => $this->namedSource($script, $names)]);
    }

    /**
     * The source of the script with AS and the old name after every ON line that has none.
     *
     * @param  stdClass  $script
     * @param  array<string, string>  $names
     * @return string
     */
    private function namedSource(stdClass $script, array $names): string
    {
        return (string) preg_replace_callback(
            '/^(\s*ON\s+)([A-Za-z_][A-Za-z0-9_]*)(\s*)$/m',
            static fn (array $match): string => "{$match[1]}{$match[2]} AS ".($names[$match[2]] ?? 'event'),
            (string) $script->source,
        );
    }

    /**
     * The compiled script with the name its values had on every block that has none.
     *
     * @param  string|null  $compiled
     * @param  array<string, string>  $names
     * @return string|null
     */
    private function namedCompiled(string|null $compiled, array $names): string|null
    {
        $script = json_decode((string) $compiled, true);

        if (! is_array($script) || ! is_array($script['blocks'] ?? null)) {
            return $compiled;
        }

        foreach ($script['blocks'] as $index => $block) {
            $script['blocks'][$index]['valuesName'] ??= self::valuesNameOf($block, $names);
        }

        return (string) json_encode($script);
    }

    /**
     * The name the values of a compiled block had: the one its trigger names, or event for a block without one.
     *
     * @param  mixed  $block
     * @param  array<string, string>  $names
     * @return string
     */
    private static function valuesNameOf(mixed $block, array $names): string
    {
        $trigger = is_array($block) ? $block['trigger'] ?? null : null;

        if (is_string($trigger)) {
            return $names[$trigger] ?? 'event';
        }

        return 'event';
    }
};
