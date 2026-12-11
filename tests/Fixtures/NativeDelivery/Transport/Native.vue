<script setup lang="ts">
import { useHttp } from "@inertiajs/vue3";
import { challenge } from "@generated/routes/accounts";

const request = useHttp({});

function read(attempt: string) {
    return request.post(challenge({ attempt }).url);
}

function next(fetch: () => void): void {
    fetch();
}
</script>
