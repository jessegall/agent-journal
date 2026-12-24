<?php

declare(strict_types=1);

namespace App\Engine\Health\Support;

/**
 * The starts of the addresses programs call. Every other address is one a browser opens.
 */
final readonly class MachinePath
{
    /**
     * What a terminal calls again and again to know whether work waits for it.
     */
    public const string TERMINALS = '/hooks/journal/';

    /**
     * What the program of an agent calls at each step it takes, beside those of its terminal.
     */
    public const string AGENT_STEPS = '/hooks/';

    /**
     * Every address a program calls. A tool may wait as long as its work takes, so tools count nowhere.
     *
     * @var list<string>
     */
    public const array ALL = [
        '/hooks/',
        '/shell-',
        '/file-changes',
        '/folder-work/',
        '/terminal/',
        '/mcp',
        '/agent/mcp',
        '/journal-links/',
        '/broadcasting/',
        '/up',
    ];
}
