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
import SidebarProfileCard from "./SidebarProfileCard.vue";

defineProps<{ shell?: ShellData }>();
const page = usePage();
const { installation } = useAppContext();
const { isMini, isOpenOnPhone, closeOnPhone, toggle } = useSidebar();
const isAccountOpen = ref(false);
const isPhoneAccountOpen = ref(false);

watch(() => page.url, () => {
    isAccountOpen.value = false;
    isPhoneAccountOpen.value = false;
    closeOnPhone();
});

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
        aria-label="Sidebar"
        class="relative z-100 flex shrink-0 flex-col border-r border-border bg-side pt-3 pb-3 max-[760px]:hidden"
        :class="isMini ? 'w-12' : 'w-54'"
    >
        <div
            class="flex items-center gap-2 whitespace-nowrap text-text"
            :class="isMini ? 'flex-col gap-1.5 pb-2.5' : 'pr-2 pb-3 pl-4'"
        >
            <Logo />
            <span v-if="!isMini" class="min-w-0 flex-1 truncate font-semibold">{{ installation.name }}</span>
            <IconButton
                v-if="shell"
                :icon="isMini ? 'sidebar-expand' : 'sidebar-collapse'"
                :label="isMini ? shell.expandSidebar : shell.collapseSidebar"
                dense
                :class="isMini ? 'h-7 w-8' : 'size-6'"
                @click="changeSidebar"
            />
        </div>
        <NavigationList :is-mini="isMini" />
        <footer class="mt-auto flex flex-col gap-1 border-t border-line pt-2">
            <SidebarProfileCard v-if="shell" v-model:open="isAccountOpen" :shell="shell" :is-mini="isMini" />
            <p v-if="!isMini" class="truncate px-4 font-mono text-[10.5px] text-text-4" data-installed-version>
                {{ installation.version }}
            </p>
        </footer>
    </aside>
    <Sheet :is-open="isOpenOnPhone" :title="shell?.pagesLabel ?? 'Pages'" @close="closeSheet">
        <div v-if="isOpenOnPhone" class="flex h-full flex-col">
            <NavigationList :is-mini="false" />
            <footer v-if="shell" class="mt-auto border-t border-line pt-2">
                <SidebarProfileCard v-model:open="isPhoneAccountOpen" :shell="shell" />
            </footer>
        </div>
    </Sheet>
</template>
