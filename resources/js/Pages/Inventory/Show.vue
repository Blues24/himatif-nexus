<script setup>
import { computed, ref } from "vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import RentalRequestForm from "@/Components/RentalRequestForm.vue";
import { resolveStorageUrl } from "@/utils/storageUrl";

const props = defineProps({
    item: {
        type: Object,
        required: true,
    },
});

const page = usePage();
const canEditInventory = computed(() =>
    ["bph", "manset"].includes(page.props.auth?.user?.role_slug),
);

const imageBroken = ref(false);
const imageUrl = computed(() => resolveStorageUrl(props.item.gambar_barang));

const mappedItem = computed(() => ({
    id: props.item.inventaris_id,
    code: `INV-${String(props.item.inventaris_id).padStart(3, "0")}`,
    nama: props.item.nama_barang,
    stok: Number(props.item.stok ?? 0),
    kondisi: props.item.kondisi || "baik",
}));

const statusBadge = computed(() => {
    if (mappedItem.value.kondisi !== "baik") {
        return {
            label: mappedItem.value.kondisi === "rusak" ? "Kondisi Rusak" : "Hilang",
            classes: "bg-red-600 text-white",
        };
    }

    if (mappedItem.value.stok > 0) {
        return {
            label: "Tersedia",
            classes: "bg-emerald-600 text-white",
        };
    }

    return {
        label: "Sedang Disewa",
        classes: "bg-amber-500 text-white",
    };
});

const conditionLabel = computed(() => ({
    baik: "Baik (Siap Pakai)",
    rusak: "Rusak",
    hilang: "Hilang",
}[mappedItem.value.kondisi] || mappedItem.value.kondisi));
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`${item.nama_barang} - Penyewaan Inventaris HIMATIF`" />

        <div class="py-10 bg-slate-50 min-h-screen">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <Link
                    :href="route('penyewaan-inventaris')"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-[#F95700] mb-6 transition"
                >
                    ← Kembali ke daftar inventaris
                </Link>

                <div
                    class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden"
                >
                    <div class="md:flex">
                        <!-- Image -->
                        <div
                            class="md:w-1/2 min-h-[320px] md:min-h-[420px] bg-gradient-to-br from-slate-800 to-slate-900 flex items-center justify-center relative"
                        >
                            <img
                                v-if="imageUrl && !imageBroken"
                                :src="imageUrl"
                                :alt="item.nama_barang"
                                class="w-full h-full object-cover"
                                @error="imageBroken = true"
                            />
                            <div
                                v-else
                                class="flex flex-col items-center justify-center text-center p-6 text-slate-300"
                            >
                                <span class="text-5xl mb-2">📦</span>
                                <span class="text-xs font-black tracking-wider uppercase text-white">
                                    DOKUMENTASI ALAT
                                </span>
                                <span class="text-xs text-slate-400 mt-1">
                                    {{ mappedItem.code }}
                                </span>
                            </div>

                            <span
                                class="absolute top-4 left-4 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider shadow-sm"
                                :class="statusBadge.classes"
                            >
                                {{ statusBadge.label }}
                            </span>
                        </div>

                        <!-- Details & Rental Form -->
                        <div class="md:w-1/2 p-6 sm:p-8 flex flex-col justify-between space-y-6">
                            <div class="space-y-4">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold font-mono px-2.5 py-0.5 rounded-md bg-orange-100 text-orange-700">
                                        {{ mappedItem.code }}
                                    </span>
                                    <span class="text-xs font-black tracking-widest text-[#F95700] uppercase">
                                        INVENTARIS HIMATIF
                                    </span>
                                </div>

                                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 mt-1">
                                    {{ item.nama_barang }}
                                </h1>

                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="text-xs font-semibold text-slate-500">
                                        Stok:
                                        <strong class="ml-1 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800">
                                            {{ mappedItem.stok }} unit
                                        </strong>
                                    </span>
                                    <span class="text-xs font-semibold text-slate-500">
                                        Kondisi:
                                        <strong class="ml-1 px-2.5 py-1 rounded-full bg-slate-100 text-slate-800">
                                            {{ conditionLabel }}
                                        </strong>
                                    </span>
                                </div>
                            </div>

                            <div class="space-y-4 pt-4 border-t border-slate-200">
                                <h2 class="text-xs font-black uppercase tracking-wider text-slate-800">
                                    Form Pengajuan Penyewaan Alat
                                </h2>

                                <RentalRequestForm :item="mappedItem" />

                                <div v-if="canEditInventory" class="pt-2">
                                    <Link
                                        :href="route('admin.inventaris.index', { edit: item.inventaris_id })"
                                        class="inline-flex items-center px-4 py-2.5 bg-amber-500 text-white font-bold text-xs sm:text-sm rounded-xl hover:bg-amber-600 transition"
                                    >
                                        Edit Alat
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
