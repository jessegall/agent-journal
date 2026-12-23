/** Where a step of a shell command ends: after &&, || or a semicolon, with the space behind it. */
const STEP_END = /(&&|\|\||;;?)[ \t]+/g;

/** The command set out to read, each step on a line of its own. It is only shown this way, never run. */
export function commandLines(command: string): string {
    return command.replace(STEP_END, "$1\n");
}
