const VISITOR_KEY = 'galeri:visitor-id';
const LIKES_KEY = 'galeri:liked-photos';

const memory = new Map<string, string>();

function read(key: string): string | null {
    try {
        return window.localStorage.getItem(key);
    } catch {
        return memory.get(key) ?? null;
    }
}

function write(key: string, value: string): void {
    try {
        window.localStorage.setItem(key, value);
    } catch {
        memory.set(key, value);
    }
}

/**
 * ID acak per browser sebagai pengganti fingerprint sederhana.
 */
export function getVisitorId(): string {
    let id = read(VISITOR_KEY);

    if (!id) {
        id = createUuid();
        write(VISITOR_KEY, id);
    }

    return id;
}

function createUuid(): string {
    if (typeof crypto !== 'undefined' && 'randomUUID' in crypto) {
        return crypto.randomUUID();
    }

    // Fallback untuk browser lama: tetap berbentuk UUID v4.
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (char) => {
        const random = (Math.random() * 16) | 0;
        const value = char === 'x' ? random : (random & 0x3) | 0x8;

        return value.toString(16);
    });
}

export function getLikedPhotoIds(): number[] {
    const raw = read(LIKES_KEY);

    if (!raw) {
        return [];
    }

    try {
        const parsed: unknown = JSON.parse(raw);

        return Array.isArray(parsed)
            ? parsed.filter((id): id is number => typeof id === 'number')
            : [];
    } catch {
        return [];
    }
}

export function setPhotoLiked(photoId: number, liked: boolean): void {
    const ids = new Set(getLikedPhotoIds());

    if (liked) {
        ids.add(photoId);
    } else {
        ids.delete(photoId);
    }

    write(LIKES_KEY, JSON.stringify([...ids]));
}
