const A_YEAR = 31_536_000;

/** Names the viewer's time zone to the server, for the times it writes into words. */
export function nameTimeZone(): void {
    const zone = Intl.DateTimeFormat().resolvedOptions().timeZone;

    document.cookie = `time_zone=${zone}; path=/; max-age=${A_YEAR}; samesite=lax`;
}
