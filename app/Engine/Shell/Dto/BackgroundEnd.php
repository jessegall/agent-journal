<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Options\Option;

/**
 * The end of a shell command its driver moved to the background, as the driver tells the agent of it.
 */
final readonly class BackgroundEnd
{
    /**
     * The words a driver's notice of an ended background command is made of.
     */
    private const string NOTICE = '~<task-notification>.*?<tool-use-id>(?<call>[^<]+)</tool-use-id>.*?'
        .'<summary>(?<summary>[^<]*)</summary>.*?</task-notification>~s';

    /**
     * @param  string  $driverCallId  the driver's id of the tool call that ran the command
     * @param  Option<int>  $exitCode  none when the notice names no code
     * @param  string  $summary  what the driver says of its end
     */
    public function __construct(public string $driverCallId, public Option $exitCode, public string $summary) {}

    /**
     * The ends of background commands the prompt tells of, in order; none in a prompt the user wrote.
     *
     * @param  string  $prompt
     * @return list<self>
     */
    public static function allIn(string $prompt): array
    {
        preg_match_all(self::NOTICE, $prompt, $notices, PREG_SET_ORDER);

        return array_map(static fn (array $notice): self => new self(
            trim($notice['call']),
            Option::fromValue(preg_match('~exit code (-?\d+)~', $notice['summary'], $code) ? (int) $code[1] : null),
            trim($notice['summary']),
        ), $notices);
    }
}
