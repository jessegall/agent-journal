/** Whether this page may make a secret nobody can guess and take its digest: only a secure one can. */
export function canMakeSecrets(): boolean {
    return window.isSecureContext && typeof crypto?.subtle?.digest === "function";
}

/** 32 random bytes as 43 characters of base64url. */
export function newSecret(): string {
    const bytes = crypto.getRandomValues(new Uint8Array(32));

    return btoa(String.fromCharCode(...bytes))
        .replaceAll("+", "-")
        .replaceAll("/", "_")
        .replaceAll("=", "");
}

/** The SHA-256 digest of the secret, in hexadecimal. */
export async function digestOf(secret: string): Promise<string> {
    const digest = await crypto.subtle.digest("SHA-256", new TextEncoder().encode(secret));

    return Array.from(new Uint8Array(digest), (byte) => byte.toString(16).padStart(2, "0")).join("");
}
