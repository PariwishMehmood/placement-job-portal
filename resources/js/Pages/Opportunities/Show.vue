<script setup>
import ApplicationModal from '@/Components/ApplicationModal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    opportunity: {
        type: Object,
        required: true,
    },
    hasApplied: {
        type: Boolean,
        default: false,
    },
    isClosed: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const showModal = ref(false);
const localSuccess = ref('');

const successMessage = computed(
    () => localSuccess.value || page.props.flash?.success || ''
);

const deadlineLabel = computed(() => {
    if (!props.opportunity.application_deadline) return 'Open until filled';
    const deadline = new Date(props.opportunity.application_deadline);
    const diffMs = deadline.getTime() - Date.now();
    const days = Math.ceil(diffMs / (1000 * 60 * 60 * 24));

    if (days < 0) return `Expired on ${deadline.toLocaleDateString()}`;
    if (days === 0) return 'Closes today';
    if (days === 1) return '1 day left';
    return `${days} days left (${deadline.toLocaleDateString()})`;
});

function handleSubmitted() {
    localSuccess.value = 'Application submitted successfully!';
}
</script>

<template>
    <Head :title="opportunity.title" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <Link
                    :href="route('opportunities.index')"
                    class="text-sm font-medium text-indigo-600 hover:text-indigo-800"
                >
                    ← Back to Opportunities
                </Link>
                <span class="text-xs font-medium text-gray-500">
                    {{ deadlineLabel }}
                </span>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div
                    v-if="successMessage"
                    class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800"
                >
                    {{ successMessage }}
                </div>

                <div class="rounded-lg bg-white p-6 shadow-sm">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h1 class="text-2xl font-bold text-gray-900">
                                {{ opportunity.title }}
                            </h1>
                            <p class="mt-1 text-base font-medium text-gray-700">
                                {{ opportunity.company?.name ?? 'Company' }}
                            </p>
                            <div class="mt-2 flex flex-wrap gap-2 text-xs text-gray-600">
                                <span
                                    v-if="opportunity.location"
                                    class="rounded bg-gray-100 px-2.5 py-1"
                                >
                                    {{ opportunity.location }}
                                </span>
                                <span
                                    v-if="opportunity.job_type"
                                    class="rounded bg-indigo-50 px-2.5 py-1 capitalize text-indigo-700"
                                >
                                    {{ opportunity.job_type }}
                                </span>
                                <span class="rounded bg-gray-100 px-2.5 py-1">
                                    {{ deadlineLabel }}
                                </span>
                            </div>
                        </div>

                        <div class="shrink-0">
                            <span
                                v-if="hasApplied"
                                class="inline-flex items-center rounded-md bg-green-100 px-4 py-2 text-sm font-semibold text-green-800"
                            >
                                Already Applied
                            </span>
                            <span
                                v-else-if="isClosed"
                                class="inline-flex items-center rounded-md bg-gray-200 px-4 py-2 text-sm font-semibold text-gray-700"
                            >
                                Closed / Expired
                            </span>
                            <button
                                v-else
                                type="button"
                                @click="showModal = true"
                                class="inline-flex items-center rounded-md bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700"
                            >
                                Apply Now
                            </button>
                        </div>
                    </div>

                    <div class="mt-6 border-t border-gray-100 pt-6">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500">
                            Role Description
                        </h2>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-gray-700">
                            {{ opportunity.description ?? 'No description provided.' }}
                        </p>
                    </div>

                    <div
                        v-if="opportunity.skills?.length"
                        class="mt-6 border-t border-gray-100 pt-6"
                    >
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500">
                            Required Skills
                        </h2>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span
                                v-for="skill in opportunity.skills"
                                :key="skill.id"
                                class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-800"
                            >
                                {{ skill.name }}
                            </span>
                        </div>
                    </div>

                    <div
                        v-if="opportunity.company"
                        class="mt-6 border-t border-gray-100 pt-6"
                    >
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500">
                            About the Company
                        </h2>
                        <p class="mt-2 text-sm font-medium text-gray-900">
                            {{ opportunity.company.name }}
                        </p>
                        <p v-if="opportunity.company.industry" class="text-sm text-gray-600">
                            {{ opportunity.company.industry }}
                        </p>
                        <p v-if="opportunity.company.location" class="text-sm text-gray-600">
                            {{ opportunity.company.location }}
                        </p>
                        <a
                            v-if="opportunity.company.website"
                            :href="opportunity.company.website"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-1 inline-block text-sm text-indigo-600 hover:underline"
                        >
                            {{ opportunity.company.website }}
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <ApplicationModal
            :show="showModal"
            :opportunity="opportunity"
            @close="showModal = false"
            @submitted="handleSubmitted"
        />
    </AuthenticatedLayout>
</template>