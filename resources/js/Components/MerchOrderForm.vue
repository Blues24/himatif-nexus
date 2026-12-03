<script setup>
import { Link, useForm, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";

const props = defineProps({
    product: {
        type: Object,
        default: null,
    },
    products: {
        type: Array,
        default: () => [],
    },
    allowProductSelect: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(["submitted"]);

const page = usePage();
const authUser = computed(() => page.props.auth?.user || null);
const danusWhatsapp = computed(() => {
    const raw = String(page.props.danus?.whatsapp || "6283834587181").replace(/\D/g, "");
    if (raw.startsWith("0")) {
        return `62${raw.slice(1)}`;
    }

    return raw || "6283834587181";
});

const selectedId = ref(
    props.product?.id ?? props.products?.[0]?.id ?? null,
);

watch(
    () => props.product?.id,
    (newId) => {
        if (newId !== undefined && newId !== null) {
            selectedId.value = newId;
        }
    },
);

watch(
    () => props.products,
    (list) => {
        if (props.allowProductSelect && list?.length && !list.some((item) => item.id === selectedId.value)) {
            selectedId.value = list[0].id;
        }
    },
    { deep: true },
);

const activeProduct = computed(() => {
    if (props.product) {
        return props.product;
    }

    return props.products.find((item) => item.id === Number(selectedId.value)) || null;
});

const maxQuantity = computed(() => {
    const stock = Number(activeProduct.value?.stock ?? 0);
    return Math.min(99, Math.max(0, stock));
});

const orderForm = useForm({
    produk_id: activeProduct.value?.id ?? null,
    nama_pemesan: authUser.value?.nama || authUser.value?.name || "",
    nim_kelas: "",
    no_whatsapp: "",
    quantity: 1,
    catatan: "",
});

const orderSubmitted = ref(false);
const lastWhatsappUrl = ref("");

watch(
    () => activeProduct.value?.id,
    (newId) => {
        orderForm.produk_id = newId ?? null;
        orderForm.quantity = maxQuantity.value > 0 ? 1 : 0;
        orderSubmitted.value = false;
        lastWhatsappUrl.value = "";
        orderForm.clearErrors();
    },
    { immediate: true },
);

const totalPriceFormatted = computed(() => {
    const price = Number(activeProduct.value?.price ?? 0);
    const qty = Number(orderForm.quantity || 0);
    return `Rp ${(price * qty).toLocaleString("id-ID")}`;
});

const buildWhatsappUrl = () => {
    const lines = [
        "Halo Admin Danus HIMATIF, saya ingin memesan merchandise:",
        `• Produk: *${activeProduct.value?.title || "Merch HIMATIF"}*`,
        `• Jumlah: *${orderForm.quantity} pcs*`,
        `• Total Harga: *${totalPriceFormatted.value}*`,
        `• Nama Pemesan: *${orderForm.nama_pemesan}*`,
        `• NIM / Kelas: *${orderForm.nim_kelas}*`,
        `• No. WhatsApp: *${orderForm.no_whatsapp}*`,
    ];

    if (orderForm.catatan && orderForm.catatan.trim() !== "") {
        lines.push(`• Catatan: ${orderForm.catatan.trim()}`);
    }

    lines.push("", "Pesanan sudah tercatat di sistem Danus. Mohon info konfirmasi pembayarannya. Terima kasih!");

    return `https://wa.me/${danusWhatsapp.value}?text=${encodeURIComponent(lines.join("\n"))}`;
};

const decrementQuantity = () => {
    if (orderForm.quantity > 1) {
        orderForm.quantity -= 1;
    }
};

const incrementQuantity = () => {
    if (orderForm.quantity < maxQuantity.value) {
        orderForm.quantity += 1;
    }
};

const resetAfterOrder = () => {
    orderSubmitted.value = false;
    lastWhatsappUrl.value = "";
    orderForm.quantity = maxQuantity.value > 0 ? 1 : 0;
    orderForm.catatan = "";
    orderForm.clearErrors();
};

const submitOrder = () => {
    if (!activeProduct.value || maxQuantity.value < 1) {
        return;
    }

    const whatsappUrl = buildWhatsappUrl();
    orderForm.produk_id = activeProduct.value.id;
    orderForm.post(route("transaksi.store"), {
        preserveScroll: true,
        onSuccess: () => {
            orderSubmitted.value = true;
            lastWhatsappUrl.value = whatsappUrl;
            if (typeof window !== "undefined") {
                window.open(whatsappUrl, "_blank", "noopener,noreferrer");
            }
            emit("submitted", {
                produk_id: activeProduct.value?.id,
                quantity: orderForm.quantity,
                whatsappUrl,
            });
        },
    });
};
</script>

<template>
    <form @submit.prevent="submitOrder" class="space-y-4 text-left">
        <div v-if="allowProductSelect" class="space-y-1.5">
            <label for="merch-select" class="block text-xs font-bold text-slate-700">
                Pilih Produk Merch*
            </label>
            <select
                id="merch-select"
                v-model="selectedId"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 bg-white focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
            >
                <option v-if="products.length === 0" :value="null" disabled>
                    Belum ada produk tersedia
                </option>
                <option v-for="item in products" :key="item.id" :value="item.id">
                    {{ item.title }} — {{ item.priceFormatted }} (Stok: {{ item.stock }})
                </option>
            </select>
            <p v-if="orderForm.errors.produk_id" class="text-xs text-red-600" role="alert">
                {{ orderForm.errors.produk_id }}
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700">
                    Nama Pemesan*
                </label>
                <input
                    v-model="orderForm.nama_pemesan"
                    type="text"
                    required
                    maxlength="100"
                    placeholder="Nama lengkap kamu"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                />
                <p v-if="orderForm.errors.nama_pemesan" class="text-xs text-red-600" role="alert">
                    {{ orderForm.errors.nama_pemesan }}
                </p>
            </div>

            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700">
                    NIM / Kelas*
                </label>
                <input
                    v-model="orderForm.nim_kelas"
                    type="text"
                    required
                    maxlength="50"
                    placeholder="Contoh: 2305001 / TI-2B"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                />
                <p v-if="orderForm.errors.nim_kelas" class="text-xs text-red-600" role="alert">
                    {{ orderForm.errors.nim_kelas }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700">
                    No. WhatsApp Aktif*
                </label>
                <input
                    v-model="orderForm.no_whatsapp"
                    type="tel"
                    required
                    maxlength="25"
                    placeholder="Contoh: 081234567890"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
                />
                <p v-if="orderForm.errors.no_whatsapp" class="text-xs text-red-600" role="alert">
                    {{ orderForm.errors.no_whatsapp }}
                </p>
            </div>

            <div class="space-y-1">
                <label class="block text-xs font-bold text-slate-700">
                    Jumlah Pesanan*
                </label>
                <div class="flex items-center gap-3">
                    <div class="flex items-center border border-slate-200 rounded-xl bg-white overflow-hidden shadow-xs">
                        <button
                            type="button"
                            :disabled="orderForm.quantity <= 1 || maxQuantity < 1"
                            @click="decrementQuantity"
                            class="px-3.5 py-2 hover:bg-slate-100 text-slate-700 font-bold text-sm transition disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            −
                        </button>
                        <span class="px-4 py-2 text-xs sm:text-sm font-bold text-slate-900 border-x border-slate-100 min-w-[44px] text-center">
                            {{ orderForm.quantity }}
                        </span>
                        <button
                            type="button"
                            :disabled="orderForm.quantity >= maxQuantity || maxQuantity < 1"
                            @click="incrementQuantity"
                            class="px-3.5 py-2 hover:bg-slate-100 text-slate-700 font-bold text-sm transition disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            +
                        </button>
                    </div>
                    <span class="text-xs text-slate-500">
                        Stok: <strong>{{ activeProduct?.stock ?? 0 }}</strong> pcs
                    </span>
                </div>
                <p v-if="orderForm.errors.quantity" class="text-xs text-red-600" role="alert">
                    {{ orderForm.errors.quantity }}
                </p>
            </div>
        </div>

        <div class="space-y-1">
            <label class="block text-xs font-bold text-slate-700">
                Catatan / Ukuran (Opsional)
            </label>
            <textarea
                v-model="orderForm.catatan"
                rows="2"
                maxlength="500"
                placeholder="Contoh: Ukuran L, warna hitam, ambil di Sekre HIMATIF"
                class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20"
            />
            <p v-if="orderForm.errors.catatan" class="text-xs text-red-600" role="alert">
                {{ orderForm.errors.catatan }}
            </p>
        </div>

        <div
            v-if="orderSubmitted"
            class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm space-y-2"
            role="status"
        >
            <div class="font-bold">✓ Pesanan tercatat di Panel Danus!</div>
            <p class="text-xs text-emerald-700">
                Pesananmu sudah masuk ke tim Danus HIMATIF. Lanjutkan konfirmasi ke WhatsApp Admin jika tab WhatsApp belum terbuka otomatis.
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
                <Link
                    v-if="authUser"
                    :href="route('transaksi.index')"
                    class="inline-flex items-center px-3 py-1.5 rounded-lg border border-emerald-300 text-emerald-800 hover:bg-emerald-100 text-xs font-bold transition"
                >
                    Lihat Riwayat Pesanan
                </Link>
                <button
                    v-if="maxQuantity > 0"
                    type="button"
                    @click="resetAfterOrder"
                    class="inline-flex items-center px-3 py-1.5 rounded-lg border border-emerald-300 text-emerald-800 hover:bg-emerald-100 text-xs font-bold transition"
                >
                    Buat Pesanan Lagi
                </button>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <span class="text-[11px] text-slate-500 block">Total Pembayaran:</span>
                <span class="text-xl font-black text-[#F95700]">{{ totalPriceFormatted }}</span>
            </div>

            <button
                type="submit"
                :disabled="orderForm.processing || orderSubmitted || !activeProduct || maxQuantity < 1"
                class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm shadow-md shadow-emerald-600/25 transition transform active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
            >
                <span>{{
                    !activeProduct
                        ? "Pilih Produk"
                        : maxQuantity < 1
                            ? "Stok Habis"
                            : orderSubmitted
                                ? "Pesanan Terkirim"
                                : orderForm.processing
                                    ? "Mengirim Pesanan…"
                                    : "💬 Pesan Sekarang via WhatsApp"
                }}</span>
            </button>
        </div>
    </form>
</template>
