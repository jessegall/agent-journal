<script setup lang="ts">
import { computed, inject } from "vue";
import type { IconName } from "@components/icon/Icon.vue";
import Icon from "@components/icon/Icon.vue";
import TabCount from "@components/tabs/TabCount.vue";
import IconButton from "@components/button/IconButton.vue";
import { tabsKey } from "@components/display/tabs";

/**
 * One tab of a Tabs list; a long label shrinks to an ellipsis, and the chosen tab is marked by a bottom line and is the
 * only tab stop. A closable tab shows a close button on hover, selection or focus, and closes on Delete, Backspace or a
 * middle click.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{
    id?: string;
    strip?: boolean;
    value: string;
    label: string;
    icon?: IconName;
    count?: number;
    closable?: boolean;
    bare?: boolean;
}>();
const group = inject(tabsKey);
const look = computed(() => {
    if (group?.active.value !== props.value) {
        return "text-text-3 hover:text-text-2";
    }

    const underline =
        group.line.value === "brand"
            ? "shadow-[inset_0_-1px_0_var(--brand)]"
            : "shadow-[inset_0_-1px_0_var(--border-3)]";

    return ["text-text", underline];
});

const buttonClass = computed(() => {
    if (!props.bare) {
        return [
            "group/tab inline-flex shrink cursor-pointer items-center gap-1.5 py-[7px] text-badge tracking-[0.03em] transition-colors duration-(--duration-hover) focus-visible:outline-2 focus-visible:-outline-offset-1 focus-visible:outline-focus",
            { "min-w-14": group?.hasLeastWidth.value },
            look.value,
        ];
    }

    return props.strip ? "flex min-w-0 cursor-pointer items-center gap-1.5 whitespace-nowrap" : undefined;
});

function press(event: KeyboardEvent): void {
    if (props.closable && (event.key === "Delete" || event.key === "Backspace")) {
        event.preventDefault();
        group?.close(props.value);
    }

    if (event.key === "Enter" || event.key === " ") {
        event.preventDefault();
        group?.select(props.value);
    }
}

function middleClick(event: MouseEvent): void {
    if (props.closable && event.button === 1) {
        group?.close(props.value);
    }
}
</script>

<template>
    <div
        class="group/tab inline-flex items-center"
        :class="
            strip && [
                'max-w-[220px] shrink-0 gap-1.5 border-r border-line px-2.5 text-small',
                group?.active.value === value
                    ? 'bg-bg text-text shadow-[inset_0_-2px_0_var(--brand)]'
                    : 'text-text-2 hover:bg-hover',
            ]
        "
    >
        <div
            v-bind="$attrs"
            :id="id ?? group?.tabId(value)"
            role="tab"
            :aria-selected="group?.active.value === value"
            :aria-controls="bare ? undefined : group?.panelId(value)"
            :tabindex="group?.active.value === value ? 0 : -1"
            :class="buttonClass"
            @click="group?.select(value)"
            @auxclick="middleClick"
            @keydown="press"
        >
            <slot>
                <template v-if="icon">
                    <Icon :name="icon" size="sm" />
                </template>
                <span class="min-w-0 truncate">{{ label }}</span>
                <template v-if="count !== undefined">
                    <TabCount :count="count" />
                </template>
            </slot>
        </div>
        <template v-if="closable">
            <span
                :class="
                    group?.active.value === value
                        ? 'opacity-100'
                        : 'opacity-0 group-focus-within/tab:opacity-100 group-hover/tab:opacity-100'
                "
                @click.stop
            >
                <slot name="close" :close="() => group?.close(value)">
                    <IconButton
                        icon="close"
                        :label="`Close ${label}`"
                        size="xs"
                        tabindex="-1"
                        @click="group?.close(value)"
                    />
                </slot>
            </span>
        </template>
    </div>
</template>
