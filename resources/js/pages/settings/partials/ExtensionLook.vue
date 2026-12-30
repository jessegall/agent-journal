<script setup lang="ts">
import { Link, router } from "@inertiajs/vue3";
import { onMounted, watch } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import FoldedSection from "@components/display/FoldedSection.vue";
import Icon from "@components/icon/Icon.vue";
import BreadcrumbBack from "@components/navigation/BreadcrumbBack.vue";
import { showToast } from "@shared/toasts";
import { provideActionScope } from "@shared/usePageActions";
import ExtensionAdds from "./ExtensionAdds.vue";
import ExtensionRun from "./ExtensionRun.vue";
import type { ExtensionInstallData, ExtensionLookData } from "@/generated/types/core";

/**
 * A version of an extension before the yes: where it comes from, whether it fits, what it brings, what it may do and
 * the way to install it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    look: ExtensionLookData;
    extensionInstall: ExtensionInstallData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Watchers ]----------

watch(
    () => props.extensionInstall.installedHref,
    (href) => href && router.visit(href),
);

watch(
    () => props.extensionInstall.stoppedNotice,
    (notice) => notice && leaveStopped(notice),
);

// ----------[ Lifecycle ]----------

provideActionScope(() => props.extensionInstall.forms);
onMounted(openSetup);

// ----------[ Methods ]----------

/** The switch-over reloads this page whole, so a setup that waits opens without a change to watch. */
function openSetup(): void {
    const { opensSetup, installedHref } = props.extensionInstall;

    if (opensSetup && installedHref) router.visit(installedHref);
}

function leaveStopped(notice: string): void {
    showToast(notice, "info");
    router.visit(props.look.backHref);
}
</script>

<template>
    <div class="max-w-225 px-settings pt-2 pb-8" data-extension-look>
        <BreadcrumbBack class="mb-4 -ml-2 hidden @2xl/page:flex" :label="look.backLabel" :href="look.backHref" />
        <template v-if="extensionInstall.run">
            <ExtensionRun :run="extensionInstall.run" :close-href="look.backHref" :copy-label="look.copyLabel" />
        </template>
        <template v-else>
            <dl class="m-0 mb-7 flex flex-wrap gap-x-9 gap-y-3">
                <template v-for="fact in look.facts" :key="fact.label">
                    <div>
                        <dt class="text-small text-text-3">{{ fact.label }}</dt>
                        <dd class="m-0 text-body text-text">{{ fact.value }}</dd>
                    </div>
                </template>
                <div>
                    <dt class="text-small text-text-3">{{ look.fitsLabel }}</dt>
                    <dd class="m-0 flex items-center gap-1.5 text-body text-text">
                        <template v-if="look.fitsText">
                            <Icon name="tick" :size="14" class="text-good" />
                            {{ look.fitsText }}
                        </template>
                        <template v-else>
                            <ul class="m-0 list-none p-0 text-danger" data-extension-refusals>
                                <template v-for="reason in look.refusals" :key="reason">
                                    <li>{{ reason }}</li>
                                </template>
                            </ul>
                        </template>
                    </dd>
                </div>
            </dl>
            <template v-if="look.readAs">
                <p class="mt-0 mb-6 text-field text-text-3">
                    {{ look.readAs }}
                    <template v-if="look.connectHref">
                        <Link :href="look.connectHref" class="text-text-2 underline">{{ look.connectLabel }}</Link>
                    </template>
                </p>
            </template>
            <div class="grid gap-x-10 @2xl/page:grid-cols-[minmax(0,1fr)_13.5rem]">
                <div>
                    <h3 class="m-0 mb-2 text-body font-semibold text-text">{{ look.addsTitle }}</h3>
                    <ExtensionAdds :adds="look.adds" />
                    <template v-if="look.texts.length">
                        <div class="mt-6" data-extension-texts>
                            <h3 class="m-0 mb-2 text-body font-semibold text-text">{{ look.textsTitle }}</h3>
                            <template v-for="piece in look.texts" :key="piece.name">
                                <FoldedSection :title="piece.name">
                                    <p class="m-0 text-field whitespace-pre-wrap text-text-2">{{ piece.text }}</p>
                                </FoldedSection>
                            </template>
                        </div>
                    </template>
                </div>
                <template v-if="look.menu.length || look.menuNote">
                    <div class="hidden @2xl/page:block">
                        <h3 class="m-0 mb-2 text-body font-semibold text-text">{{ look.menuTitle }}</h3>
                        <template v-if="look.menu.length">
                            <ul class="m-0 list-none rounded-card border border-border-2 bg-side p-1.5">
                                <template v-for="row in look.menu" :key="row.label">
                                    <li
                                        class="flex h-7.25 items-center gap-2 px-2 text-field"
                                        :class="[
                                            row.isNew ? 'font-medium text-text' : 'text-text-4',
                                            { 'mt-2': row.startsBlock },
                                        ]"
                                    >
                                        <span class="min-w-0 flex-1 truncate">{{ row.label }}</span>
                                        <template v-if="row.isNew">
                                            <span class="text-badge font-normal text-text-3">{{ look.newLabel }}</span>
                                        </template>
                                    </li>
                                </template>
                            </ul>
                        </template>
                        <template v-if="look.menuNote">
                            <p class="mt-2 mb-0 text-field text-text-3">{{ look.menuNote }}</p>
                        </template>
                    </div>
                </template>
            </div>
            <div
                class="mt-7 rounded-card border border-border-2 px-4 py-3.5 text-body text-text-2"
                data-extension-trust
            >
                <b class="block font-semibold text-text">{{ look.noteTitle }}</b>
                {{ look.noteText }}
            </div>
            <div class="mt-6 flex items-center justify-end gap-2 border-t border-line pt-3">
                <template v-if="extensionInstall.notYet">
                    <p class="m-0 mr-auto text-field text-text-2">{{ extensionInstall.notYet }}</p>
                </template>
                <Link :href="look.backHref" class="flex h-9 items-center px-3 text-body text-text-2 hover:text-text">
                    {{ look.cancelLabel }}
                </Link>
                <template v-if="extensionInstall.install">
                    <PageActionButton :action="extensionInstall.install" />
                </template>
                <template v-if="extensionInstall.installedHref">
                    <Link :href="extensionInstall.installedHref" class="flex h-9 items-center px-3 text-body text-text">
                        {{ look.installedLabel }}
                    </Link>
                </template>
            </div>
        </template>
    </div>
</template>
