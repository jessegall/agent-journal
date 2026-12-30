<?php

declare(strict_types=1);
use Domain\Profiles\Exceptions\ProfileRefused;
use Fake\Data\PayloadData;

final class HeaderValue
{
    private const string HEADER = 'Bearer token';

    private const string UNUSED = 'Secret program value';

    private const string PRIVATE_LABEL = 'Private program value';

    private const string PLAIN_NAME = '~^[a-z][a-z0-9_]*$~D';

    public const string SETTING = 'engine.journal_name';

    private const string DRIVER = 'redis';

    public const string DISCOVERY = 'info/refs';

    public const string API_HOST = 'api.github.com';

    public const string SHARED_LABEL = 'Shared visible label';

    public function headers(): array
    {
        return ['Authorization' => self::HEADER];
    }

    public function label(): array
    {
        return ['label' => Other::UNUSED, 'title' => self::SHARED_LABEL];
    }

    public function options(): array
    {
        return ['label' => 'Internal option name'];
    }

    public function refusal(): object
    {
        return new ProfileRefused('example.code', 'Choose a different option.');
    }

    public function payload(): object
    {
        return new PayloadData('Human');
    }

    public function matches(string $name, string $setting, string $driver, string $path, string $host): bool
    {
        return preg_match(self::PLAIN_NAME, $name) === 1
            && $setting === self::SETTING
            && in_array(self::DRIVER, [$driver], true)
            && $path === self::DISCOVERY
            && $host === self::API_HOST;
    }

    public function send(object $request): void
    {
        $request->header('Authorization', 'Bearer example value');
        $request->send(['label' => 'Internal request value']);
        $request->send(['label' => self::PRIVATE_LABEL]);
        $request->send(label: 'Value sent to server');
    }

    public function run(object $process): void
    {
        $process->run('Build output now');
        $process->run('JOURNAL_RUNS_COMMIT=abc123');
    }

    public function hook(object $hook): bool
    {
        return $hook->select('SendMessage') || $hook->select('Bash');
    }

    public function title(object $process, string $value): bool
    {
        $process->run('Build output now');

        return in_array($value, ['Special program value'], true);
    }
}
