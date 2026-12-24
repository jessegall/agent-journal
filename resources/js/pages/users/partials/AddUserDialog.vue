<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import Field from "@components/form/Field.vue";
import { translate } from "@shared/translate";
import type { UsersData } from "@/generated/types/core";
import JoinLink from "./JoinLink.vue";
import UserFace from "./UserFace.vue";

/**
 * Adding someone in two steps: who they are, and then the link to send them.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    users: UsersData;
}>();

const emit = defineEmits<{
    close: [addedId: string | undefined];
}>();

const FORM_ID = "add-user";

// ----------[ State ]----------

const addedEmail = ref<string>();

const form = useForm({
    firstName: "",
    lastName: "",
    email: "",
});

// ----------[ Computed ]----------

const added = computed(() => props.users.users.find((user) => user.email === addedEmail.value));

const title = computed(() =>
    added.value
        ? translate("core.frontend.users.send_link", { name: added.value.firstName })
        : translate("core.frontend.users.add"),
);

// ----------[ Methods ]----------

function add(): void {
    const email = form.email.trim().toLowerCase();

    form.post(props.users.addHref, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => (addedEmail.value = email),
    });
}
</script>

<template>
    <Dialog open header size="sm" :title="title" @close="emit('close', added?.id)">
        <template v-if="added?.joinHref">
            <div class="flex rise-in flex-col gap-4 px-4 py-4" data-user-added>
                <div class="flex items-center gap-3">
                    <UserFace :user="added" />
                    <div class="min-w-0" role="status">
                        <p class="m-0 truncate text-empty font-semibold text-text">
                            {{ translate("core.frontend.users.added", { name: added.name }) }}
                        </p>
                        <p class="m-0 text-small text-text-3">{{ translate("core.frontend.users.link_line") }}</p>
                    </div>
                </div>
                <JoinLink :href="added.joinHref" :name="added.name" takes-focus />
                <p class="m-0 text-small text-text-3">
                    {{ translate("core.frontend.users.no_email", { name: added.firstName }) }}
                </p>
            </div>
        </template>
        <template v-else>
            <form :id="FORM_ID" class="flex flex-col gap-4 px-4 py-4" data-add-user @submit.prevent="add">
                <p class="m-0 text-small text-text-3">{{ translate("core.frontend.users.add_line") }}</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <Field
                        v-model="form.firstName"
                        :label="translate('core.frontend.users.first_name')"
                        :error="form.errors.firstName"
                        autocomplete="off"
                    />
                    <Field
                        v-model="form.lastName"
                        :label="translate('core.frontend.users.last_name')"
                        :error="form.errors.lastName"
                        autocomplete="off"
                    />
                </div>
                <Field
                    v-model="form.email"
                    email
                    :label="translate('core.frontend.users.email')"
                    :error="form.errors.email"
                    autocomplete="off"
                />
            </form>
        </template>
        <template #footer>
            <template v-if="added">
                <PrimaryButton @click="emit('close', added.id)">
                    {{ translate("core.frontend.users.done") }}
                </PrimaryButton>
            </template>
            <template v-else>
                <GhostButton @click="emit('close', undefined)">
                    {{ translate("core.frontend.words.cancel") }}
                </GhostButton>
                <PrimaryButton type="submit" :form="FORM_ID" :pending="form.processing">
                    {{ translate("core.frontend.users.submit") }}
                </PrimaryButton>
            </template>
        </template>
    </Dialog>
</template>
