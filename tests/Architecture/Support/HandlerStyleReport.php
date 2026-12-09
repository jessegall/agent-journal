<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureTester;

/**
 * Counts each handler finding under its project path, independently of its line number.
 */
final class HandlerStyleReport
{
    /**
     * @param  list<string>  $folders
     * @return array<string, array<string, int>>
     */
    public static function in(array $folders): array
    {
        $root = dirname(__DIR__, 3).'/';
        $counts = [];

        foreach (ArchitectureTester::findingsInFolders(HandlerStyleScan::class, $folders) as $path => $findings) {
            $file = str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;

            foreach ($findings as $finding) {
                $subject = $file.': '.$finding['subject'];
                $rule = $finding['rule'];
                $counts[$rule][$subject] = ($counts[$rule][$subject] ?? 0) + 1;
            }
        }

        foreach ($counts as &$findings) {
            ksort($findings);
        }

        return $counts;
    }
}
