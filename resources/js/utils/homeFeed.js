import { stripRichText } from "./formatifContent";
import { resolveStorageUrl } from "./storageUrl";

const KEGIATAN_STATUS_META = {
    rencana: {
        label: "Akan Datang",
        badgeClass: "bg-[#F95700] text-white font-bold",
    },
    berjalan: {
        label: "Berlangsung",
        badgeClass: "bg-emerald-600 text-white font-bold",
    },
    selesai: {
        label: "Selesai Terlaksana",
        badgeClass: "bg-white/95 text-slate-800 font-bold",
    },
};

function formatDate(date) {
    if (!date) {
        return "Tanggal belum ditentukan";
    }

    const isoDate = String(date).slice(0, 10);
    const parsed = new Date(`${isoDate}T00:00:00`);
    if (Number.isNaN(parsed.getTime())) {
        return "Tanggal belum ditentukan";
    }

    return parsed.toLocaleDateString("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
    });
}

function summarize(text, fallback) {
    const clean = stripRichText(text);
    if (!clean) {
        return fallback;
    }

    return clean.length > 140 ? `${clean.slice(0, 140)}...` : clean;
}

/**
 * Normalize a Kegiatan record for the home activity feed.
 *
 * @param {object} item
 * @returns {object}
 */
export function normalizeKegiatanCard(item) {
    const meta = KEGIATAN_STATUS_META[item?.status_kegiatan] || {
        label: item?.status_kegiatan || "Agenda",
        badgeClass: "bg-white/95 text-slate-800 font-bold",
    };

    return {
        key: `kegiatan-${item.kegiatan_id}`,
        id: item.kegiatan_id,
        type: "kegiatan",
        typeLabel: "Kegiatan",
        badgeText: meta.label,
        badgeClass: meta.badgeClass,
        date: formatDate(item.tanggal_pelaksanaan),
        meta: "Agenda HIMATIF",
        title: item.nama_kegiatan,
        desc: summarize(
            item.deskripsi_kegiatan,
            "Informasi detail agenda kegiatan HIMATIF POLINDRA.",
        ),
        image: resolveStorageUrl(item.gambar_kegiatan),
        placeholderIcon: item.status_kegiatan === "selesai" ? "🎓" : "📅",
        placeholderLabel:
            item.status_kegiatan === "selesai"
                ? "DOKUMENTASI ARSIP"
                : "AGENDA KEGIATAN",
        placeholderSub: meta.label,
        footerLabel: meta.label,
    };
}

/**
 * Normalize a published Formatif article for the home activity feed.
 *
 * @param {object} item
 * @returns {object}
 */
export function normalizeInformasiCard(item) {
    const category = item?.kategori || "Formatif";
    const plainText = stripRichText(item?.text_konten);

    return {
        key: `informasi-${item.formatif_id}`,
        id: item.formatif_id,
        type: "informasi",
        typeLabel: "Informasi",
        badgeText: category,
        badgeClass: "bg-white/95 text-slate-800 font-bold",
        date: formatDate(item.created_at),
        meta: item.user?.nama || "Divisi Infokom",
        title: item.judul,
        desc: summarize(plainText, "Baca artikel informasi selengkapnya."),
        image: resolveStorageUrl(item.thumbnail_path),
        placeholderIcon: "📰",
        placeholderLabel: "DOKUMENTASI WARTA",
        placeholderSub: category,
        footerLabel: "Baca Informasi",
    };
}

/**
 * Build up to `limit` cards for the home "Program Kerja & Informasi Terkini" section.
 * Interleaves Kegiatan and Informasi on 'semua' so both pages are represented when available.
 *
 * @param {Array<object>} latestKegiatans
 * @param {Array<object>} latestArticles
 * @param {'semua' | 'kegiatan' | 'informasi'} filter
 * @param {number} limit
 * @returns {Array<object>}
 */
const toSortDateKey = (value) => {
    if (!value) {
        return "";
    }
    return String(value).trim().slice(0, 10);
};

export function comparePublicKegiatan(a, b) {
    const aDone = a?.status_kegiatan === "selesai";
    const bDone = b?.status_kegiatan === "selesai";

    if (aDone !== bDone) {
        return aDone ? 1 : -1;
    }

    const dateA = toSortDateKey(a?.tanggal_pelaksanaan);
    const dateB = toSortDateKey(b?.tanggal_pelaksanaan);

    if (dateA && dateB && dateA !== dateB) {
        return aDone ? dateB.localeCompare(dateA) : dateA.localeCompare(dateB);
    }

    return 0;
}

export function buildHomeActivities(
    latestKegiatans = [],
    latestArticles = [],
    filter = "semua",
    limit = 4,
) {
    const kegiatans = [...(latestKegiatans || [])]
        .sort(comparePublicKegiatan)
        .map(normalizeKegiatanCard);
    const articles = (latestArticles || []).map(normalizeInformasiCard);

    if (filter === "kegiatan") {
        return kegiatans.slice(0, limit);
    }

    if (filter === "informasi") {
        return articles.slice(0, limit);
    }

    const mixed = [];
    const maxLen = Math.max(kegiatans.length, articles.length);

    for (let i = 0; i < maxLen && mixed.length < limit; i += 1) {
        if (kegiatans[i] && mixed.length < limit) {
            mixed.push(kegiatans[i]);
        }
        if (articles[i] && mixed.length < limit) {
            mixed.push(articles[i]);
        }
    }

    return mixed;
}
