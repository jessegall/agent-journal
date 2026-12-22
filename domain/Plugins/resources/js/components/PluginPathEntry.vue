<script setup lang="ts">
import { ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import IconButton from "@components/button/IconButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Input from "@components/form/Input.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * A quiet Add files button that opens one line to write a file pattern in; Add or Enter gives it, Escape closes it.
 */

// ----------[ Setup ]----------

const emit = defineEmits<{
    add: [path: string];
}>();

// ----------[ State ]----------

const isOpen = ref(false);
const typed = ref("");

// ----------[ Methods ]----------

function open(): void {
    typed.value = "";
    isOpen.value = true;
}

function give(): void {
    const path = typed.value.trim();
    if (path === "") return;

    emit("add", path);
    isOpen.value = false;
}
</script>

<template>
    <template v-if="isOpen">
        <div class="flex items-center gap-1.5 py-1" data-plugin-path-entry @keydown.esc="isOpen = false">
            <Input
                v-model="typed"
                class="min-w-0 flex-1 font-mono"
                placeholder="app/**"
                autofocus
                :aria-label="translate('plugins.frontend.plugin_path_entry.pattern')"
                @keydown.enter.prevent="give"
            />
            <SecondaryButton size="touch" @click="give">
                {{ translate("plugins.frontend.plugin_path_entry.add") }}
            </SecondaryButton>
            <IconButton
                icon="close"
                size="sm"
                :label="translate('plugins.frontend.plugin_path_entry.cancel')"
                @click="isOpen = false"
            />
        </div>
    </template>
    <template v-else>
        <GhostButton size="touch" class="-ml-2 self-start" data-plugin-path-open @click="open">
            <Icon name="plus" :size="13" />
            {{ translate("plugins.frontend.plugin_path_entry.add_files") }}
        </GhostButton>
    </template>
</template>
