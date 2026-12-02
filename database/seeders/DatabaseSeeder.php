<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Like;
use App\Models\Photo;
use App\Models\User;
use App\Support\ImageOptimizer;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Isi database dengan data contoh agar galeri langsung terlihat.
     */
    public function run(): void
    {
        $this->seedAdmin();
        $categories = $this->seedCategories();

        if (Photo::query()->exists()) {
            return;
        }

        $this->seedPhotos($categories);
    }

    private function seedAdmin(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@sekolah.test'],
            [
                'name' => 'Admin Galeri Sekolah',
                'password' => Hash::make('password'),
                'is_admin' => true,
                'email_verified_at' => now(),
            ],
        );
    }

    /**
     * @return array<string, Category>
     */
    private function seedCategories(): array
    {
        $names = ['Upacara', 'Olahraga', 'Wisuda', 'Study Tour', 'Ekstrakurikuler'];
        $categories = [];

        foreach ($names as $name) {
            $categories[$name] = Category::query()->firstOrCreate(
                ['name' => $name],
                ['slug' => Category::makeUniqueSlug($name)],
            );
        }

        return $categories;
    }

    /**
     * @param  array<string, Category>  $categories
     */
    private function seedPhotos(array $categories): void
    {
        $optimizer = app(ImageOptimizer::class);

        $samples = [
            [
                'file' => 'upacara.jpg',
                'title' => 'Upacara Bendera Hari Senin',
                'description' => 'Seluruh siswa dan guru mengikuti upacara bendera dengan khidmat. Petugas pengibar bendera dari kelas XI bertugas dengan penuh tanggung jawab, diiringi lagu Indonesia Raya dan doa bersama.',
                'category' => 'Upacara',
                'event_date' => '2026-11-02',
                'likes' => 28,
                'comments' => [
                    ['Rina', 'Khidmat sekali upacaranya. Bangga jadi warga sekolah ini!'],
                    ['Fajar', 'Petugas pengibar bendera keren, barisan juga rapi.'],
                ],
            ],
            [
                'file' => 'olahraga.jpg',
                'title' => 'Final Futsal Antar Kelas',
                'description' => 'Pertandingan final futsal antar kelas berlangsung seru. Kelas XI IPA 2 keluar sebagai juara setelah drama adu penalti, disaksikan seluruh siswa yang bersorak dari tribun.',
                'category' => 'Olahraga',
                'event_date' => '2026-10-17',
                'likes' => 42,
                'comments' => [
                    ['Dimas', 'Pertandingannya seru banget, sampai adu penalti!'],
                    ['Salsa', 'Kiper kelas XI IPA 2 luar biasa. Selamat juara!'],
                ],
            ],
            [
                'file' => 'wisuda.jpg',
                'title' => 'Wisuda Angkatan XXIV',
                'description' => 'Momen penuh haru saat siswa kelas XII menerima sertifikat kelulusan. Orang tua dan guru turut hadir merayakan perjalanan tiga tahun yang penuh kenangan.',
                'category' => 'Wisuda',
                'event_date' => '2026-06-14',
                'likes' => 56,
                'comments' => [
                    ['Bu Ani', 'Selamat untuk semua lulusan. Semoga sukses di jenjang berikutnya!'],
                    ['Naufal', 'Sedih sekaligus bangga. Sampai jumpa di alumni!'],
                    ['Citra', 'Terima kasih semua guru. Momen wisuda yang tak terlupakan.'],
                ],
            ],
            [
                'file' => 'study-tour.jpg',
                'title' => 'Study Tour ke Museum Sejarah',
                'description' => 'Siswa kelas X belajar langsung tentang sejarah nusantara di museum. Selain melihat koleksi artefak, siswa juga mengikuti kuis interaktif yang dipandu edukator museum.',
                'category' => 'Study Tour',
                'event_date' => '2026-09-05',
                'likes' => 19,
                'comments' => [
                    ['Pak Budi', 'Belajar di luar kelas memang selalu menyenangkan.'],
                    ['Alya', 'Museumnya seru, kuisnya bikin tambah paham sejarah.'],
                ],
            ],
            [
                'file' => 'ekstrakurikuler-band.jpg',
                'title' => 'Latihan Band untuk Pentas Seni',
                'description' => 'Tim band sekolah berlatih intensif menjelang pentas seni akhir semester. Lagu-lagu populer diaransemen ulang oleh siswa sendiri, dipadukan dengan penampilan vokal anggota baru.',
                'category' => 'Ekstrakurikuler',
                'event_date' => '2026-11-20',
                'likes' => 33,
                'comments' => [
                    ['Yoga', 'Aransemennya keren! Nggak sabar lihat pentasnya.'],
                    ['Maya', 'Semangat latihan, tim band! Pasti tampil memukau.'],
                ],
            ],
            [
                'file' => 'ekstrakurikuler-tari.jpg',
                'title' => 'Latihan Tari Tradisional',
                'description' => 'Anggota ekstrakurikuler tari berlatih gerakan klasik Sunda untuk tampil di acara perpisahan. Dibimbing langsung oleh pelatih profesional, mereka melatih kekompakan dan ekspresi.',
                'category' => 'Ekstrakurikuler',
                'event_date' => '2026-11-22',
                'likes' => 25,
                'comments' => [
                    ['Ibu Sari', 'Gerakannya lembut dan kompak. Bangga melihat kalian!'],
                    ['Bella', 'Kostumnya cantik, penampilannya pasti memukau.'],
                ],
            ],
        ];

        foreach ($samples as $sample) {
            $imagePath = $optimizer->storeFromPath(
                database_path('seeders/assets/'.$sample['file']),
            );

            $photo = Photo::query()->create([
                'title' => $sample['title'],
                'description' => $sample['description'],
                'image_path' => $imagePath,
                'category_id' => $categories[$sample['category']]->id,
                'event_date' => $sample['event_date'],
            ]);

            for ($i = 0; $i < $sample['likes']; $i++) {
                Like::query()->create([
                    'photo_id' => $photo->id,
                    'visitor_id' => (string) Str::uuid(),
                ]);
            }

            foreach ($sample['comments'] as [$name, $content]) {
                Comment::query()->create([
                    'photo_id' => $photo->id,
                    'name' => $name,
                    'content' => $content,
                ]);
            }
        }
    }
}
