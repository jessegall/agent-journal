<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Options\Option;
use App\Engine\Shell\Dto\BackgroundEnd;

/**
 * The ends of background commands that Claude reports in its prompts.
 */
final readonly class BackgroundNotice
{
    /**
     * The fields in a notice that describe the end of a background command.
     */
    private const string NOTICE = '~<task-notification>.*?<tool-use-id>(?<call>[^<]+)</tool-use-id>.*?'
        .'(?:<status>(?<status>[^<]*)</status>.*?)?<summary>(?<summary>[^<]*)</summary>.*?</task-notification>~s';

    /**
     * The statuses of a command Claude stopped.
     */
    private const array STOPPED = ['killed', 'stopped'];

    /**
     * The ends reported in a prompt, in order.
     *
     * @param  string  $prompt
     * @return list<BackgroundEnd>
     */
    public static function endsIn(string $prompt): array
    {
        preg_match_all(self::NOTICE, $prompt, $notices, PREG_SET_ORDER);

        return array_map(self::endOf(...), $notices);
    }

    /**
     * The end of one command from its notice.
     *
     * @param  array<string>  $notice
     * @return BackgroundEnd
     */
    private static function endOf(array $notice): BackgroundEnd
    {
        $status = trim($notice['status']);
        $summary = trim($notice['summary']);
        $isStopped = in_array($status, self::STOPPED, true);

        preg_match('~exit code (-?\d+)~', $summary, $code);

        $exitCode = Option::fromValue($code[1] ?? null)->map(intval(...));
        $driverCallId = trim($notice['call']);

        return BackgroundEnd::ofCommand($driverCallId, $summary, $isStopped, $exitCode);
    }
}
