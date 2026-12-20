# Terminal screens

Every screen in a terminal, from the installer to the journal command, is made by the backend. The shell only draws it.

## The backend

- A screen is a `TerminalMenu` class, made with its builder from the parts in `App\Http\TerminalMenus\Menu`. It names its text prefix
  once, in `textPrefix()`.
- Each item, button and key says what it does: `$this->item('install')->onSelect(MenuAction::installDocker())`. A key hint is an action on a
  key, `MenuAction::goBack()->on(MenuKey::letter('w'))`. An action of one screen is made in that screen.
- Every text stands in a language file, also the lines a script prints.
- A screen a terminal needs before a journal answers is written ahead of time by `php artisan terminal:files`. Any other is served.
- A domain lists its screens and files among its extensions. Their texts stand under `terminal_texts`.

## The shell

- `resources/terminal/lib/menu.sh` is the one way to draw. `run_screen` shows a screen and does what was chosen. A script reads only its status: 0
  goes on, 1 goes back, 3 keeps the screen.
- A script never draws, writes a text, compares a key or picks the next screen itself. It holds only the small steps that must run on
  that machine.
- It calls `keep_work_folder` first, so its temporary files go however it ends.

## Every screen

- Esc leaves it and its key line says so. Ctrl+C always stops the script and the work it started.
- It looks like its page in the Terminal menus design, with and without colour. One without a page follows that design's rules.
- Work that takes a while shows the steps with N of M and the step in hand, with a percent when its end is known and else the time
  so far.
- `composer test:screens` walks every screen. Give a new one its place in an `InstallerWorld` or a `JournalCommandWorld`.
