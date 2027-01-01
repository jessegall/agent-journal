<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Play;

use App\Engine\Options\Some;
use Illuminate\Filesystem\Filesystem;

/**
 * Writes the small pages of the door from their files, each with its one script named by its digest.
 */
final readonly class PlayPages
{
    private const string FOLDER = __DIR__.'/../../../resources/play/';

    public function __construct(private Filesystem $files) {}

    /**
     * The page of the door: the line above the screen, its frame, and the form that sends the frame's one-time code once
     * the browser showed it keeps the wall.
     */
    public function page(string $ticket, string $journalOrigin): PlayAnswer
    {
        $script = $this->script('page.js');

        $content = strtr($this->files->get(self::FOLDER.'page.html'), [
            '{{ title }}' => e(__('artifacts.play.title')),
            '{{ line }}' => e(__('artifacts.play.line')),
            '{{ stop }}' => e(__('artifacts.play.stop')),
            '{{ wait }}' => e(__('artifacts.play.making')),
            '{{ unfit }}' => e(__('artifacts.play.browser')),
            '{{ ticket }}' => e($ticket),
            '{{ journal }}' => e($journalOrigin),
            '{{ of }}' => hash('sha256', $ticket),
            '{{ script }}' => $script,
        ]);

        $headers = PlayHeaders::page($this->hashOf($script), $journalOrigin);

        return new PlayAnswer(PlayAnswer::HTTP_OK, $headers, new Some($content));
    }

    /**
     * A frame that says to the door's page whether it could call the door.
     */
    public function probe(string $doorOrigin, bool $isWalled, string $journalOrigin): PlayAnswer
    {
        $script = $this->script('probe.js');
        $content = strtr($this->files->get(self::FOLDER.'probe.html'), ['{{ script }}' => $script]);
        $ping = "{$doorOrigin}/play/probe/ping";
        $headers = PlayHeaders::probe($this->hashOf($script), $ping, $isWalled, $journalOrigin);

        return new PlayAnswer(PlayAnswer::HTTP_OK, $headers, new Some($content));
    }

    /**
     * A script as it stands between the tags, which its digest is taken over.
     */
    private function script(string $name): string
    {
        return rtrim($this->files->get(self::FOLDER.$name), "\n");
    }

    /**
     * @param  string  $script
     * @return string
     */
    private function hashOf(string $script): string
    {
        return 'sha256-'.base64_encode(hash('sha256', $script, true));
    }
}
