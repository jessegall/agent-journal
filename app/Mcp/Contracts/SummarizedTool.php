<?php

declare(strict_types=1);

namespace App\Mcp\Contracts;

/**
 * A journal tool that sums up its output in a few words, such as 3 results.
 */
interface SummarizedTool
{
    /**
     * The output in a few words.
     *
     * @param  string  $output  the text the tool gave back
     * @return string
     */
    public function summaryOf(string $output): string;
}
