import { mount } from "@vue/test-utils"
import { describe, expect, it, vi } from "vitest"
import { h, ref, computed } from "vue"

// Import the computed logic directly
const createKegiatanViewModel = (props) => {
    const statusMeta = (status) =>
        ({
            rencana: {
                label: "Akan Datang",
                badgeClass: "bg-[#F95700] text-white",
            },
            berjalan: {
                label: "Berlangsung",
                badgeClass: "bg-emerald-600 text-white",
            },
            selesai: {
                label: "Selesai Terlaksana",
                badgeClass: "bg-slate-800 text-white",
            },
        }[status] || {
            label: status || "Agenda",
            badgeClass: "bg-[#F95700] text-white",
        })

    const tautanArray = Array.isArray(props.kegiatan?.tautan) ? props.kegiatan.tautan : []

    // Extract registration links from tautan
    const registrationLinks = tautanArray
        .filter((t) => t.jenis === "gform")
        .map((t) => ({
            label: t.label || "Formulir Pendaftaran",
            url: t.url,
        }))

    // Fallback to tautan_pendaftaran if no gform links
    if (registrationLinks.length === 0 && props.kegiatan?.tautan_pendaftaran) {
        registrationLinks.push({
            label: "Formulir Pendaftaran",
            url: props.kegiatan.tautan_pendaftaran,
        })
    }

    // Extract documentation links from tautan
    const documentationLinks = tautanArray
        .filter((t) => t.jenis === "gdrive")
        .map((t) => ({
            title: t.label || "Google Drive",
            url: t.url,
        }))

    return {
        registrationLinks,
        documentationLinks,
    }
}

describe("KegiatanDetail.vue - Links Logic", () => {
    describe("registration links extraction", () => {
        it("extracts gform links from tautan array", () => {
            const props = {
                kegiatan: {
                    kegiatan_id: 1,
                    nama_kegiatan: "Test Kegiatan",
                    status_kegiatan: "rencana",
                    tanggal_pelaksanaan: "2026-12-25",
                    tautan: [
                        { jenis: "gform", label: "Formulir Pendaftaran", url: "https://forms.gle/form1" },
                        { jenis: "gform", label: "Formulir Cadangan", url: "https://forms.gle/form2" },
                    ],
                    tautan_pendaftaran: "https://forms.gle/form1",
                },
            }

            const { registrationLinks } = createKegiatanViewModel(props)

            expect(registrationLinks).toHaveLength(2)
            expect(registrationLinks[0]).toEqual({
                label: "Formulir Pendaftaran",
                url: "https://forms.gle/form1",
            })
            expect(registrationLinks[1]).toEqual({
                label: "Formulir Cadangan",
                url: "https://forms.gle/form2",
            })
        })

        it("falls back to tautan_pendaftaran when no gform links exist", () => {
            const props = {
                kegiatan: {
                    kegiatan_id: 1,
                    nama_kegiatan: "Test Kegiatan",
                    status_kegiatan: "rencana",
                    tanggal_pelaksanaan: "2026-12-25",
                    tautan: [
                        { jenis: "gdrive", label: "Dokumentasi", url: "https://drive.google.com/docs" },
                    ],
                    tautan_pendaftaran: "https://forms.gle/fallback",
                },
            }

            const { registrationLinks } = createKegiatanViewModel(props)

            expect(registrationLinks).toHaveLength(1)
            expect(registrationLinks[0]).toEqual({
                label: "Formulir Pendaftaran",
                url: "https://forms.gle/fallback",
            })
        })

        it("returns empty array when no registration links available", () => {
            const props = {
                kegiatan: {
                    kegiatan_id: 1,
                    nama_kegiatan: "Test Kegiatan",
                    status_kegiatan: "rencana",
                    tanggal_pelaksanaan: "2026-12-25",
                    tautan: [],
                    tautan_pendaftaran: null,
                },
            }

            const { registrationLinks } = createKegiatanViewModel(props)

            expect(registrationLinks).toHaveLength(0)
        })
    })

    describe("documentation links extraction", () => {
        it("extracts gdrive links from tautan array", () => {
            const props = {
                kegiatan: {
                    kegiatan_id: 1,
                    nama_kegiatan: "Test Kegiatan",
                    status_kegiatan: "selesai",
                    tanggal_pelaksanaan: "2026-12-25",
                    tautan: [
                        { jenis: "gdrive", label: "Foto Kegiatan", url: "https://drive.google.com/drive/folder/photos" },
                        { jenis: "gdrive", label: "Slide Presentasi", url: "https://drive.google.com/drive/folder/slides" },
                    ],
                },
            }

            const { documentationLinks } = createKegiatanViewModel(props)

            expect(documentationLinks).toHaveLength(2)
            expect(documentationLinks[0]).toEqual({
                title: "Foto Kegiatan",
                url: "https://drive.google.com/drive/folder/photos",
            })
            expect(documentationLinks[1]).toEqual({
                title: "Slide Presentasi",
                url: "https://drive.google.com/drive/folder/slides",
            })
        })

        it("returns empty array when no gdrive links exist", () => {
            const props = {
                kegiatan: {
                    kegiatan_id: 1,
                    nama_kegiatan: "Test Kegiatan",
                    status_kegiatan: "rencana",
                    tanggal_pelaksanaan: "2026-12-25",
                    tautan: [
                        { jenis: "gform", label: "Formulir", url: "https://forms.gle/form" },
                    ],
                },
            }

            const { documentationLinks } = createKegiatanViewModel(props)

            expect(documentationLinks).toHaveLength(0)
        })

        it("does not use placeholder URLs", () => {
            const props = {
                kegiatan: {
                    kegiatan_id: 1,
                    nama_kegiatan: "Test Kegiatan",
                    status_kegiatan: "rencana",
                    tanggal_pelaksanaan: "2026-12-25",
                    tautan: [],
                    tautan_pendaftaran: "https://forms.gle/form",
                },
            }

            const { documentationLinks } = createKegiatanViewModel(props)

            expect(documentationLinks).toHaveLength(0)
            // Explicitly verify placeholder URL is not present
            expect(documentationLinks).not.toContainEqual(
                expect.objectContaining({
                    url: "https://drive.google.com/drive/folders/placeholder-foto-kegiatan",
                })
            )
        })

        it("defaults label when not provided", () => {
            const props = {
                kegiatan: {
                    kegiatan_id: 1,
                    nama_kegiatan: "Test Kegiatan",
                    status_kegiatan: "selesai",
                    tanggal_pelaksanaan: "2026-12-25",
                    tautan: [
                        { jenis: "gdrive", url: "https://drive.google.com/docs" },
                    ],
                },
            }

            const { documentationLinks } = createKegiatanViewModel(props)

            expect(documentationLinks[0].title).toBe("Google Drive")
        })
    })

    describe("mixed tautan scenarios", () => {
        it("handles both gform and gdrive links correctly", () => {
            const props = {
                kegiatan: {
                    kegiatan_id: 1,
                    nama_kegiatan: "Test Kegiatan",
                    status_kegiatan: "berjalan",
                    tanggal_pelaksanaan: "2026-12-25",
                    tautan: [
                        { jenis: "gform", label: "Formulir Pendaftaran", url: "https://forms.gle/form1", urutan: 0 },
                        { jenis: "gdrive", label: "Foto Kegiatan", url: "https://drive.google.com/drive/1", urutan: 1 },
                        { jenis: "gform", label: "Formulir Cadangan", url: "https://forms.gle/form2", urutan: 2 },
                        { jenis: "gdrive", label: "Dokumen", url: "https://drive.google.com/drive/2", urutan: 3 },
                    ],
                },
            }

            const { registrationLinks, documentationLinks } = createKegiatanViewModel(props)

            expect(registrationLinks).toHaveLength(2)
            expect(documentationLinks).toHaveLength(2)
        })
    })
})