<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { ArtifactShareData } from "@generated/types/artifacts";
import { rememberShare } from "@shared/shareReturn";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";

/**
 * Sharing an artifact with anyone who has a link: the public address, or what to press to get one.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content: ArtifactShareData;
}>();

// ----------[ Composables ]----------

const page = usePage();
const { opened, close } = useDialog();

// ----------[ Computed ]----------

const shownVersion = computed(() => {
    const line = page.props.line as { version?: number } | undefined;
    const isItsPage = page.url.startsWith(`/artifacts/${opened.value?.reference.recordId?.split(":")[1]}`);

    return (isItsPage && line?.version) || props.content.newest;
});

// ----------[ Methods ]----------

function setUp(): void {
    if (!props.content.setUpHref || !opened.value) return;

    rememberShare(opened.value.reference, shownVersion.value);
    close();
    router.visit(props.content.setUpHref);
}
</script>

<template>
    <section class="border-b border-line px-4 pt-3 pb-3.5" data-public-link>
        <h3 class="m-0 text-body font-medium text-text">{{ translate("artifacts.frontend.share.title") }}</h3>
        <p class="m-0 mt-1 text-small text-text-3">{{ translate("artifacts.frontend.share.warning") }}</p>
        <template v-if="content.address">
            <p class="m-0 mt-2 text-field wrap-anywhere text-text-2" data-public-address>{{ content.address }}</p>
        </template>
        <template v-else>
            <p class="m-0 mt-2 text-field text-text-2" data-no-public-address>
                {{ translate("artifacts.frontend.share.no_address") }}
            </p>
            <template v-for="tunnel in content.tunnels" :key="tunnel.key">
                <div class="mt-2 flex items-center gap-2.5" :data-share-tunnel="tunnel.key">
                    <Icon :name="tunnel.icon" :size="16" class="flex-none text-text-3" />
                    <span class="min-w-0 flex-1 text-field">
                        <b class="block font-medium text-text">{{ tunnel.name }}</b>
                        <small class="block text-small text-text-3">{{ tunnel.state }}</small>
                        <template v-if="tunnel.opens">
                            <small class="block text-small text-text-2" data-tunnel-opens>{{ tunnel.opens }}</small>
                        </template>
                        <template v-if="tunnel.caution">
                            <small class="block text-small text-text-2" data-tunnel-caution>{{ tunnel.caution }}</small>
                        </template>
                    </span>
                    <template v-if="tunnel.action">
                        <PageActionButton :action="tunnel.action" data-share-tunnel-action />
                    </template>
                </div>
            </template>
            <template v-if="content.setUpHref">
                <SecondaryButton class="mt-2.5" data-set-up-tunnel @click="setUp">
                    {{ translate("artifacts.frontend.share.set_up") }}
                </SecondaryButton>
            </template>
            <template v-if="content.restriction">
                <p class="m-0 mt-2 text-field text-text-2" data-setup-restricted>{{ content.restriction }}</p>
            </template>
        </template>
    </section>
</template>
