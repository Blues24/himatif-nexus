import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import RichTextEditor from "@/Components/Admin/RichTextEditor.vue";

describe("RichTextEditor", () => {
    it("renders alignment buttons and triggers execCommand for left, center, right, and justify", async () => {
        const execCommandSpy = vi.fn(() => true);
        document.execCommand = execCommandSpy;

        const wrapper = mount(RichTextEditor, {
            props: {
                id: "isi-artikel",
                label: "Isi artikel",
                modelValue: "<p>Contoh paragraf</p>",
            },
        });

        const commands = [
            { label: "Rata kiri", command: "justifyLeft" },
            { label: "Rata tengah", command: "justifyCenter" },
            { label: "Rata kanan", command: "justifyRight" },
            { label: "Rata kanan kiri (Justify)", command: "justifyFull" },
        ];

        for (const item of commands) {
            const button = wrapper.find(`button[aria-label="${item.label}"]`);
            expect(button.exists()).toBe(true);

            await button.trigger("mousedown");

            expect(execCommandSpy).toHaveBeenCalledWith(item.command, false, null);
            expect(button.attributes("aria-pressed")).toBe("true");
        }
    });
});
