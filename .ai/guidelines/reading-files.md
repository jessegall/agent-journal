# Files are read through an injected Filesystem

The app reads, writes and lists files through Laravel's `Illuminate\Filesystem\Filesystem`, injected into the class
that needs it, so a test can swap it and no class touches the disk behind the container's back.

## In the app

- A class that reads or writes files takes `Filesystem` in its constructor and calls it: `get`, `put`, `exists`,
  `ensureDirectoryExists`, `files`, `allFiles`, `chmod`, `json`. It never calls `file_get_contents`, `fopen`,
  `scandir` or another PHP file function itself.
- A path the app builds from a setting comes from the config through `#[Config]`, never from a path written in the
  class.

- A JSON file the code ships is read straight into a Data class, never walked as an array.
- A value read from a shipped file never changes while the app runs, so it is bound as a singleton and built once per
  worker, not once per request.

## In the architecture walk and the refactor tools

- The walk, the validators and the refactor tools list files through `Tests\Support\ScanCache\DomainFileReader`,
  which leaves out links and the closed folders of the project (`.git`, `vendor`, `node_modules`,
  `.journal/worktrees`, `storage/app/private`).
- A validator reads nothing itself: the walk hands it each file as a `ParsedFile` (`$file->code`, `$file->statements`),
  and a file that is not PHP reaches it through `fileNames()`.
- A refactor tool reads only through its tree (`$tree->files()`, `$tree->textFile()`, `$tree->codeOf()`), and the
  base writes once at the end; `ParsedFile::fromPath` is the one place a project file is read.
