<?php

declare(strict_types=1);

namespace App\Http\Pages\ChildPages;

use Illuminate\Http\Request;
use Inertia\Support\Header;

/**
 * The props a partial visit requests, read from and written back to its Inertia header: the names it gives itself
 * and the child page placeholder, which carries the address the browser shows.
 */
final readonly class RequestedProps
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
     * Puts the child page's properties where the placeholder stood, beside the names the visit gave itself; with
     * neither, the whole page is sent.
     *
     * @param  list<string>  $childProperties
     */
    public function fillPlaceholderWith(array $childProperties): void
    {
        $unique = array_unique([...$this->namedProps(), ...$childProperties]);
        $props = array_values($unique);

        if ($props === []) {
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
}
