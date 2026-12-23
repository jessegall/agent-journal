/** The time zone of the viewer's own clock. */
export function viewerZone(): string {
    return Intl.DateTimeFormat().resolvedOptions().timeZone;
}

/** Every time zone the browser knows, the chosen one and the viewer's own first. */
export function zoneChoices(chosen: string): { value: string; label: string }[] {
    const zones = new Set([chosen, viewerZone(), "UTC", ...Intl.supportedValuesOf("timeZone")]);

    return [...zones].map((zone) => ({ value: zone, label: zone.replaceAll("_", " ") }));
}
