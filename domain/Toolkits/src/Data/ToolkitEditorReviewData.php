<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A toolkit as it is filled in now, as the server reviewed it: its key, the commands it gives, why it cannot be saved, and
 * the fingerprint a Save sends back.
 */
#[TypeScript]
final class ToolkitEditorReviewData extends JournalData
{
    /**
     * @param  string  $requested  the name and the pins it reviewed, to tell it from an older one
     * @param  string  $key
     * @param  list<string>  $commands
     * @param  Option<string>  $problem  none when it can be saved
     * @param  Option<string>  $preview  none while it cannot be saved
     */
    public function __construct(
        public readonly string $requested,
        public readonly string $key,
        public readonly array $commands,
        public readonly Option $problem,
        public readonly Option $preview,
    ) {}

    /**
     * The review of the name and the pins, with neither a problem nor a preview yet.
     *
     * @param  string  $requested
     * @param  string  $key
     * @param  list<string>  $commands
     * @return self
     */
    public static function of(string $requested, string $key, array $commands): self
    {
        return self::from([
            'requested' => $requested,
            'key' => $key,
            'commands' => $commands,
        ]);
    }

    /**
     * The review with why the toolkit cannot be saved.
     */
    public function withProblem(string $problem): self
    {
        return self::from([
            ...$this->all(),
            'problem' => $problem,
        ]);
    }

    /**
     * The review with the fingerprint the toolkit is saved with.
     */
    public function withPreview(string $preview): self
    {
        return self::from([
            ...$this->all(),
            'preview' => $preview,
        ]);
    }
}
