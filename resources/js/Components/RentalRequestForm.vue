<script setup>
import { useForm, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { normalizeWhatsappNumber } from "@/utils/whatsapp";

const props = defineProps({
    item: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(["submitted"]);

const page = usePage();
const authUser = computed(() => page.props.auth?.user || null);
const mansetWhatsapp = computed(() =>
    normalizeWhatsappNumber(
        page.props.manset?.whatsapp || page.props.danus?.whatsapp,
        "6283834587181",
    ),
);

const todayStr = () => new Date().toISOString().slice(0, 10);
const addDaysStr = (baseDate, days) => {
    const d = new Date(`${baseDate}T00:00:00`);
    d.setDate(d.getDate() + days);
    return d.toISOString().slice(0, 10);
};

const maxQuantity = computed(() => Math.max(0, Number(props.item?.stok ?? 0)));
const isRentable = computed(
    () => props.item?.kondisi === "baik" && maxQuantity.value > 0,
);

const rentalForm = useForm({
    inventaris_alat_id: props.item?.id ?? null,
    nama_peminjam: authUser.value?.nama || authUser.value?.name || "",
    nim_organisasi: "",
    no_whatsapp: "",
    jumlah_pinjam: isRentable.value ? 1 : 0,
    tanggal_pinjam: todayStr(),
    tanggal_kembali: addDaysStr(todayStr(), 1),
    keperluan: "",
});

const rentalSubmitted = ref(false);
const lastWhatsappUrl = ref("");

watch(
    () => props.item?.id,
    (newId) => {
        rentalForm.inventaris_alat_id = newId ?? null;
        rentalForm.jumlah_pinjam = isRentable.value ? 1 : 0;
        rentalSubmitted.value = false;
        lastWhatsappUrl.value = "";
        rentalForm.clearErrors();
    },
    { immediate: true },
);

watch(
    () => rentalForm.tanggal_pinjam,
    (newStart) => {
        if (newStart && (!rentalForm.tanggal_kembali || rentalForm.tanggal_kembali <= newStart)) {
            rentalForm.tanggal_kembali = addDaysStr(newStart, 1);
        }
    },
);

const buildWhatsappUrl = () => {
    const lines = [
        "Halo Admin Manset HIMATIF, saya ingin mengajukan penyewaan alat:",
        `• Alat: *${props.item?.nama || "Inventaris HIMATIF"}* (${props.item?.code || ""})`,
        `• Jumlah: *${rentalForm.jumlah_pinjam} unit*`,
        `• Tanggal Sewa: *${rentalForm.tanggal_pinjam}*`,
        `• Tanggal Kembali: *${rentalForm.tanggal_kembali}*`,
        `• Nama Peminjam / PIC: *${rentalForm.nama_peminjam}*`,
        `• NIM / Organisasi: *${rentalForm.nim_organisasi}*`,
        `• No. WhatsApp: *${rentalForm.no_whatsapp}*`,
        `• Keperluan: ${rentalForm.keperluan.trim()}`,
        "",
        "Pengajuan sudah tercatat di Panel Manset. Mohon konfirmasi ketersediaan dan pengambilan alat. Terima kasih!",
    ];

    return `https://wa.me/${mansetWhatsapp.value}?text=${encodeURIComponent(lines.join("\n"))}`;
};

const decrementQuantity = () => {
    if (rentalForm.jumlah_pinjam > 1) {
        rentalForm.jumlah_pinjam -= 1;
    }
};

const incrementQuantity = () => {
    if (rentalForm.jumlah_pinjam < maxQuantity.value) {
        rentalForm.jumlah_pinjam += 1;
    }
};

const resetAfterRental = () => {
    rentalSubmitted.value = false;
    lastWhatsappUrl.value = "";
    rentalForm.jumlah_pinjam = isRentable.value ? 1 : 0;
    rentalForm.keperluan = "";
    rentalForm.clearErrors();
};

const submitRental = () => {
    if (!props.item || !isRentable.value) {
        return;
    }

    const whatsappUrl = buildWhatsappUrl();
    rentalForm.inventaris_alat_id = props.item.id;
    rentalForm.post(route("penyewaan.store"), {
        preserveScroll: true,
        onSuccess: () => {
            rentalSubmitted.value = true;
            lastWhatsappUrl.value = whatsappUrl;
            if (typeof window !== "undefined") {
                window.open(whatsappUrl, "_blank", "noopener,noreferrer");
            }
            emit("submitted", {
                inventaris_alat_id: props.item.id,
                jumlah_pinjam: rentalForm.jumlah_pinjam,
                whatsappUrl,
            });
        },
    });
};
</script>

<template>
    <form @submit.prevent="submitRental" class="space-y-4 text-left">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700">
                    Nama Peminjam / PIC*
                </label>
                <input
                    v-model="rentalForm.nama_peminjam"
                    type="text"
                    required
                    maxlength="100"
                    placeholder="Contoh: Ahmad Fauzi"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                />
                <p v-if="rentalForm.errors.nama_peminjam" class="text-xs text-red-600" role="alert">
                    {{ rentalForm.errors.nama_peminjam }}
                </p>
            </div>

            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700">
                    NIM / Organisasi / Kelas*
                </label>
                <input
                    v-model="rentalForm.nim_organisasi"
                    type="text"
                    required
                    maxlength="100"
                    placeholder="Contoh: 2305001 / Panitia IT Cast"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                />
                <p v-if="rentalForm.errors.nim_organisasi" class="text-xs text-red-600" role="alert">
                    {{ rentalForm.errors.nim_organisasi }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700">
                    No. WhatsApp Aktif*
                </label>
                <input
                    v-model="rentalForm.no_whatsapp"
                    type="tel"
                    required
                    maxlength="25"
                    placeholder="Contoh: 081234567890"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                />
                <p v-if="rentalForm.errors.no_whatsapp" class="text-xs text-red-600" role="alert">
                    {{ rentalForm.errors.no_whatsapp }}
                </p>
            </div>

            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700">
                    Jumlah Unit*
                </label>
                <div class="flex items-center gap-3">
                    <div class="flex items-center border border-slate-200 rounded-xl bg-white overflow-hidden shadow-xs">
                        <button
                            type="button"
                            :disabled="rentalForm.jumlah_pinjam <= 1 || !isRentable"
                            @click="decrementQuantity"
                            class="px-3.5 py-2 hover:bg-slate-100 text-slate-700 font-bold text-sm transition disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            −
                        </button>
                        <span class="px-4 py-2 text-xs sm:text-sm font-bold text-slate-900 border-x border-slate-100 min-w-[44px] text-center">
                            {{ rentalForm.jumlah_pinjam }}
                        </span>
                        <button
                            type="button"
                            :disabled="rentalForm.jumlah_pinjam >= maxQuantity || !isRentable"
                            @click="incrementQuantity"
                            class="px-3.5 py-2 hover:bg-slate-100 text-slate-700 font-bold text-sm transition disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            +
                        </button>
                    </div>
                    <span class="text-xs text-slate-500">
                        Tersedia: <strong>{{ maxQuantity }}</strong> unit
                    </span>
                </div>
                <p v-if="rentalForm.errors.jumlah_pinjam" class="text-xs text-red-600" role="alert">
                    {{ rentalForm.errors.jumlah_pinjam }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700">
                    Tanggal Sewa*
                </label>
                <input
                    v-model="rentalForm.tanggal_pinjam"
                    type="date"
                    required
                    :min="todayStr()"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                />
                <p v-if="rentalForm.errors.tanggal_pinjam" class="text-xs text-red-600" role="alert">
                    {{ rentalForm.errors.tanggal_pinjam }}
                </p>
            </div>

            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700">
                    Tanggal Kembali*
                </label>
                <input
                    v-model="rentalForm.tanggal_kembali"
                    type="date"
                    required
                    :min="rentalForm.tanggal_pinjam || todayStr()"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                />
                <p v-if="rentalForm.errors.tanggal_kembali" class="text-xs text-red-600" role="alert">
                    {{ rentalForm.errors.tanggal_kembali }}
                </p>
            </div>
        </div>

        <div class="space-y-1">
            <label class="block text-xs font-bold text-slate-700">
                Keperluan Penggunaan*
            </label>
            <textarea
                v-model="rentalForm.keperluan"
                rows="2"
                required
                maxlength="500"
                placeholder="Contoh: Kebutuhan proyektor dan sound system acara seminar"
                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
            />
            <p v-if="rentalForm.errors.keperluan" class="text-xs text-red-600" role="alert">
                {{ rentalForm.errors.keperluan }}
            </p>
        </div>

        <div
            v-if="rentalSubmitted"
            class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm space-y-2"
            role="status"
        >
            <div class="font-bold">✓ Pengajuan penyewaan tercatat di Panel Manset!</div>
            <p class="text-xs text-emerald-700">
                Pengajuanmu sudah masuk ke tim Manset HIMATIF. Lanjutkan konfirmasi ke WhatsApp Admin jika tab WhatsApp belum terbuka otomatis.
            </p>
            <div class="flex flex-wrap items-center gap-2 pt-1">
                <a
                    v-if="lastWhatsappUrl"
                    :href="lastWhatsappUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition"
                >
                    💬 Buka WhatsApp Admin →
                </a>
                <button
                    v-if="isRentable"
                    type="button"
                    @click="resetAfterRental"
                    class="inline-flex items-center px-3 py-1.5 rounded-lg border border-emerald-300 text-emerald-800 hover:bg-emerald-100 text-xs font-bold transition"
                >
                    Ajukan Lagi
                </button>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-xs text-slate-500">
                Pengambilan alat di <strong class="text-slate-800">Sekretariat HIMATIF</strong>
            </div>

            <button
                type="submit"
                :disabled="rentalForm.processing || rentalSubmitted || !isRentable"
                class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm shadow-md shadow-emerald-600/25 transition transform active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
            >
                <span>{{
                    props.item?.kondisi !== "baik"
                        ? "Alat Sedang Tidak Tersedia"
                        : maxQuantity < 1
                            ? "Stok Sedang Disewa / Habis"
                            : rentalSubmitted
                                ? "Pengajuan Terkirim"
                                : rentalForm.processing
                                    ? "Mengirim Pengajuan…"
                                    : "💬 Ajukan Sewa via WhatsApp"
                }}</span>
            </button>
        </div>
    </form>
</template>
