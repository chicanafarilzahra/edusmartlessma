<?php

namespace Database\Seeders;

use App\Models\Material;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class MateriSeeder extends Seeder
{
    public function run(): void
    {
        $subjects = [
            ['name' => 'Matematika', 'slug' => 'matematika', 'icon' => 'calculator'],
            ['name' => 'Fisika', 'slug' => 'fisika', 'icon' => 'atom'],
            ['name' => 'Kimia', 'slug' => 'kimia', 'icon' => 'flask'],
            ['name' => 'Biologi', 'slug' => 'biologi', 'icon' => 'dna'],
            ['name' => 'Bahasa Indonesia', 'slug' => 'bahasa-indonesia', 'icon' => 'book'],
            ['name' => 'Bahasa Inggris', 'slug' => 'bahasa-inggris', 'icon' => 'globe'],
        ];

        foreach ($subjects as $subjectData) {
            $subject = Subject::create($subjectData);

            $pptSem1Path = 'materi/ppt/' . $subject->slug . '-bab-1.pdf';

            $materials = [
                [
                    'title' => 'Bahasa Indonesia Kelas XI Semester 1',
                    'description' => 'Pengenalan konsep dasar.',
                    'type' => 'ppt',
                    'semester' => 1,
                    'file_path' => $pptSem1Path,
                ],
                [
                    'title' => 'Rangkuman Inti Bab 1',
                    'description' => 'Ringkasan poin-poin penting.',
                    'type' => 'rangkuman',
                    'semester' => 1,
                    'file_path' => 'materi/rangkuman/' . $subject->slug . '-bab-1.pdf',
                ],
                [
                    'title' => 'Video Pembelajaran Bab 1',
                    'description' => 'Video penjelasan lengkap.',
                    'type' => 'video',
                    'semester' => 1,
                    'youtube_link' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                ],
                [
                    'title' => 'PPT Ringkas Bab 2',
                    'description' => 'Materi lanjutan semester 2.',
                    'type' => 'ppt',
                    'semester' => 2,
                    'file_path' => 'materi/ppt/' . $subject->slug . '-bab-2.pdf',
                ],
                [
                    'title' => 'Rangkuman Inti Bab 2',
                    'description' => 'Ringkasan bab lanjutan.',
                    'type' => 'rangkuman',
                    'semester' => 2,
                    'file_path' => 'materi/rangkuman/' . $subject->slug . '-bab-2.pdf',
                ],
                [
                    'title' => 'Video Pembelajaran Bab 2',
                    'description' => 'Pembahasan materi lanjutan.',
                    'type' => 'video',
                    'semester' => 2,
                    'youtube_link' => 'https://www.youtube.com/watch?v=ysz5S6PUM-U',
                ],
            ];

            foreach ($materials as $material) {
                Material::create(array_merge($material, [
                    'subject_id' => $subject->id,
                ]));
            }
        }
    }
}
