import type { RecordAddressData } from "@generated/types/chat";

/** The address that opens the record at the path beside the chat; none for a path that is no page of such a record. */
export function besideAddressOf(path: string, addresses: RecordAddressData[]): string | undefined {
    for (const { ownStart, besideStart } of addresses) {
        const id = path.startsWith(ownStart) ? path.slice(ownStart.length) : "";

        if (id !== "" && !id.includes("/")) return `${besideStart}${id}`;
    }

    return undefined;
}
