# Shell scripts

- A script reads as a list of named steps: a header of at most three lines, a `main` that calls plainly named step functions in order, and `main "$@"` on the last line.
- Each step is small, with at most one line of why above it. No comment block longer than three lines.
- Code two scripts need lives once in the shared shell library and is sourced, never copied.
- No script body inside `compose.yaml`: it is a file of its own.
- A script is POSIX sh with the standard tools (sed, grep, cut, tr, sort) and jq for JSON or a table jq reads cleanly; never Bash features and never awk, in a script or in an awk file (`AwkUseValidator`).
- A shell script holds shell only: no Python, PHP or JSON pasted into it. Each such piece is a small file of its own with a plain name that the script calls. A script that writes JSON runs an encoder with the original values.
- Read Git's exit status before searching its output. A direct pipe from Git into quiet grep can hide a failure.
- `main` declares every value the script works with and takes each from the step that produces it (`newest=$(find_newest_commit)`); a step prints its result or does its work, and every variable it assigns is `local`,
  unless it exports it for the programs the script starts. Function names are short verb_noun words with no articles: `fetch_commit`, never `fetch_the_commit`.
