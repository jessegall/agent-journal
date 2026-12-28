/**
 * A name nobody else has, of random bytes, as a browser gives no randomUUID on a plain http address.
 */
export function randomName(): string {
    const bytes = crypto.getRandomValues(new Uint8Array(16));

    return Array.from(bytes, (byte) => byte.toString(16).padStart(2, "0")).join("");
}
