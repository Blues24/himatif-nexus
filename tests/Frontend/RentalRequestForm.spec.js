import { mount } from "@vue/test-utils";
import { reactive } from "vue";
import { describe, expect, it, vi } from "vitest";
import RentalRequestForm from "@/Components/RentalRequestForm.vue";

const postSpy = vi.fn((_url, options) => {
    options?.onSuccess?.();
});
const openSpy = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({
        props: {
            auth: {
                user: null,
            },
            manset: {
                whatsapp: "083834587181",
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

describe("RentalRequestForm", () => {
    it("allows guest rental submission without login and opens WhatsApp admin", async () => {
        const wrapper = mount(RentalRequestForm, {
            props: {
                item: {
                    id: 3,
                    code: "INV-003",
                    nama: "Proyektor Epson",
                    stok: 4,
                    kondisi: "baik",
                },
            },
        });

        const inputs = wrapper.findAll("input");
        await inputs[0].setValue("Ahmad Fauzi");
        await inputs[1].setValue("2305001 / Panitia Seminar");
        await inputs[2].setValue("081234567890");
        await wrapper.find("textarea").setValue("Acara seminar AI");

        const buttons = wrapper.findAll("button");
        await buttons[1].trigger("click"); // +1 -> 2 unit

        await wrapper.find("form").trigger("submit.prevent");

        expect(postSpy).toHaveBeenCalledWith(
            "/penyewaan.store",
            expect.objectContaining({ preserveScroll: true }),
        );
        expect(openSpy).toHaveBeenCalledWith(
            expect.stringContaining("https://wa.me/6283834587181?text="),
            "_blank",
            "noopener,noreferrer",
        );
        expect(wrapper.text()).toContain("Pengajuan penyewaan tercatat di Panel Manset!");
    });
});
