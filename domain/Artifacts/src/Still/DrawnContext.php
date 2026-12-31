<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * The markers an element gets from the elements around it, each once.
 */
final readonly class DrawnContext
{
    /**
     * @param  array<string, array{string, string}>  $references  each as its property and id
     * @param  string  $signature  the same for the same markers
     */
    private function __construct(
        public array $references,
        private string $signature,
    ) {}

    /**
     * No markers.
     */
    public static function none(): self
    {
        return new self([], 'none');
    }

    /**
     * These markers and those given that name a marker of the screen.
     *
     * @param  list<array{string, string}>  $references
     * @param  DrawnWalk  $walk
     * @return self
     */
    public function with(array $references, DrawnWalk $walk): self
    {
        $added = [];

        foreach ($references as [$property, $id]) {
            $key = "{$property} {$id}";

            if (! isset($this->references[$key]) && $walk->isMarker($id)) {
                $added[$key] = [$property, $id];
            }
        }

        if ($added === []) {
            return $this;
        }

        $all = [...$this->references, ...$added];

        ksort($all);

        return new self($all, md5(implode("\n", array_keys($all))));
    }

    /**
     * The key of the element with these markers, different for any other.
     */
    public function keyOf(StillElement $element): string
    {
        return spl_object_id($element).':'.$this->signature;
    }
}
