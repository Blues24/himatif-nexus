<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link } from "@inertiajs/vue3";

defineProps({
    transactions: {
        type: Array,
        default: () => [],
    },
});

const formatRupiah = (amount) =>
    `Rp ${Number(amount || 0).toLocaleString("id-ID")}`;

const formatDate = (value) => {
    if (!value) return "—";
    return new Date(value).toLocaleDateString("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
};

const statusInfo = (status) => {
    if (status === "selesai") {
        return {
            label: "Sudah diambil",
            classes: "bg-emerald-100 text-emerald-800",
        };
    }

    return {
        label: "Menunggu konfirmasi",
        classes: "bg-amber-100 text-amber-800",
    };
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Riwayat Pesanan Merch - HIMATIF" />

        <div class="min-h-screen bg-slate-50 py-10">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <span class="text-xs font-black tracking-widest text-[#F95700] uppercase block">
                            DANUS SHOP HIMATIF
                        </span>
                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 mt-1">
                            Riwayat Pesanan Merch
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1">
                            Pantau status pesanan merchandise dan pengambilan di sekretariat HIMATIF.
                        </p>
                    </div>

                    <Link
                        :href="route('produk.index')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#F95700] hover:bg-orange-600 text-white text-xs sm:text-sm font-bold shadow-sm transition"
                    >
                        ← Kembali ke Katalog Merch
                    </Link>
                </div>

                <div v-if="transactions.length > 0" class="space-y-4">
                    <div
                        v-for="order in transactions"
                        :key="order.transaksi_id"
                        class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-5 sm:p-6 space-y-4"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-3">
                            <div>
                                <div class="text-xs font-mono text-slate-500">
                                    ORD-{{ String(order.transaksi_id).padStart(6, "0") }} · {{ formatDate(order.created_at) }}
                                </div>
                                <div class="text-sm font-bold text-slate-900 mt-1">
                                    {{ order.nama_pemesan || order.user?.nama || "Pemesan" }}
                                    <span v-if="order.nim_kelas" class="text-xs font-medium text-slate-500">
                                        ({{ order.nim_kelas }})
                                    </span>
                                </div>
                                <div v-if="order.no_whatsapp" class="text-xs text-slate-500 mt-0.5">
                                    WhatsApp: {{ order.no_whatsapp }}
                                </div>
                            </div>

                            <span
                                class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold"
                                :class="statusInfo(order.status_transaksi).classes"
                            >
                                {{ statusInfo(order.status_transaksi).label }}
                            </span>
                        </div>

                        <div class="space-y-2">
                            <div
                                v-for="item in order.produk || []"
                                :key="item.produk_id"
                                class="flex items-center justify-between text-xs sm:text-sm text-slate-700"
                            >
                                <span>
                                    <strong class="text-slate-900">{{ item.nama_produk }}</strong>
                                    × {{ item.pivot?.quantity || 1 }} pcs
                                </span>
                                <span class="font-semibold text-slate-900">
                                    {{ formatRupiah((item.pivot?.harga_satuan || item.harga_produk) * (item.pivot?.quantity || 1)) }}
                                </span>
                            </div>
                        </div>

                        <div v-if="order.catatan" class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 text-xs text-slate-600">
                            <strong class="text-slate-800">Catatan:</strong> {{ order.catatan }}
                        </div>

                        <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-500">Total Pembayaran</span>
                            <span class="text-base sm:text-lg font-black text-[#F95700]">
                                {{ formatRupiah(order.total_bayar) }}
                            </span>
                        </div>
                    </div>
                </div>

                <div
                    v-else
                    class="bg-white rounded-3xl border border-slate-200/80 p-10 text-center space-y-3"
                >
                    <div class="text-4xl">🛍️</div>
                    <h2 class="text-lg font-bold text-slate-900">Belum ada pesanan merch</h2>
                    <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto">
                        Pilih merchandise resmi HIMATIF di katalog untuk membuat pesanan pertama kamu.
                    </p>
                    <Link
                        :href="route('produk.index')"
                        class="inline-flex items-center px-5 py-2.5 rounded-xl bg-[#F95700] hover:bg-orange-600 text-white text-xs font-bold transition"
                    >
                        Jelajahi Katalog Merch
                    </Link>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
