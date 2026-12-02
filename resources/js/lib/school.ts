/**
 * Ubah data sekolah di sini agar tampil di header, footer, dan metadata.
 *
 * LOGO: taruh file logo di `public/images/logo-sekolah.png` (atau .svg/.webp),
 * lalu isi `logo` dengan '/images/logo-sekolah.png'.
 * Jika `logo` dibiarkan kosong (''), tampilan memakai ikon topi wisuda bawaan.
 */
export const SCHOOL = {
    name: 'SMK Ti Dwiguna',
    shortName: 'SMK Dwiguna',
    tagline: 'Galeri Kegiatan Sekolah',
    logo: '/images/logo sekolah.png',
    address: 'Jl. Raya Citayam, Gg. H. Dul No.100 Cipayung, Kota Depok',
    phone: '(021) 2276-2733',
    whatsapp: '+62 812-7066-7483',
    email: 'smk.dwiguna@gmail.com',
    instagram: '@smktidwiguna',
    hours: 'Senin – Jumat, 07.00 – 15.20 WIB',
    /**
     * Lokasi untuk peta. `mapsQuery` dipakai sebagai titik pencarian Google Maps
     * (tanpa perlu API key). Ganti dengan "lat,lng" bila ingin titik yang presisi.
     */
    mapsQuery:
        'SMK TI Dwiguna, Jl. Raya Citayam, Cipayung, Kota Depok, Jawa Barat',
    mapsZoom: 16,
};

export const MAPS_EMBED_URL = `https://www.google.com/maps?q=${encodeURIComponent(
    SCHOOL.mapsQuery,
)}&z=${SCHOOL.mapsZoom}&output=embed`;

export const MAPS_LINK_URL = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(
    SCHOOL.mapsQuery,
)}`;
