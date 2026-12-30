/** Whether the key press works like a click on what has the focus: Enter or the space bar. */
export function isActivationKey(event: KeyboardEvent): boolean {
    return event.key === "Enter" || event.key === " ";
}
