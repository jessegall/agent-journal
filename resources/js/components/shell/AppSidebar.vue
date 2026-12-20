<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import type { ShellData } from "@/generated/types/all";
import Logo from "@components/icon/Logo.vue";
import Sheet from "@components/dialog/Sheet.vue";
import { useSidebar } from "@/composables/useSidebar";
import { useAppContext } from "@/framework/appContext";
import NavigationList from "./NavigationList.vue";
import ConnectionIndicator from "./ConnectionIndicator.vue";
import SidebarActions from "./SidebarActions.vue";
import SidebarUserCard from "./SidebarUserCard.vue";
import { translate } from "@shared/translate";

// ----------[ Setup ]----------

defineProps<{
    shell?: ShellData;
}>();

// ----------[ State ]----------

const isAccountOpen = ref(false);
const isPhoneAccountOpen = ref(false);

// ----------[ Composables ]----------

const page = usePage();
const { installation } = useAppContext();
const { isMini, isOpenOnPhone, closeOnPhone, toggle } = useSidebar();

// ----------[ Watchers ]----------

watch(
    () => page.url,
    () => {
        isAccountOpen.value = false;
        isPhoneAccountOpen.value = false;
        closeOnPhone();
    },
);

// ----------[ Methods ]----------

function changeSidebar(): void {
    isAccountOpen.value = false;
    toggle();
}

function closeSheet(): void {
    isPhoneAccountOpen.value = false;
    closeOnPhone();
}
</script>

<template>
    <aside
        :aria-label="translate('core.frontend.shell.app_sidebar.sidebar')"
        class="relative z-100 flex shrink-0 flex-col border-r border-border bg-side pt-3 pb-3 max-[760px]:hidden"
        :class="isMini ? 'w-12' : 'w-54'"
    >
        <div
            class="flex items-center gap-2 whitespace-nowrap text-text"
            :class="isMini ? 'flex-col gap-1.5 pb-2.5' : 'pr-2 pb-3 pl-4'"
        >
            <Logo />
            <template v-if="!isMini">
                <span class="min-w-0 flex-1 truncate font-semibold">{{ installation.name }}</span>
            </template>
            <template v-if="shell && !isMini">
                <SidebarActions :shell="shell" />
            </template>
            <template v-if="shell">
                <IconButton
                    :icon="isMini ? 'sidebar-expand' : 'sidebar-collapse'"
                    :label="isMini ? shell.expandSidebar : shell.collapseSidebar"
                    dense
                    :class="isMini ? 'h-7 w-8' : 'size-6'"
                    @click="changeSidebar"
                />
            </template>
            <template v-if="shell && isMini">
                <SidebarActions :shell="shell" is-mini />
            </template>
        </div>
        <NavigationList :is-mini="isMini" />
        <footer class="mt-auto flex flex-col gap-1 border-t border-line pt-2">
            <template v-if="shell">
                <ConnectionIndicator :shell="shell" :is-mini="isMini" class="justify-center px-2" />
            </template>
            <template v-if="shell">
                <SidebarUserCard v-model:open="isAccountOpen" :shell="shell" :is-mini="isMini" />
            </template>
        </footer>
    </aside>
    <Sheet :is-open="isOpenOnPhone" :label="shell?.pagesLabel ?? 'Pages'" @close="closeSheet">
        <template v-if="isOpenOnPhone">
            <div class="flex h-full flex-col p-3">
                <template v-if="shell">
                    <SidebarActions :shell="shell" class="px-2 pb-2" />
                </template>
                <NavigationList :is-mini="false" />
                <template v-if="shell">
                    <footer class="mt-auto border-t border-line pt-2">
                        <SidebarUserCard v-model:open="isPhoneAccountOpen" :shell="shell" />
                    </footer>
                </template>
            </div>
        </template>
    </Sheet>
</template>
