# Terminal menus are made by the backend

Every screen a person sees in a terminal, the installer's, the journal command's and the boot and offline screens, is
made by the backend. The shell only draws it.

## The backend owns the screen

- A screen is a `TerminalMenu` class built from the menu library's parts (`App\Http\TerminalMenus\Menu`): its look,
  every text, every choice, what each choice runs and which screen comes next. A screen a terminal needs before a
  journal answers is pregenerated into JSON by `php artisan terminal:files`; any other is served live.
- Every text a person reads, in a screen or in a line a script prints, stands in a language file, the step names, the
  reasons a step failed and the last lines included. A script looks a text up by its key, never writes one.
- What a choice does is named by the backend on the row, button or key; the scripts run it through one dispatcher and
  never branch on a screen's answer or pick the next screen themselves (`ScriptChoiceValidator`).
- A screen is written with the builder: it names its text prefix once (`textPrefix()`), takes `header()`, `text()` and
  `item()` from it, and gives each item what choosing it does: `$this->item('install')->onSelect(new InstallDocker())`.
  A button takes `->onSelect()` too, and a key hint is an action already. `TerminalMenuItemData::choosing()` makes an item with
  its line and its action.
- An action is a class with a name and its values, sent as plain JSON (`{"type": "run_step", "values": {...}}`): going
  on, back or quitting; `RunStep` for a step of the release, such as `InstallDocker`; `ShowMenu` for a screen written
  ahead of time; `FetchMenu` and `PostChoice` for a screen the journal answers with, shown where its `MenuTarget` says
  (above the open screen, in its place, or in place of the first); `OpenPage` and `OpenInBrowser` for a page. An action
  only one script can carry out, such as showing its log, is a class of its own that the script answers with a shell
  function `action_<name>`.
- `php artisan terminal:files` refuses a screen that names a step or screen the release does not hold where the screen
  runs; a step of a screen the client installs lies in a `resources/terminal` folder.
- The client holds the files of three such folders: the menu library in the app's own, the journal command in Terminals and
  the sending of a project's files in Projects. A domain lists its screens written ahead of time in `pregeneratedMenus()`
  and its other files in `pregeneratedFiles()`, and the texts its scripts print stand under `terminal_texts` in its own
  language file.
- A key hint is an action on a key, never two texts: the action is an object that knows what it does and holds its
  label, such as `new GoBack()`, `new Quit()`, `new Choose()`, `new GoOn()` or `new ToggleLog()`, reused on every
  screen (`Menu::keys([new Choose(), new GoBack()])`); the key is a small class, such as `EscapeKey`, `EnterKey` or
  `LetterKey`, which each action names as its usual one and a screen may replace. A key's name, such as Esc, is no text
  and never stands in a language file. Neither keys nor actions are an enum: a new one is a new class.

## The shell only draws

- `resources/terminal/lib/menu.sh` is the one way to draw: it shows a screen's JSON with its values filled in. A script
  outside that folder never draws on the terminal itself (`TerminalMenuComponentValidator`).
- `run_screen` shows a screen and does what the chosen item, button or key names, by the action's type: 0 goes on, 1
  goes back, 3 keeps the screen. A script calls it and reads only that status.
- What every key does on a screen is in its `bindings`, sent with it: the base's `bindings()` first (the arrows, Tab,
  Enter, Space, Backspace, Ctrl+U, Ctrl+D and F12), then the screen's key line, then Quit on Esc. A screen changes what a
  key does by overriding `bindings()` or by its key line. The menu library only names the key it read (`read_key`:
  up, escape, ctrl+u, text:<characters>), and `menu-state.jq` looks up its binding and applies the action by its type;
  neither compares the key with a key's name (`ScriptKeyValidator`). Only Ctrl+C is the shell's own: it stops the script.
- A screen the scripts show is always a menu class, written ahead of time when no journal answers; a script fills in its
  values and rows, never writes a screen of its own.
- A script holds only the small host steps a screen names, such as installing Docker or starting Compose, which must run
  on the machine itself.

## Every screen

- A script that shows screens calls `keep_work_folder` first: all its temporary files stand in one folder, which goes however
  the script ends.
- Every screen is walked by `composer test:screens`, in which a tour takes every move of each screen of the installer and of the
  journal command in a real terminal. Run it after a change of a screen, of its scripts or of what they call, as
  `composer test:affected` leaves it out. A new screen gets a place in the `screens()` of an `InstallerWorld` or a
  `JournalCommandWorld`, or a world of its own.
- Esc leaves every screen and its key line says so; Ctrl+C always stops the script, the work it started included.
- A screen looks exactly like its page in the Terminal menus design (the owner's artifact YPXtgsHjKE6vrsfoVbynf4): its
  words, where each stands, its colours, bars and key line, with colour and without. A screen without a page follows the
  design's shared rules: the header centred, one empty row between groups, two before the key line, and the key line
  centred with Esc last.
- Work that takes a while shows the design's progress: a Steps bar with N of M, and the step in hand with a spinner, its
  own bar and percent when its end is known, or the time so far when not.
