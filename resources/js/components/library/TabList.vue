<script setup lang="ts">
import { computed, nextTick, onMounted, onUpdated, useTemplateRef } from "vue";
const props = defineProps<{ label?: string; variant?: "inline" | "pagehead" | "filters" | "toolbar" | "bare" }>();
const list = useTemplateRef<HTMLElement>("list");
function setEntryTarget(): void {
    const tabs = Array.from(list.value?.querySelectorAll<HTMLElement>('[role="tab"]') ?? []);
    const entry = tabs.find((tab) => tab.getAttribute("aria-selected") === "true") ?? tabs[0];
    for (const tab of tabs) tab.tabIndex = tab === entry ? 0 : -1;
}
onMounted(setEntryTarget);
onUpdated(setEntryTarget);

async function move(event: KeyboardEvent): Promise<void> {
    const tabs = [...(list.value?.querySelectorAll<HTMLElement>('[role="tab"]') ?? [])];
    const focused = tabs.indexOf(event.target as HTMLElement);
    const current = focused === -1
        ? tabs.findIndex((tab) => tab.getAttribute("aria-selected") === "true")
        : focused;
    const last = tabs.length - 1;
    const targets: Record<string, number> = {
        ArrowRight: current === last ? 0 : current + 1,
        ArrowLeft: current <= 0 ? last : current - 1,
        Home: 0,
        End: last,
    };

    if (!(event.key in targets) || last < 0) {
        return;
    }

    event.preventDefault();
    tabs[targets[event.key]].click();
    await nextTick();
    tabs[targets[event.key]].focus();
}

const tabGap = computed(() => (props.variant === "toolbar" ? "gap-3.5" : "gap-4"));

</script>

<template>
        <div
            ref="list"
            role="tablist"
            :aria-label="label"
            class="flex shrink-0"
            :class="[
                variant === 'bare' ? '' : tabGap,
                {
                    inline: 'mt-2.5 mb-1.5 border-b border-line',
                    pagehead: 'h-13 items-center',
                    filters: 'border-b border-line px-3',
                    toolbar: '',
                    bare: 'min-w-0 items-stretch overflow-x-auto [scrollbar-width:none]',
                }[variant ?? 'inline'],
            ]"
            @keydown="move"
        >
            <slot />
        </div>
</template>
