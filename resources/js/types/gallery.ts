export type GalleryPhoto = {
    id: number;
    title: string;
    description: string | null;
    image_url: string;
    thumb_url: string;
    event_date: string | null;
    category_id: number | null;
    category_name: string | null;
    likes_count: number;
    comments_count: number;
};

export type GalleryCategory = {
    id: number;
    name: string;
    slug: string;
    photos_count?: number;
};

export type GalleryStats = {
    photos: number;
    categories: number;
    likes: number;
    comments: number;
};

export type PhotoComment = {
    id: number;
    name: string;
    content: string;
    created_at: string | null;
};

export type AdminPhoto = GalleryPhoto;

export type AdminComment = {
    id: number;
    name: string;
    content: string;
    created_at: string | null;
    photo_id: number;
    photo_title: string | null;
};
