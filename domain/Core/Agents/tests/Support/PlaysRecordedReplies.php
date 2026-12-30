<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\RecordedDriver;

/**
 * Plays a recorded turn of Claude on a message of the test.
 */
trait PlaysRecordedReplies
{
    /**
     * The question the recorded driver answers with apple.
     */
    private const string QUESTION = 'Reply with exactly the word: apple';

    /**
     * The recording of the driver that answers the question.
     */
    private const string RECORDING = 'claude-stream-json-effort-low.jsonl';

    /**
     * The question the resumed conversation was recorded with, answered with apple again.
     */
    private const string RESUMED_QUESTION = 'Which fruit word did you reply with first? Reply with that one word only.';

    /**
     * The recording whose second start resumes its conversation.
     */
    private const string RESUMED_RECORDING = 'claude-stream-json.jsonl';

    /**
     * The recorded driver, with the prompt it was recorded with replaced by the prompt the agent is shown now.
     */
    private function driverShowing(string $recording, string $recordedPrompt, string $prompt): RecordedDriver
    {
        return $this->driverPlaying($this->recordingNamed($recording), $recordedPrompt, $prompt);
    }

    /**
     * The lines of the recording.
     */
    private function recordingNamed(string $name): string
    {
        return File::get(base_path("tests/Recordings/Drivers/{$name}"));
    }

    /**
     * The driver of the recorded lines, with the prompt they were recorded with replaced by the one the agent is shown now.
     */
    private function driverPlaying(string $recorded, string $recordedPrompt, string $prompt): RecordedDriver
    {
        $shown = str_replace(self::asRecorded($recordedPrompt), self::asRecorded($prompt), $recorded);
        $path = storage_path('framework/testing/recording-'.uniqid());

        File::put($path, $shown);

        $this->beforeApplicationDestroyed(static fn () => File::delete($path));

        return RecordedDriver::fromFile($path);
    }

    /**
     * The recorded driver that goes on with the conversation it began before its container was gone.
     */
    private function driverResuming(string $prompt): RecordedDriver
    {
        $start = Str::before($this->recordingNamed(self::RECORDING), "\n");
        $resumed = Str::after($this->recordingNamed(self::RESUMED_RECORDING), '--resume');

        $startResuming = str_replace(['--session-id', '"first"'], ['--resume', '"resumed"'], $start);
        // A resumed run nobody watches also allows another account, as its last argument.
        $startResuming = str_replace(']"}', ', \\"--allow-account-switch\\"]"}', $startResuming);

        return $this->driverPlaying($startResuming."\n".Str::after($resumed, "\n"), self::RESUMED_QUESTION, $prompt);
    }

    /**
     * The message as the agent is shown it: the line naming its inbox, its id and its writer above its text.
     */
    private static function presented(string $inboxId, string $messageId, string $text): string
    {
        $origin = __('agents.messages.text.origin', [
            'inbox' => $inboxId,
            'message' => $messageId,
            'writer' => __('agents.messages.text.user', ['name' => 'Tester']),
            'about' => '',
        ]);

        return $origin."\n\n".$text;
    }

    /**
     * The text as a recording holds it: written into a JSON line that is itself written into the recording's JSON.
     */
    private static function asRecorded(string $text): string
    {
        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;
        $inLine = substr(json_encode($text, $flags), 1, -1);

        return substr(json_encode($inLine, $flags), 1, -1);
    }
}
