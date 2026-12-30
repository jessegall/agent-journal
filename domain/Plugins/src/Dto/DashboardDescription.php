<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Support\DeclaredValue;

/**
 * What a plugin says of its dashboard: its title, the command that prints it, and how often it is made by itself.
 */
final readonly class DashboardDescription
{
    private const int TITLE_LIMIT = 40;

    /**
     * The shortest and the longest time between two dashboards made by themselves, in minutes.
     */
    private const int SHORTEST_MINUTE_LIMIT = 15;

    private const int LONGEST_MINUTE_LIMIT = 7 * 24 * 60;

    private const array KNOWN_FIELDS = ['title', 'command', 'everyMinutes'];

    /**
     * @param  string  $title
     * @param  non-empty-list<string>  $command
     * @param  Option<int>  $everyMinutes  none for one made after a check and on Refresh alone
     */
    private function __construct(
        public string $title,
        public array $command,
        public Option $everyMinutes = new None(),
    ) {}

    /**
     * The dashboard as the manifest declares it; refused with a field the journal does not know, or a title, a command
     * or a number of minutes of another shape.
     */
    public static function declared(mixed $declared): self
    {
        $fields = is_array($declared) ? $declared : [];
        $everyMinutes = Option::fromValue($fields['everyMinutes'] ?? null);

        $isDeclared = array_diff(array_keys($fields), self::KNOWN_FIELDS) === []
            && DeclaredValue::isText($fields['title'] ?? null, self::TITLE_LIMIT)
            && DeclaredValue::isCommand($fields['command'] ?? null)
            && ! in_array(PluginToolDescription::CHANGES, $fields['command'], true)
            && $everyMinutes->filterNot(self::isInterval(...))->isEmpty();

        if (! $isDeclared) {
            throw PluginRefused::invalidDashboard();
        }

        /**
         * @var non-empty-list<string> $command
         */
        $command = $fields['command'];

        return new self($fields['title'], $command, $everyMinutes);
    }

    /**
     * Whether the command reads the files of the project.
     */
    public function readsProject(): bool
    {
        return str_contains(implode(' ', $this->command), PluginToolDescription::PROJECT);
    }

    /**
     * Whether the value is a number of minutes the journal can wait between two dashboards.
     */
    private static function isInterval(mixed $minutes): bool
    {
        return is_int($minutes) && $minutes >= self::SHORTEST_MINUTE_LIMIT && $minutes <= self::LONGEST_MINUTE_LIMIT;
    }
}
