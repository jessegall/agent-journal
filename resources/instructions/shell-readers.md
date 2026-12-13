# Shell readers

Write a reader when a program needs a reliable result from its output.

## Writing a reader

- Use `shell_commands_write_reader` after inspecting real output. Match the whole line. For example, use the
  pattern “Failed: {failed:int}” for a line such as “Failed: 2”. Count failures separately from other results.

## Output samples

- Run the program once and read its output with `outputs_read`, so the patterns come from real lines.
- Check that your rules cover every line in the sample output.
- Write one summary rule for the line that ends the run.

## Reader priority

Check these questions in order and stop at the first yes.

1. Is this a test, check or build? Write its reader now.
2. Does the command print a summary you need? Write a reader when prompted.
3. Do you only need to read the output yourself? Continue your work.

## Reading output

Use `outputs_read` to inspect an existing run before choosing patterns.
