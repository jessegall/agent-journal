import type { MessageDeliveryData } from "@generated/types/chat";

/** The broadcast that somebody read a message of a chat. */
export const DELIVERY_SHOWN = ".ChatDeliveryShown";

/** The message, how far it has come, and whether the viewer is who read it. */
export type DeliveryShown = {
    inboxId: string;
    messageId: string;
    delivery: MessageDeliveryData;
    isReadByViewer: boolean;
};
