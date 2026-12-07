<?php

declare(strict_types=1);

namespace App\Http\ChildPages;

use Illuminate\Http\Request;
use Inertia\Support\Header;

/**
 * The props a partial visit requests, read from and written back to its Inertia header: the names it gives itself
 * and the child page placeholder, which carries the address the browser shows.
 */
final readonly class PartialReloadHeader
{
    private function __construct(private Request $request) {}

    public static function of(Request $request): self
    {
        return new self($request);
    }

    public function holdsPlaceholder(): bool
    {
        return $this->placeholders() !== [];
    }

    /**
     * The address the browser shows, which the placeholder carries after its colon.
     */
    public function shownAddress(): string
    {
        $placeholder = $this->placeholders()[0];

        return substr($placeholder, strlen(ChildPageVisit::PROPERTIES_PLACEHOLDER) + 1);
    }

    /**
     * Requests the destination's missing properties beside any the visit names.
     *
     * @param  list<string>  $properties
     */
    public function fillPlaceholderWith(array $properties): void
    {
        $unique = array_unique([...$this->namedProps(), ...$properties]);
        $props = array_values($unique);

        if (! $this->hasProperties($props)) {
            $props = [ChildPageVisit::PROPERTIES_PLACEHOLDER];
        }

        $this->request->headers->set(Header::PARTIAL_ONLY, implode(',', $props));
    }

    /** Keeps explicitly named properties or requests the whole page. */
    public function keepNamedProps(): void
    {
        $props = $this->namedProps();

        if (! $this->hasProperties($props)) {
            $this->request->headers->remove(Header::PARTIAL_ONLY);

            return;
        }

        $this->request->headers->set(Header::PARTIAL_ONLY, implode(',', $props));
    }

    /**
     * @return list<string>
     */
    private function namedProps(): array
    {
        return array_values(array_diff($this->all(), $this->placeholders()));
    }

    /**
     * @return list<string>
     */
    private function placeholders(): array
    {
        return array_values(array_filter($this->all(), $this->isPlaceholder(...)));
    }

    private function isPlaceholder(string $name): bool
    {
        return str_starts_with($name, ChildPageVisit::PROPERTIES_PLACEHOLDER.':');
    }

    /**
     * @return list<string>
     */
    private function all(): array
    {
        $header = (string) $this->request->headers->get(Header::PARTIAL_ONLY);

        return array_values(array_filter(explode(',', $header)));
    }

    /** @phpstan-assert-if-true !array{} $props */
    private function hasProperties(mixed $props): bool
    {
        return ! ($props === []);
    }
}
