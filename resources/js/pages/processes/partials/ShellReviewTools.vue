<script setup lang="ts">
import { Form, useForm, usePage } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import Button from "@components/button/Button.vue";
import Field from "@components/form/Field.vue";
import FormErrors from "@components/form/FormErrors.vue";
import Input from "@components/form/Input.vue";
import Textarea from "@components/form/Textarea.vue";
import { importProposals, issueEvidencePermit, revokeShellPermissions, saveShellRule } from "@generated/routes/processes";
import RuleDeclarationForm from "./RuleDeclarationForm.vue";

const page = usePage();
const permit = computed(() => page.flash.evidencePermit);
const byteCap = ref("104857600");
const secondsCap = ref("600");
const minutesValid = ref("60");
const revocation = useForm({ source: "", classes: "", commands: "" });

function revoke(): void {
    let patterns: string[][] = [];

    if (revocation.commands.trim() !== "") {
        try {
            patterns = JSON.parse(revocation.commands);
        } catch {
            revocation.setError("commands", "Enter the exact commands as a JSON list of argument lists.");

            return;
        }
    }

    revocation
        .transform(({ source, classes }) => ({
            source,
            classes: classes.split(/[\s,]+/).filter(Boolean),
            patterns,
        }))
        .submit(revokeShellPermissions(), { preserveScroll: true });
}
</script>

<template>
    <section aria-label="Shell rule management" class="flex flex-col gap-3">
        <RuleDeclarationForm :action="saveShellRule()" :revision="0" label="Save a rule" needs-reason />
        <details>
            <summary>Import rule proposals</summary>
            <Form :action="importProposals()" v-slot="{ processing, errors }" class="flex flex-col gap-2">
                <label class="flex flex-col gap-1">
                    Declaration file JSON
                    <Textarea name="declarations" required />
                </label>
                <Button type="submit" variant="bordered" :pending="processing">Import proposals</Button>
                <FormErrors :errors="errors" />
            </Form>
        </details>
        <details :open="typeof permit === 'string'">
            <summary>Issue an evidence permit</summary>
            <Form :action="issueEvidencePermit()" v-slot="{ processing, errors }" class="flex flex-col gap-2">
                <label class="flex flex-col gap-1">Command <Input name="line" required /></label>
                <label class="flex flex-col gap-1">Working folder <Input name="working_folder" required /></label>
                <label class="flex flex-col gap-1">Runner reference <Input name="runner" placeholder="agent:…" required /></label>
                <label class="flex flex-col gap-1">Byte cap <Input v-model="byteCap" name="byte_cap" numeric min="1" required /></label>
                <label class="flex flex-col gap-1">Seconds cap <Input v-model="secondsCap" name="seconds_cap" numeric min="1" required /></label>
                <label class="flex flex-col gap-1">Valid for minutes <Input v-model="minutesValid" name="minutes_valid" numeric min="1" required /></label>
                <Button type="submit" variant="bordered" :pending="processing">Issue permit</Button>
                <FormErrors :errors="errors" />
            </Form>
            <p v-if="typeof permit === 'string'" role="status">Evidence permit <code>{{ permit }}</code></p>
        </details>
        <details>
            <summary>Revoke shell permissions</summary>
            <form class="flex flex-col gap-2" @submit.prevent="revoke">
                <Field v-model="revocation.source" label="Permission source" />
                <Field v-model="revocation.classes" label="Classes" hint="Separate class names with spaces or commas." />
                <Field v-model="revocation.commands" label="Exact commands" hint="Enter a JSON list of argument lists." multiline />
                <Button type="submit" variant="bordered" :pending="revocation.processing">Revoke permissions</Button>
                <FormErrors :errors="revocation.errors" />
            </form>
        </details>
    </section>
</template>
