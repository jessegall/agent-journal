<?php

declare(strict_types=1);

namespace Tests\PageActions;

use App\Engine\Data\JournalDto;
use Illuminate\Support\Str;

/**
 * An action a page offers, as the browser sends it: its address, what it sends, and the props the page asks for itself.
 */
final class PressedAction extends JournalDto
{
    /**
     * @param  string  $method
     * @param  string  $href
     * @param  array<string, mixed>  $values
     * @param  list<string>  $only
     */
    public function __construct(
        public readonly string $method,
        public readonly string $href,
        public readonly array $values = [],
        public readonly array $only = [],
    ) {}

    /**
     * The name of the command or the route the action runs, by which one of a kind is told from the others.
     */
    public function name(): string
    {
        $path = (string) parse_url($this->href, PHP_URL_PATH);

        if (Str::startsWith($path, '/actions/')) {
            return explode('/', $path)[2];
        }

        $words = array_filter(explode('/', $path), static fn (string $part): bool => ! Str::isUlid($part));

        return Str::upper($this->method).' /'.implode('/', $words);
    }
}
