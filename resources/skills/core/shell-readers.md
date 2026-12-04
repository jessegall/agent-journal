# Shell readers

A reader turns a command's output into a result: it says which lines are outcomes, diagnostics, progress or noise, and which line sums the run up. A program you classified may get one; the journal reminds you every ten tools until it has, but never holds you for it.

## Writing a reader

- Write it with `shell_commands_write_reader`: the program, as you classified it, and the definition.
- The definition holds `rules`, each a `role` and a `pattern`, and optionally `count_fields`, `total_field` and `failure_field`.
- A role is one of `outcome`, `diagnostic`, `progress`, `allowed_noise` or `summary`.
- A pattern is the line's literal text with named placeholders: `{failed:int}` for digits, `{name:word}` for text up to a space or quote, `{message:rest}` for the rest of the line. It matches the whole line.
- `total_field` names the summary field with the number of results, `count_fields` the fields that add up to it, and `failure_field` the one that counts failures.

## Before you write it

- Run the program once and read its output with `outputs_read`, so the patterns come from real lines.
- Give every line the output prints a rule; a line no rule matches makes the reader fail on it.
- Write one summary rule for the line that ends the run.

## When to write it

Go down these steps and stop at the first yes.

1. Is the program a test, check or build? Write the reader now: its result depends on it.
2. Does its output have a line that sums the run up? Write the reader when the reminder comes.
3. Is it a tool or script whose output you only read? Carry on; the reminder comes back every ten tools and stops once a reader exists.

## Reading what exists

- `outputs_read` shows a run's output, line by line, to build patterns from.
- A reminder names every classified program that still has no reader.
