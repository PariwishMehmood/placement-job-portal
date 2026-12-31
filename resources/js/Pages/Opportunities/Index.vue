<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';

const props = defineProps({
    opportunities: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const form = reactive({
    search: props.filters.search ?? '',
    work_mode: props.filters.work_mode ?? 'all',
    city: props.filters.city ?? '',
    job_type: props.filters.job_type ?? 'all',
});

let debounceTimer = null;

function applyFilters() {
    const query = {};
    if (form.search.trim()) query.search = form.search.trim();
    if (form.work_mode && form.work_mode !== 'all') query.work_mode = form.work_mode;
    if (form.city.trim()) query.city = form.city.trim();
    if (form.job_type && form.job_type !== 'all') query.job_type = form.job_type;

    router.get(route('opportunities.index'), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function resetFilters() {
    form.search = '';
    form.work_mode = 'all';
    form.city = '';
    form.job_type = 'all';
    applyFilters();
}

watch(
    () => [form.search, form.city],
    () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(applyFilters, 300);
    }
);

watch(
    () => [form.work_mode, form.job_type],
    () => applyFilters()
);
</script>

<template>
    <Head title="Opportunities" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">
                        Opportunity Discovery
                    </h2>
                    <p class="text-sm text-gray-500">
                        Browse active roles and apply directly with your resume.
                    </p>
                </div>
                <span class="text-sm font-medium text-gray-600">
                    {{ opportunities.total }} role{{ opportunities.total === 1 ? '' : 's' }} found
                </span>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div class="rounded-lg bg-white p-4 shadow-sm sm:p-6">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-5">
                        <div class="lg:col-span-2">
                            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-gray-600">
                                Search
                            </label>
                            <input
                                v-model="form.search"
                                type="text"
                                placeholder="Job title or company..."
                                class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-gray-600">
                                Work Mode
                            </label>
                            <select
                                v-model="form.work_mode"
                                class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="all">All Modes</option>
                                <option value="remote">Remote</option>
                                <option value="full-time">Full-time</option>
                                <option value="part-time">Part-time</option>
                                <option value="internship">Internship</option>
                                <option value="contract">Contract</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-gray-600">
                                City
                            </label>
                            <input
                                v-model="form.city"
                                type="text"
                                placeholder="e.g. Lahore, Karachi"
                                class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-gray-600">
                                Job Type
                            </label>
                            <select
                                v-model="form.job_type"
                                class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="all">All Types</option>
                                <option value="full-time">Full-time</option>
                                <option value="part-time">Part-time</option>
                                <option value="internship">Internship</option>
                                <option value="contract">Contract</option>
                                <option value="remote">Remote</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 flex justify-end">
                        <button
                            type="button"
                            @click="resetFilters"
                            class="text-sm font-medium text-indigo-600 hover:text-indigo-800"
                        >
                            Clear filters
                        </button>
                    </div>
                </div>

                <div
                    v-if="opportunities.data.length"
                    class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3"
                >
                    <Link
                        v-for="item in opportunities.data"
                        :key="item.id"
                        :href="route('opportunities.show', item.id)"
                        class="flex flex-col justify-between rounded-lg border border-gray-200 bg-white p-5 shadow-sm transition hover:border-indigo-300 hover:shadow-md"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-base font-semibold text-gray-900">
                                    {{ item.title }}
                                </h3>
                                <span
                                    v-if="item.job_type"
                                    class="shrink-0 rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium capitalize text-indigo-700"
                                >
                                    {{ item.job_type }}
                                </span>
                            </div>

                            <p class="mt-1 text-sm font-medium text-gray-600">
                                {{ item.company?.name ?? 'Company' }}
                            </p>
                            <p class="mt-1 text-xs text-gray-500">
                                {{ item.location ?? item.company?.location ?? 'Location TBD' }}
                            </p>

                            <div
                                v-if="item.skills?.length"
                                class="mt-3 flex flex-wrap gap-1.5"
                            >
                                <span
                                    v-for="skill in item.skills.slice(0, 4)"
                                    :key="skill.id"
                                    class="rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-700"
                                >
                                    {{ skill.name }}
                                </span>
                                <span
                                    v-if="item.skills.length > 4"
                                    class="rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-500"
                                >
                                    +{{ item.skills.length - 4 }}
                                </span>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center justify-between border-t border-gray-100 pt-3 text-xs text-gray-500">
                            <span v-if="item.application_deadline">
                                Deadline: {{ new Date(item.application_deadline).toLocaleDateString() }}
                            </span>
                            <span v-else>Open until filled</span>
                            <span class="font-medium text-indigo-600">View Details →</span>
                        </div>
                    </Link>
                </div>

                <div
                    v-else
                    class="rounded-lg bg-white p-10 text-center shadow-sm"
                >
                    <h3 class="text-base font-semibold text-gray-900">
                        No opportunities match your filters
                    </h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Try clearing your search or choosing a different work mode or city.
                    </p>
                    <button
                        type="button"
                        @click="resetFilters"
                        class="mt-4 rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                    >
                        Reset Filters
                    </button>
                </div>

                <div
                    v-if="opportunities.links?.length > 3"
                    class="flex flex-wrap items-center justify-center gap-1 pt-2"
                >
                    <template v-for="(link, idx) in opportunities.links" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            preserve-state
                            v-html="link.label"
                            :class="[
                                'rounded-md border px-3 py-1.5 text-sm',
                                link.active
                                    ? 'border-indigo-600 bg-indigo-600 text-white'
                                    : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50',
                            ]"
                        />
                        <span
                            v-else
                            v-html="link.label"
                            class="rounded-md border border-gray-200 bg-gray-50 px-3 py-1.5 text-sm text-gray-400"
                        />
                    </template>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>