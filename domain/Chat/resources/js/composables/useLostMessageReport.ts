import { useHttp } from "@inertiajs/vue3";
import { store as reportLostMessage } from "@generated/routes/chats/lost-messages";

type LostMessage = {
    files: number;
    bytes: number;
    seconds: number;
    status: number | null;
};

/** Sends the size and the time of a message that did not arrive to the system log, without a word of the message. */
export function useLostMessageReport() {
    const report = useHttp<LostMessage>({ files: 0, bytes: 0, seconds: 0, status: null });

    function reportLost(chat: string, files: File[], milliseconds: number, status: number | null): void {
        report.files = files.length;
        report.bytes = files.reduce((total, { size }) => total + size, 0);
        report.seconds = Math.round(milliseconds / 1000);
        report.status = status;
        report.post(reportLostMessage(chat).url).catch(() => undefined);
    }

    return { reportLost };
}
