import { defineAsyncComponent } from "vue";

/** The window of an open chat, loaded with the first chat that opens. */
export const OpenChatWindow = defineAsyncComponent(() => import("./OpenChatWindow.vue"));

/** The list to open a chat from, loaded when it opens. */
export const ChatChooser = defineAsyncComponent(() => import("./ChatChooser.vue"));
