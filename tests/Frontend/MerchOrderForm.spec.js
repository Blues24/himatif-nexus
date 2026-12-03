import { mount } from "@vue/test-utils";
import { reactive } from "vue";
import { describe, expect, it, vi } from "vitest";
import MerchOrderForm from "@/Components/MerchOrderForm.vue";

const postSpy = vi.fn((_url, options) => {
    options?.onSuccess?.();
});
const openSpy = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: {
        name: "Link",
        props: ["href"],
        template: "<a :href='href'><slot /></a>",
    },
    usePage: () => ({
        props: {
            auth: {
                user: null,
            },
            danus: {
                whatsapp: "081234567890",
            },
        },
    }),
    useForm: (initial) =>
        reactive({
            ...initial,
            errors: {},
            processing: false,
            clearErrors: vi.fn(),
            post: postSpy,
        }),
}));

globalThis.route = (name) => `/${name}`;
window.open = openSpy;

describe("MerchOrderForm", () => {
    it("allows guest ordering without login and opens WhatsApp admin after saving", async () => {
        const wrapper = mount(MerchOrderForm, {
            props: {
                product: {
                    id: 10,
                    title: "Kaos HIMATIF",
                    price: 85000,
                    priceFormatted: "Rp 85.000",
                    stock: 5,
                },
            },
        });

        const inputs = wrapper.findAll("input");
        await inputs[0].setValue("Siti Aminah");
        await inputs[1].setValue("2305001 / TI-2B");
        await inputs[2].setValue("081299988877");
        await wrapper.find("textarea").setValue("Ukuran L");

        const buttons = wrapper.findAll("button");
        await buttons[1].trigger("click"); // + quantity -> 2

        expect(wrapper.text()).toContain("Rp 170.000");

        await wrapper.find("form").trigger("submit.prevent");

        expect(postSpy).toHaveBeenCalledWith(
            "/transaksi.store",
            expect.objectContaining({ preserveScroll: true }),
        );
        expect(openSpy).toHaveBeenCalledWith(
            expect.stringContaining("https://wa.me/6281234567890?text="),
            "_blank",
            "noopener,noreferrer",
        );
        expect(wrapper.text()).toContain("Pesanan tercatat di Panel Danus!");
    });
});
