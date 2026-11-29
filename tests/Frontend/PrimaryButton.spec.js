import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import PrimaryButton from "@/Components/PrimaryButton.vue";

describe("PrimaryButton", () => {
    it("renders slot content inside a button element", () => {
        const wrapper = mount(PrimaryButton, {
            slots: {
                default: "Simpan",
            },
        });

        expect(wrapper.find("button").exists()).toBe(true);
        expect(wrapper.text()).toBe("Simpan");
    });
});
