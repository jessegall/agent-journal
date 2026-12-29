# Settings

A setting is a value that users change in the journal, under **Settings**, in the part of your domain. You say what it is
and what it starts with. The journal makes the field, keeps the value and gives it to your code.

For a value that belongs to one machine or server, such as an address, use a
[config file](#a-value-of-the-installation).

## Say what it is

Give the key a name in a constant, as you need it in more than one place. Begin it with the name of your domain.

**`src/BoxLabelsDomain.php`**, a part

```php
/**
 * The setting that says after how many days a printed label counts as gone.
 */
public const string DAYS_UNTIL_GONE = 'box_labels.days_until_gone';

#[Override]
public function settings(): array
{
    return [
        SettingDeclaration::number(
            self::DAYS_UNTIL_GONE,
            __('box_labels.settings.days_until_gone'),
            __('box_labels.settings.days_until_gone_line'),
            7,
            __('box_labels.settings.days'),
        ),
    ];
}
```

The order is: the key, the label, one line that explains it, the value it starts with, and the unit behind the field.

| Kind | Method of `App\Engine\Settings\SettingDeclaration` |
|---|---|
| a number | `number($key, $label, $line, $default, $unit)` |
| on or off | `switch($key, $label, $line, SettingGroup::Domain, $isOnByDefault)` |
| a text | `text($key, $label, $line, SettingGroup::Domain, $default, $unit)` |
| a list of numbers | `list($key, $label, $line, SettingGroup::Domain, $default, $unit)` |

`SettingGroup::Domain` puts it with your domain. An agent can change a number, a text or a list when a user asks for it,
but never a switch: only users change those.

## Read it

Ask for `Settings` in the constructor, or in the `handle()` of a job:

```php
use App\Engine\Settings\Contracts\Settings;

public function handle(CommandBus $commands, Settings $settings): void
{
    $before = now()->subDays($settings->numberOf(BoxLabelsDomain::DAYS_UNTIL_GONE));
```

`numberOf()`, `switchOf()`, `textOf()` and `listOf()` give the value, or what it starts with as long as nobody changed
it. Read it at the moment you need it, and do not keep it: a user can change it at any time.

## In a test

```php
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;

$this->dispatch(new UpdateSettingCommand(BoxLabelsDomain::DAYS_UNTIL_GONE, 1));
```

## A value of the installation

A config file of your package works as in any Laravel application. Name it after your domain:

**`config/box_labels.php`**

```php
<?php

declare(strict_types=1);

return [
    // The address of the printer.
    'printer' => env('BOX_LABELS_PRINTER', 'http://printer.local'),
];
```

Then `config('box_labels.printer')` gives the value, and whoever runs the journal sets `BOX_LABELS_PRINTER` in its `.env`.

Never put a key or a password in the code or in a setting. Put it in `.env`, or let the journal keep it: the domain
Secrets does that for users and their agents.

## A line where your domain is switched off

Does something stop for good when a user switches your domain off? Say so before they do: write a class on
`App\Engine\Domains\Contracts\SwitchOffNotice` and name it in `extensions:` of your domain.

```php
#[Override]
public function lines(): array
{
    return [__('box_labels.switch_off.no_more_printing')];
}
```

- **It is read when the page of your domain opens**, and shown in the question above the button that switches off. A
  domain that goes off along with another says its lines there too.
- **Give an empty list** when nothing stops. That is the usual case.
- **Words only**, one line for each. What an update waits for is another contract, `RunningWorkSource`, and it keeps the
  domain from being switched off while that work runs.

[`NotesSwitchOffNotice`](../../tests/Fixtures/Packages/test-extension/src/Support/NotesSwitchOffNotice.php) of the small
extension does it.
