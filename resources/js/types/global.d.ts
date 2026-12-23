// Extend ImportMeta interface for Vite...
declare module "vite/client" {
    interface ImportMetaEnv {
        readonly VITE_REVERB_APP_KEY: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

import type { AppContextData } from "@/generated/types/core";

declare module "@inertiajs/core" {
    export interface InertiaConfig {
        // Every signed-in page has them; the login and the setup come before anyone signed in and read none.
        sharedPageProps: AppContextData;
        // What a page action flashes with its redirect back: a notice the toast region shows, and any value a form
        // reads from its own answer, such as the id of what it made.
        flashDataType: { notice?: string; refusal_code?: string; [key: string]: unknown };
    }
}

export {};
