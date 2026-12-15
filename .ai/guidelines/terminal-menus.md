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
  never branch on a screen's answer or pick the next screen themselves.
- A key hint is an action on a key, never two texts: the action is an object that knows what it does and holds its
  verb, such as `new GoBack()`, `new Quit()`, `new Choose()`, `new Continue()` or `new ShowDetails()`, reused on every
  screen (`Menu::keys([new Choose(), new GoBack()])`); the key is a small class, such as `EscapeKey`, `EnterKey` or
  `LetterKey`, which each action names as its usual one and a screen may replace. A key's name, such as Esc, is no text
  and never stands in a language file. Neither keys nor actions are an enum: a new one is a new class.

## The shell only draws

- `resources/terminal/lib/menu.sh` is the one way to draw: it shows a screen's JSON with its values filled in. A script
  outside that folder never draws on the terminal itself (`TerminalMenuComponentValidator`).
- A script holds only the small host steps a screen names, such as installing Docker or starting Compose, which must run
  on the machine itself.

## Every screen

- Esc leaves every screen and its key line says so; Ctrl+C always stops the script, the work it started included.
- A screen looks exactly like its page in the Terminal menus design (the owner's artifact YPXtgsHjKE6vrsfoVbynf4): its
  words, where each stands, its colours, bars and key line, with colour and without. A screen without a page follows the
  design's shared rules: the header centred, one empty row between groups, two before the key line, and the key line
  centred with Esc last.
- Work that takes a while shows the design's progress: a Steps bar with N of M, and the step in hand with a spinner, its
  own bar and percent when its end is known, or the time so far when not.
