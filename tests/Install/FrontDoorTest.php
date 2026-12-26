<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;

/**
 * Where everybody reaches the journal, nobody holds a request of the app by sending it slowly.
 */
#[ScriptTest('.docker/web/Caddyfile')]
final class FrontDoorTest extends EngineTestCase
{
    private const string CUSTOM_SERVER = '.docker/web/Caddyfile';

    private const string CLUSTER = 'installer/helm/journal/files/Caddyfile';

    #[TestWith([self::CUSTOM_SERVER, [':54700', ':54707', '{$JOURNAL_SITE}']])]
    #[TestWith([self::CLUSTER, [':54708', ':54707']])]
    public function test_each_public_port_cuts_off_who_sends_a_form_or_a_file_too_slowly(
        string $file,
        array $publicPorts,
    ): void {
        $settings = File::get(base_path($file));

        foreach ($publicPorts as $port) {
            $this->assertMatchesRegularExpression('/^\s*import visitors$/m', self::blockOf($port, $settings), $port);
        }

        $limit = '/^\ttimeouts \{\s*read_timeout [1-9]\d*s [1-9]\d*\s*\}/m';

        $this->assertMatchesRegularExpression($limit, self::blockOf('(visitors)', $settings));
    }

    #[TestWith([self::CUSTOM_SERVER])]
    #[TestWith([self::CLUSTER])]
    public function test_a_sender_who_is_cut_off_does_not_close_the_app_for_everybody(string $file): void
    {
        $this->assertDoesNotMatchRegularExpression('/^\s*(fail_duration|max_fails)\b/m', File::get(base_path($file)));
    }

    #[TestWith([self::CUSTOM_SERVER])]
    #[TestWith([self::CLUSTER])]
    public function test_the_app_gets_a_form_once_its_first_part_came_in(string $file): void
    {
        $this->assertMatchesRegularExpression('/^\s*request_buffers 1MiB$/m', File::get(base_path($file)));
    }

    #[TestWith([self::CUSTOM_SERVER])]
    #[TestWith([self::CLUSTER])]
    public function test_the_hooks_around_tools_go_to_rust_and_to_the_app_while_that_takes_none(string $file): void
    {
        $settings = File::get(base_path($file));

        $events = '/@tool_hooks \{\s+path \/hooks\/\*\s+header (\S+) PreToolUse\s+header \1 PostToolUse\s+\}/';
        $program = '/reverse_proxy (@tool_hooks )?hooks:54711 \{[^{}]*health_uri \/takes-hooks\s[^{}]*health_status 204\s/';
        $app = '/handle_errors 503 \{\s+handle @tool_hooks \{\s+(import app|reverse_proxy app:54706 \{)\s/';

        $this->assertMatchesRegularExpression($events, $settings);
        $this->assertMatchesRegularExpression($program, $settings);
        $this->assertMatchesRegularExpression($app, $settings);
    }

    #[TestWith([self::CUSTOM_SERVER])]
    #[TestWith([self::CLUSTER])]
    public function test_a_hook_rust_does_not_take_still_reaches_the_app_whole(string $file): void
    {
        $settings = File::get(base_path($file));

        $program = Str::match('/hooks:54711 \{([^{}]*)/', $settings);
        $imported = Str::match('/import (\S+)/', $program);

        $read = $imported === '' ? $program : $program.self::blockOf("({$imported})", $settings);

        $this->assertNotSame('', $program);
        $this->assertStringNotContainsString('request_buffers', $read);
    }

    /**
     * What the file says between the braces of the block with the name.
     */
    private static function blockOf(string $name, string $settings): string
    {
        return Str::match('/^'.preg_quote($name, '/').' \{\n(.+?)^\}/ms', $settings);
    }
}
