export const humanize = (s?: string | null) => (s ? s.replace(/_/g, ' ').replace(/^\w/, (c) => c.toUpperCase()) : '');

export const fmtDate = (iso?: string | null, opts: Intl.DateTimeFormatOptions = { month: 'short', day: 'numeric' }) =>
    iso ? new Date(iso.length === 10 ? iso + 'T00:00:00' : iso).toLocaleDateString(undefined, opts) : '—';

export const fmtTime = (iso?: string | null) => (iso ? new Date(iso).toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' }) : '');

export const fmtDateTime = (iso?: string | null) => (iso ? `${fmtDate(iso)} · ${fmtTime(iso)}` : '—');

export const num = (n?: number | null) => (n === null || n === undefined ? '—' : Number.isInteger(n) ? String(n) : n.toFixed(1).replace(/\.0$/, ''));

export const unitLabel: Record<string, string> = {
    hours: 'h',
    videos: 'videos',
    photos: 'photos',
    posts: 'posts',
    stories: 'stories',
    calendars: 'calendars',
    other: '',
};

/** "6 / 8–10", "18.5 / 32", "64" for unlimited. */
export const targetText = (row: { used: number; min: number | null; max: number | null; unlimited: boolean }) => {
    if (row.unlimited) return num(row.used);
    const range = row.min !== null && row.max !== null && row.min !== row.max ? `${num(row.min)}–${num(row.max)}` : num(row.max ?? row.min);
    return `${num(row.used)} / ${range}`;
};

/** Convert ISO to value for <input type="datetime-local">. */
export const toLocalInput = (iso?: string | null) => {
    if (!iso) return '';
    const d = new Date(iso);
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
};

export const toTimeInput = (iso?: string | null) => (iso ? toLocalInput(iso).slice(11, 16) : '');

export const inputClass =
    'flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:opacity-50';
