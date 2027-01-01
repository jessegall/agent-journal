<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { onUnmounted, watch } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import ExampleHint from "@components/example/ExampleHint.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { shownHint } from "@shared/examplePage";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import type { ExampleFrameData } from "@/generated/types/core";

/**
 * What stands around every example: a bar that says nothing is saved, with the way back and a way to take it over, and a dashed line
 * around the page. The shell draws it, so no page can leave it out.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    example: ExampleFrameData;
}>();

// ----------[ Composables ]----------

const { open } = useDialog();

// ----------[ Watchers ]----------

watch(() => props.example, dropHint);

// ----------[ Lifecycle ]----------

onUnmounted(dropHint);

// ----------[ Methods ]----------

function dropHint(): void {
    shownHint.value = null;
}

/** Leaves the example first, as nothing changes while it is open. */
function use(): void {
    const { closeHref, useDialog: dialog } = props.example;

    if (dialog === null) return;

    router.visit(closeHref, { onSuccess: () => open(dialog, { title: translate("core.frontend.example.use") }) });
}
</script>

<template>
    <div class="flex h-full min-h-0 flex-col px-2 pb-2" data-example>
        <div class="flex h-11 flex-none items-center gap-2 max-sm:h-13">
            <b
                class="rounded-control border border-dashed border-text-3 px-2.25 py-0.5 text-field font-semibold text-text"
                data-example-mark
            >
                {{ translate("core.frontend.example.mark") }}
            </b>
            <span class="min-w-0 truncate text-field text-text-3">{{ translate("core.frontend.example.line") }}</span>
            <span class="flex-1" />
            <template v-if="example.useDialog">
                <PrimaryButton data-example-use @click="use">
                    {{ translate("core.frontend.example.use") }}
                </PrimaryButton>
            </template>
            <SecondaryButton :href="example.closeHref" data-example-close>
                <span class="max-sm:hidden">{{ translate("core.frontend.example.close") }}</span>
                <span class="sm:hidden">{{ translate("core.frontend.words.close") }}</span>
            </SecondaryButton>
        </div>
        <div class="min-h-0 flex-1 overflow-hidden rounded-card border border-dashed border-text-3" data-example-page>
            <slot />
        </div>
        <ExampleHint />
    </div>
</template>
