# Files are listed and read through the project's own funnel

Every part of the journal that lists folders or reads files, the app as much as the architecture validators, the
refactor tools and the tests, goes through the project's own file code, so a closed folder, a link or a private root
is never entered by accident.

## Listing folders

- The app lists a folder with `App\Support\Files\FolderWalker`: links are listed and never entered, the closed folders
  of a root folder (`.git`, `vendor`, `node_modules`, `.journal/worktrees`, `storage/app/private`) and every private
  root folder are left out, and a folder entered twice is refused.
- The architecture walk, the validators and the refactor tools list files through
  `Tests\Support\ScanCache\DomainFileReader`, which walks through `FolderWalker` for any folder inside a root folder
  and lists no linked file. Only a folder outside every root folder, such as a test's temporary copy, is walked by
  itself, still leaving links out.
- No code walks a folder with `scandir`, `glob`, `RecursiveDirectoryIterator`, Finder or a shell command of its own.

## Reading files

- The app reads and writes files through the Files service; `DirectFileAccessTest` fails on a direct file function
  outside it.
- A validator reads nothing itself: the walk hands it each file as a `ParsedFile` (`$file->code`, `$file->statements`),
  and a file that is not PHP reaches it through `fileNames()`.
- A refactor tool reads only through its tree (`$tree->files()`, `$tree->textFile()`, `$tree->codeOf()`), and the
  base writes once at the end; `ParsedFile::fromPath` is the one place a project file is read.
