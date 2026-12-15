<script setup lang="ts">
import { computed, ref } from "vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import MerchOrderForm from "@/Components/MerchOrderForm.vue";
import { resolveStorageUrl } from "@/utils/storageUrl";

interface Product {
    produk_id: number;
    nama_produk: string;
    deskripsi_produk: string | null;
    harga_produk: number;
    harga_formatted?: string;
    stok_produk: number;
    gambar_produk: string | null;
}

const props = defineProps<{
    product: Product;
}>();

const page = usePage();
const canEditProducts = computed(() =>
    ["bph", "danus"].includes(page.props.auth?.user?.role_slug),
);

const imageBroken = ref(false);
const imageUrl = computed(() => resolveStorageUrl(props.product.gambar_produk));

const mappedProduct = computed(() => ({
    id: props.product.produk_id,
    title: props.product.nama_produk,
    price: Number(props.product.harga_produk),
    priceFormatted:
        props.product.harga_formatted ||
        `Rp ${Number(props.product.harga_produk).toLocaleString("id-ID")}`,
    stock: Number(props.product.stok_produk),
}));
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`${product.nama_produk} - Danus Shop HIMATIF`" />

        <div class="py-10 bg-slate-50 min-h-screen">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <Link
                    :href="route('produk.index')"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-[#F95700] mb-6 transition"
                >
                    ← Kembali ke daftar produk
                </Link>

                <div
                    class="bg-white rounded-3xl border border-slate-200/90 shadow-sm p-5 sm:p-8"
                >
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-6 lg:gap-8 items-start">
                        <!-- Image -->
                        <div class="md:col-span-5 md:sticky md:top-24">
                            <div
                                class="relative aspect-square w-full overflow-hidden rounded-2xl border border-slate-200/80 flex items-center justify-center"
                                :class="
                                    imageUrl && !imageBroken
                                        ? 'bg-slate-50 p-3 sm:p-4'
                                        : 'bg-gradient-to-br from-slate-800 to-slate-900'
                                "
                            >
                                <img
                                    v-if="imageUrl && !imageBroken"
                                    :src="imageUrl"
                                    :alt="product.nama_produk"
                                    class="max-h-full max-w-full w-auto h-auto object-contain rounded-xl"
                                    @error="imageBroken = true"
                                />
                                <div
                                    v-else
                                    class="flex flex-col items-center justify-center text-center p-6 text-slate-300"
                                >
                                    <span class="text-5xl mb-2">🛍️</span>
                                    <span class="text-xs font-black tracking-wider uppercase text-white">
                                        OFFICIAL MERCH
                                    </span>
                                    <span class="text-xs text-slate-400 mt-1">
                                        Danus HIMATIF
                                    </span>
                                </div>

                                <span
                                    class="absolute top-3 left-3 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider shadow-sm"
                                    :class="
                                        product.stok_produk > 0
                                            ? 'bg-emerald-600 text-white'
                                            : 'bg-red-600 text-white'
                                    "
                                >
                                    {{ product.stok_produk > 0 ? "Tersedia" : "Habis" }}
                                </span>
                            </div>
                        </div>

                        <!-- Details & Interactive Order -->
                        <div class="md:col-span-7 flex flex-col justify-between space-y-6">
                            <div class="space-y-4">
                                <div>
                                    <span class="text-xs font-black tracking-widest text-[#F95700] uppercase block">
                                        MERCHANDISE HIMATIF
                                    </span>
                                    <h1 class="text-2xl sm:text-3xl font-black text-slate-900 mt-1">
                                        {{ product.nama_produk }}
                                    </h1>
                                </div>

                                <p class="text-2xl sm:text-3xl font-black text-[#F95700]">
                                    {{
                                        product.harga_formatted ||
                                        `Rp ${Number(product.harga_produk).toLocaleString("id-ID")}`
                                    }}
                                </p>

                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-semibold text-slate-500">Stok tersedia:</span>
                                    <span
                                        class="px-2.5 py-1 rounded-full text-xs font-bold"
                                        :class="
                                            product.stok_produk < 5
                                                ? 'bg-red-100 text-red-800'
                                                : 'bg-emerald-100 text-emerald-800'
                                        "
                                    >
                                        {{ product.stok_produk }} pcs
                                    </span>
                                </div>

                                <div class="pt-2 border-t border-slate-100">
                                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">
                                        Deskripsi Produk
                                    </h2>
                                    <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                                        {{ product.deskripsi_produk || "Deskripsi belum tersedia." }}
                                    </p>
                                </div>
                            </div>

                            <!-- Interactive Checkout Controls -->
                            <div class="space-y-4 pt-4 border-t border-slate-200">
                                <h2 class="text-xs font-black uppercase tracking-wider text-slate-800">
                                    Form Pemesanan Merch
                                </h2>
                                <MerchOrderForm :product="mappedProduct" />

                                <div v-if="canEditProducts" class="pt-2">
                                    <Link
                                        :href="route('admin.penjualan.index', { edit: product.produk_id })"
                                        class="inline-flex items-center px-4 py-2.5 bg-amber-500 text-white font-bold text-xs sm:text-sm rounded-xl hover:bg-amber-600 transition"
                                    >
                                        Edit Produk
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
