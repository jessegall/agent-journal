<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameNames\LocalVariable;

final class Explorer
{
    /**
     * The routes left to walk, in the order they are found.
     *
     * @param  list<string>  $routes
     * @return list<string>
     */
    public function walk(array $routes): array
    {
        $unvisited = $routes;
        $walked = [];

        while ($unvisited !== []) {
            $walked[] = array_shift($unvisited);
        }

        return $walked;
    }
}
