<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Terminals/resources/terminal/lib/run-driver.sh')]
final class RunDriverScriptTest extends EngineTestCase
{
    private const string SCRIPT = '. domain/Terminals/resources/terminal/lib/run-driver.sh
start_value() { printf "%s\n" "$1" | jq -r --arg name "$2" ".[\$name] // \"\""; }
open_address() { printf "address %s\n" "$1"; }
open() { printf "open %s\n" "$*" > "$OPENED"; }
uname() { echo "$SYSTEM"; }
defaults() { echo settings; }
plutil() { printf "%s" "$HANDLERS"; }
open_new_chat "$1"
cat "$OPENED" 2> /dev/null || :';

    private const string CHOSEN = '[{"LSHandlerURLScheme":"https","LSHandlerRoleAll":"com.google.chrome"}]';

    private const string WAITING = '{"chatAddress":"http://journal.test/chats/1","waitingPage":"yes"}';

    private const string ALONE = '{"chatAddress":"http://journal.test/chats/1"}';

    #[TestWith(['Darwin', self::WAITING, self::CHOSEN, '', 'open -b com.google.chrome'])]
    #[TestWith(['Darwin', self::WAITING, '[]', '', 'open -b com.apple.Safari'])]
    #[TestWith(['Linux', self::WAITING, '[]', '', ''])]
    #[TestWith(['Darwin', self::ALONE, self::CHOSEN, '', 'address http://journal.test/chats/1'])]
    #[TestWith(['Darwin', self::WAITING, self::CHOSEN, '10.0.0.1 1 10.0.0.2 22', ''])]
    #[TestWith(['Darwin', self::ALONE, self::CHOSEN, '10.0.0.1 1 10.0.0.2 22', ''])]
    public function test_a_new_chat_brings_the_browser_forward_or_opens_its_page(
        string $system,
        string $values,
        string $handlers,
        string $connection,
        string $done,
    ): void {
        $opened = sys_get_temp_dir().'/opened-'.Str::random(8);
        $this->beforeApplicationDestroyed(static fn (): bool => File::delete($opened));

        $result = Process::path(base_path())
            ->env([
                'SYSTEM' => $system,
                'HANDLERS' => $handlers,
                'OPENED' => $opened,
                'SSH_CONNECTION' => $connection,
                'SSH_TTY' => '',
                'JOURNAL_BUNDLE' => base_path('domain/Terminals/resources/terminal'),
            ])
            ->run(['/bin/sh', '-c', self::SCRIPT, 'sh', $values]);

        $this->assertSame([0, $done], [$result->exitCode(), trim($result->output())], $result->errorOutput());
    }
}
