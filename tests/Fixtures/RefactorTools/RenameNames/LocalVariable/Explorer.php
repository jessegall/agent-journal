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
        $frontier = $routes;
        $walked = [];

        while ($frontier !== []) {
            $walked[] = array_shift($frontier);
        }

        return $walked;
    }
}
