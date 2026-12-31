import type { CodeTabChoice, CodeTabMenuActionData } from "@generated/types/code";
import { menuCapability, type Execution } from "@shared/menuActions";

/** What an open file's tab lends to its menu: doing one choice of the menu with it. */
export const fileTab = menuCapability<{ choose: (choice: CodeTabChoice) => void }>("file tab");

export default {
    "code.tab": {
        execute: (action: CodeTabMenuActionData, context: Execution) =>
            context.binding.require(fileTab).choose(action.choice),
    },
};
