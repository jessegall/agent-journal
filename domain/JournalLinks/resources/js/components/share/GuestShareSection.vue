<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import type { GuestShareData } from "@generated/types/journallinks";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";
import { useDialog } from "@shared/useDialog";
import { useGuestLink } from "../../composables/useGuestLink";
import GuestLinkForm from "./GuestLinkForm.vue";
import GuestLinkList from "./GuestLinkList.vue";
import GuestLinkShown from "./GuestLinkShown.vue";

/**
 * The guest links of a chat in its share dialog: those that stand, a new one, and the one that was just made.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    content: GuestShareData;
}>();

// ----------[ State ]----------

const isMaking = ref(false);
const replacedId = ref<string | null>(null);
const minutes = ref("60");
const earlier = ref(false);

// ----------[ Composables ]----------

const { reload } = useDialog();
const { problem, isSending, made, create, forget } = useGuestLink();
const { outcome, copy } = useCopy();

// ----------[ Computed ]----------

const view = computed(() => {
    if (made.value) return "made";
    if (props.content.guests.length > 0 && !isMaking.value) return "list";

    return props.content.address ? "form" : "noAddress";
});

// ----------[ Watchers ]----------

watch(made, (link) => {
    if (link) reload({ only: ["section"] });
});

// ----------[ Methods ]----------

async function send(): Promise<void> {
    const { createHref } = props.content;
    const href = replacedId.value ? `${createHref}?replaces=${replacedId.value}` : createHref;

    await create({ href, minutes: Number(minutes.value), earlier: earlier.value });
}

function startNew(): void {
    forget();
    replacedId.value = null;
    isMaking.value = true;
}

function startReplacement(id: string): void {
    startNew();
    replacedId.value = id;
}
</script>

<template>
    <section class="flex flex-col gap-3 px-4 pt-3 pb-4" data-guest-share>
        <template v-if="view === 'noAddress'">
            <p class="m-0 text-field text-text-2" data-guest-no-address>
                {{ translate("journal-links.frontend.guest.no_address") }}
            </p>
            <template v-if="content.restriction">
                <p class="m-0 text-field text-text-3">{{ content.restriction }}</p>
            </template>
            <template v-if="content.setUpHref">
                <Link :href="content.setUpHref" class="self-start text-field text-link" data-guest-set-up>
                    {{ translate("journal-links.frontend.guest.set_up") }}
                </Link>
            </template>
        </template>
        <template v-if="view === 'form'">
            <GuestLinkForm
                v-model:minutes="minutes"
                v-model:earlier="earlier"
                :agent-name="content.agentName"
                :is-tunnel="content.isTunnel"
            />
        </template>
        <template v-if="view === 'made' && made">
            <GuestLinkShown :made="made" />
        </template>
        <template v-if="view === 'list'">
            <GuestLinkList :guests="content.guests" :places="content.places" @replace="startReplacement" />
        </template>
        <template v-if="problem">
            <p class="m-0 text-field text-danger" role="alert" data-guest-problem>{{ problem }}</p>
        </template>
        <StepButtons>
            <template v-if="view === 'form'">
                <PrimaryButton :pending="isSending" data-guest-create @click="send">
                    {{ translate("journal-links.frontend.guest.create") }}
                </PrimaryButton>
            </template>
            <template v-if="view === 'made' && made">
                <PrimaryButton data-guest-copy @click="copy(made.link)">
                    {{
                        outcome === "copied"
                            ? translate("journal-links.frontend.guest.copied")
                            : translate("journal-links.frontend.guest.copy")
                    }}
                </PrimaryButton>
            </template>
            <template v-if="view === 'list' && content.guests.length < content.places">
                <PrimaryButton data-guest-new @click="startNew">
                    {{ translate("journal-links.frontend.guest.new_link") }}
                </PrimaryButton>
            </template>
        </StepButtons>
    </section>
</template>
