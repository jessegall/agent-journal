/** A wrapper: its name is judged where it is called. */
export function follow(events: string[]): void {
    events.forEach((event) => echo.private("journal").listen(event, show));
}
