<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;
use Override;

/**
 * What the hook script of a provider plays back to its driver: what it prints and the code it ends with.
 *
 * @implements Arrayable<string, bool|int|string>
 */
final class ScriptReply extends JournalDto implements Arrayable, JsonSerializable
{
    /**
     * @param  int  $exitCode
     * @param  Option<string>  $stdout
     * @param  Option<string>  $stderr
     * @param  bool  $isHeld  whether it refuses a tool of an agent held to talking, which a panic never drops
     */
    public function __construct(
        public readonly int $exitCode = 0,
        public readonly Option $stdout = new None(),
        public readonly Option $stderr = new None(),
        public readonly bool $isHeld = false,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toArray(): array
    {
        $printed = [];

        foreach ($this->stdout as $text) {
            $printed['stdout'] = $text;
        }

        foreach ($this->stderr as $text) {
            $printed['stderr'] = $text;
        }

        $reply = [
            ...$printed,
            'exitCode' => $this->exitCode,
        ];

        // Last, as the script reads a reply without it by its end.
        if ($this->isHeld) {
            $reply['held'] = true;
        }

        return $reply;
    }

    /**
     * {@inheritDoc}
     *
     * @return array<string, bool|int|string>
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
