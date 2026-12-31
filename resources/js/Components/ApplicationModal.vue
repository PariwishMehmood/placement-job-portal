<script setup>
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    opportunity: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['close', 'submitted']);

const clientResumeError = ref('');

const form = useForm({
    cover_letter: '',
    resume: null,
});

function handleFileChange(event) {
    clientResumeError.value = '';
    const file = event.target.files?.[0] ?? null;

    if (!file) {
        form.resume = null;
        return;
    }

    if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
        clientResumeError.value = 'Only PDF files are allowed.';
        event.target.value = '';
        form.resume = null;
        return;
    }

    if (file.size > 5 * 1024 * 1024) {
        clientResumeError.value = 'Resume PDF must be 5 MB or smaller.';
        event.target.value = '';
        form.resume = null;
        return;
    }

    form.resume = file;
}

function submit() {
    if (clientResumeError.value) return;

    form.post(route('opportunities.apply', props.opportunity.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            clientResumeError.value = '';
            emit('submitted');
            emit('close');
        },
    });
}
</script>

<template>
    <div
        v-if="show"
        class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4"
        role="dialog"
        aria-modal="true"
    >
        <div class="w-full max-w-lg rounded-lg bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">
                        Apply for {{ opportunity.title }}
                    </h3>
                    <p class="text-xs text-gray-500">
                        {{ opportunity.company?.name ?? 'Company' }}
                    </p>
                </div>
                <button
                    type="button"
                    @click="$emit('close')"
                    class="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                >
                    ✕
                </button>
            </div>

            <form @submit.prevent="submit" class="space-y-4 px-6 py-5">
                <div
                    v-if="form.errors.general"
                    class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
                >
                    {{ form.errors.general }}
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">
                        Cover Letter <span class="text-red-500">*</span>
                    </label>
                    <textarea
                        v-model="form.cover_letter"
                        rows="5"
                        required
                        minlength="20"
                        placeholder="Briefly explain why you are a strong fit for this role..."
                        class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    <p v-if="form.errors.cover_letter" class="mt-1 text-xs text-red-600">
                        {{ form.errors.cover_letter }}
                    </p>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700">
                        Resume (PDF, optional, max 5 MB)
                    </label>
                    <input
                        type="file"
                        accept=".pdf,application/pdf"
                        @change="handleFileChange"
                        class="block w-full text-sm text-gray-600 file:mr-4 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100"
                    />
                    <p v-if="clientResumeError" class="mt-1 text-xs text-red-600">
                        {{ clientResumeError }}
                    </p>
                    <p v-else-if="form.errors.resume" class="mt-1 text-xs text-red-600">
                        {{ form.errors.resume }}
                    </p>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-gray-100 pt-4">
                    <button
                        type="button"
                        @click="$emit('close')"
                        class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing || Boolean(clientResumeError)"
                        class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{ form.processing ? 'Submitting...' : 'Submit Application' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>