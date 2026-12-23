<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Options\Option;

/**
 * The end of a shell command its driver moved to the background, as the driver reports it to the agent.
 */
final readonly class BackgroundEnd
{
    /**
     * The words a driver's notice of an ended background command is made of.
     */
    private const string NOTICE = '~<task-notification>.*?<tool-use-id>(?<call>[^<]+)</tool-use-id>.*?'
        .'(?:<status>(?<status>[^<]*)</status>.*?)?<summary>(?<summary>[^<]*)</summary>.*?</task-notification>~s';

    /**
     * The statuses of a command that was stopped and did not end by itself.
     */
    private const array STOPPED = ['killed', 'stopped'];

    /**
     * @param  string  $driverCallId  the driver's id of the tool call that ran the command
     * @param  Option<int>  $exitCode  none when the notice names no code
     * @param  string  $summary  what the driver says of its end
     * @param  bool  $isStopped  whether the driver stopped it, so programs it started may still run
     */
    public function __construct(
        public string $driverCallId,
        public Option $exitCode,
        public string $summary,
        public bool $isStopped,
    ) {}

    /**
     * The ends of background commands the prompt names, in order; none in a prompt the user wrote.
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
            in_array(trim($notice['status']), self::STOPPED, true),
        ), $notices);
    }
}
