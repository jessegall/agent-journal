<script setup lang="ts">
import { Form } from "@inertiajs/vue3";
import { useTemplateRef, watch } from "vue";
import KeyboardKey from "@components/Text/KeyboardKey.vue";
import Icon from "@components/icon/Icon.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuFooter from "@components/menu/MenuFooter.vue";
import MenuGroup from "@components/menu/MenuGroup.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import Popover from "@components/menu/Popover.vue";
import { useMenuKeys } from "@/composables/useMenuKeys";
import { useAppearance, type Appearance } from "@/composables/useAppearance";
import { useShellOverlays } from "@/composables/useShellOverlays";
import { useAppContext } from "@/framework/appContext";
import type { ShellData } from "@/generated/types/all";
import ViewerAvatar from "./ViewerAvatar.vue";

defineProps<{ shell: ShellData; anchor: HTMLElement | null; name: string; roleLabel: string; initials: string }>();
const { installation } = useAppContext();
const open = defineModel<boolean>("open", { required: true });
const panel = useTemplateRef<HTMLElement>("panel");
const { onKeydown, focusAt } = useMenuKeys(panel);
const { appearance, update } = useAppearance();
const { isHelpOpen } = useShellOverlays();
const schemes = {
    light: "sun",
    dark: "moon",
    system: "monitor",
} as const;

watch(open, (shown) => {
    if (shown) focusAt("first");
}, { flush: "post" });

function changeAppearance(scheme: Appearance): void {
    update(scheme);
    open.value = false;
}

function fullScreen(): void {
    open.value = false;
    if (document.fullscreenElement) {
        void document.exitFullscreen();
        return;
    }
    void document.documentElement.requestFullscreen();
}

function shortcuts(): void {
    open.value = false;
    isHelpOpen.value = true;
}
</script>

<template>
    <Popover v-model:open="open" :label="shell.accountLabel" :anchor="anchor" :width="248" side="above" align="left">
        <div class="flex items-center gap-2.5 border-b border-line px-3 py-2.5">
            <ViewerAvatar :initials="initials" large />
            <div class="min-w-0 flex-1">
                <p class="truncate text-field font-medium text-text">{{ name }}</p>
                <p class="text-small text-text-3">{{ roleLabel }}</p>
            </div>
            <span class="self-start font-mono text-[10.5px] text-text-4" data-installed-version>{{ installation.version }}</span>
        </div>
        <div ref="panel" role="menu" :aria-label="shell.accountLabel" @keydown="onKeydown">
            <div class="px-2 py-1.5">
                <MenuGroup :label="shell.schemeLabel">
                    <template v-for="(icon, scheme) in schemes" :key="scheme">
                        <MenuItem radio :checked="appearance === scheme" @click="changeAppearance(scheme)">
                            <template #leading><Icon :name="icon" :size="14" /></template>
                            {{ shell.schemes[scheme] }}
                        </MenuItem>
                    </template>
                </MenuGroup>
                <MenuSeparator />
                <MenuItem @click="fullScreen">
                    <template #leading><Icon name="wide" :size="14" /></template>
                    {{ shell.fullScreenLabel }}
                </MenuItem>
                <MenuItem @click="shortcuts">
                    <template #leading><Icon name="keyboard" :size="14" /></template>
                    {{ shell.keyboardHelpLabel }}
                    <template #trailing><KeyboardKey variant="bare" decorative>?</KeyboardKey></template>
                </MenuItem>
            </div>
            <MenuFooter v-if="shell.signOut.href">
                <Form :action="shell.signOut.href" method="post">
                    <MenuItem type="submit">
                        <template #leading><Icon name="sign-out" :size="14" /></template>
                        {{ shell.signOut.label }}
                    </MenuItem>
                </Form>
            </MenuFooter>
        </div>
    </Popover>
</template>
