<script setup lang="ts">
import TitleValue from "./TitleValue.vue";
import { ref } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { IconName } from "@components/icon/Icon.vue";
import HeaderBar from "@components/layout/HeaderBar.vue";

/**
 * A card docked beside a chat, focusable and labelled with its title: the header bar every docked card shares above
 * its content, which sits flush and folds away. Enter opens it; it rises in, still under reduced motion. It pops out into
 * a floating window and docks back; while floating, its header is the window's handle.
 */
withDefaults(defineProps<{ title: string; value?: string; icon: IconName; canOpen?: boolean; isFloating?: boolean }>(), {
    canOpen: true,
    value: "",
    isFloating: false,
});

defineEmits<{ open: []; undock: []; popOut: []; dockBack: [] }>();

const isFolded = ref(false);
</script>

<template>
    <div
        role="group"
        tabindex="0"
        :aria-label="`${title}, docked`"
        class="docked-card-enter relative overflow-hidden rounded-card border border-border-3 bg-raised focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus"
        data-docked-card
        @keydown.enter.self="canOpen && $emit('open')"
    >
        <HeaderBar :title="title" density="card" :data-window-handle="isFloating ? '' : undefined">
            <template v-if="value" #title-end>
                <TitleValue :value="value" />
            </template>
            <template #icon="{ size }">
                <Icon :name="icon" :size="size" />
            </template>
            <template v-if="$slots.state" #status>
                <slot name="state" />
            </template>
            <template #end>
                <slot name="details" />
                <template v-if="$slots.default">
                    <IconButton
                        icon="chevron"
                        :label="isFolded ? `Unfold ${title}` : `Fold ${title}`"
                        :expanded="!isFolded"
                        size="sm"
                        :class="{ 'rotate-90': !isFolded }"
                        data-docked-card-fold
                        @click="isFolded = !isFolded"
                    />
                </template>
                <template v-if="canOpen">
                    <IconButton icon="arrow" :label="`Open ${title}`" size="sm" @click="$emit('open')" />
                </template>
                <template v-if="isFloating">
                    <IconButton icon="dock" :label="`Dock ${title} back`" size="sm" @click="$emit('dockBack')" />
                </template>
                <template v-else>
                    <IconButton icon="pop-out" :label="`Pop out ${title}`" size="sm" @click="$emit('popOut')" />
                </template>
                <IconButton icon="close" :label="`Undock ${title}`" size="sm" @click="$emit('undock')" />
            </template>
        </HeaderBar>
        <template v-if="$slots.default && !isFolded">
            <div data-docked-card-content>
                <slot />
            </div>
        </template>
    </div>
</template>

<style scoped>
@keyframes docked-card-enter {
    from {
        opacity: 0;
        transform: translateY(8px);
    }
}

.docked-card-enter {
    animation: docked-card-enter var(--duration-view) var(--ease-journal);
}

@media (prefers-reduced-motion: reduce) {
    .docked-card-enter {
        animation: none;
    }
}
</style>
