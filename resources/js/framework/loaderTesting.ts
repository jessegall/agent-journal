import type { VisitOptions } from "@inertiajs/core";

/**
 * For tests: the token a loader call carries in its header, so a mocked visit can answer that exact call.
 */
export function loaderTokenOf(options: VisitOptions): string {
    const header = (options.headers as Record<string, string>)["X-Journal-Loader-Input"];
    const binary = atob(header.replace(/-/g, "+").replace(/_/g, "/"));
    const bytes = Uint8Array.from(binary, (character) => character.charCodeAt(0));

    return (JSON.parse(new TextDecoder().decode(bytes)) as { token: string }).token;
}
