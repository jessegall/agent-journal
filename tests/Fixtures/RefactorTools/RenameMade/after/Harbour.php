<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameMade;

/**
 * A harbour that asks for its lantern in three ways.
 */
final class Harbour
{
    /**
     * Lights the lantern, however it is asked for; what it asks for by a name nobody knows stays as it is.
     */
    public function open(object $shelf, string $name): void
    {
        $this->domain(Lantern::class)->light();
        $shelf->make(Lantern::class)->light();
        $shelf->make($name)->burn();
    }

    /**
     * An object of the class.
     *
     * @template TPart of object
     *
     * @param  class-string<TPart>  $part
     * @return TPart
     */
    private function domain(string $part): object
    {
        return new $part();
    }
}
