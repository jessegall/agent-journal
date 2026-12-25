<script setup lang="ts">
import { computed } from "vue";
import { keyLabel } from "@shared/keyLabel";
import { listedShortcuts } from "@shared/shortcuts";
import KeyboardKey from "@components/text/KeyboardKey.vue";

/**
 * The shortcuts that work now, the keys on the left and what they do on the right.
 */

// ----------[ Computed ]----------

const shortcuts = computed(listedShortcuts);
</script>

<template>
    <dl class="m-0 grid grid-cols-[minmax(0,auto)_1fr] items-baseline gap-x-4 gap-y-2 text-small">
        <template v-for="shortcut in shortcuts" :key="`${shortcut.keys.join('+')} ${shortcut.does}`">
            <dt class="flex flex-wrap justify-end gap-1">
                <template v-for="key in shortcut.keys" :key="key">
                    <KeyboardKey variant="boxed">{{ keyLabel(key) }}</KeyboardKey>
                </template>
            </dt>
            <dd class="m-0 text-text-2">{{ shortcut.does }}</dd>
        </template>
    </dl>
</template>
