<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Enums\ExtensionStepState;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One step of an install as the screen draws it.
 */
#[TypeScript]
final class ExtensionStepData extends JournalData
{
    /**
     * @param  string  $name
     * @param  ExtensionStepState  $state
     * @param  Option<string>  $note
     * @param  Option<string>  $took
     */
    public function __construct(
        public readonly string $name,
        public readonly ExtensionStepState $state,
        public readonly Option $note = new None(),
        public readonly Option $took = new None(),
    ) {}

    /**
     * The step where it stands now, with how long it took once it is done.
     *
     * @param  string  $name
     * @param  ExtensionStepState  $state
     * @param  Option<string>  $took
     * @return self
     */
    public static function at(string $name, ExtensionStepState $state, Option $took = new None()): self
    {
        return self::from([
            'name' => $name,
            'state' => $state,
            'took' => $took,
        ]);
    }

    /**
     * The step it failed at, with why.
     *
     * @param  string  $name
     * @param  Option<string>  $note
     * @return self
     */
    public static function failedAt(string $name, Option $note = new None()): self
    {
        return self::from([
            'name' => $name,
            'state' => ExtensionStepState::Failed,
            'note' => $note,
        ]);
    }
}
