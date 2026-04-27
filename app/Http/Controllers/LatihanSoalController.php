<?php

namespace App\Http\Controllers;

use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;

class LatihanSoalController extends Controller
{
    public function show(Request $request)
    {
        $mapel = trim((string) $request->query('mapel', ''));
        $semester = (int) $request->query('semester');
        $tingkat = $this->resolveStudentTingkat($request);
        $subject = $this->resolveSubjectFromMapel($mapel);

        $questionQuery = QuizQuestion::with('subject')
            ->where('is_active', true);

        if ($mapel !== '') {
            if ($subject) {
                $questionQuery->where('subject_id', $subject->id);
            } else {
                $questionQuery->whereRaw('1 = 0');
            }
        }

        if (in_array($semester, [1, 2], true)) {
            $questionQuery->where('semester', $semester);
        }

        if ($tingkat) {
            $questionQuery->where('tingkat', $tingkat);
        }

        $questions = $questionQuery
            ->inRandomOrder()
            ->take(15)
            ->get();

        if ($questions->isEmpty() && !($mapel !== '' && !$subject)) {
            $fallbackQuery = QuizQuestion::with('subject')
                ->where('is_active', true);

            if ($subject) {
                $fallbackQuery->where('subject_id', $subject->id);
            }

            if ($tingkat) {
                $fallbackQuery->where('tingkat', $tingkat);
            }

            $questions = $fallbackQuery
                ->inRandomOrder()
                ->take(15)
                ->get();
        }

        $questions = $questions
            ->map(function (QuizQuestion $question) {
                return [
                    'id' => $question->id,
                    'question' => $question->question,
                    'options' => $question->options ?? [],
                    'answer' => $question->answer_index,
                    'explanation' => $question->explanation,
                    'subject' => $question->subject?->name,
                    'tingkat' => $question->tingkat,
                ];
            })
            ->values();

        return view('latihan_soal', [
            'questions' => $questions,
        ]);
    }

    private function resolveSubjectFromMapel(string $mapel): ?Subject
    {
        if ($mapel === '') {
            return null;
        }

        return Subject::query()
            ->where('slug', Str::slug($mapel))
            ->orWhereRaw('LOWER(name) = ?', [strtolower($mapel)])
            ->first();
    }

    private function resolveStudentTingkat(Request $request): ?string
    {
        $requestedTingkat = trim((string) $request->query('tingkat', ''));
        if (in_array($requestedTingkat, ['10', '11', '12'], true)) {
            return $requestedTingkat;
        }

        $user = Auth::user();
        if (!$user) {
            return null;
        }

        $userTingkat = trim((string) ($user->tingkat ?? ''));
        if (in_array($userTingkat, ['10', '11', '12'], true)) {
            return $userTingkat;
        }

        $siswaId = DB::table('siswa')
            ->where('user_id', $user->id)
            ->value('id');

        if (!$siswaId) {
            return null;
        }

        $namaKelas = DB::table('kelas_siswa as ks')
            ->join('kelas as k', 'ks.kelas_id', '=', 'k.id')
            ->where('ks.siswa_id', $siswaId)
            ->orderByDesc('ks.id')
            ->value('k.nama_kelas');

        if (!$namaKelas) {
            return null;
        }

        if (preg_match('/(?:kelas\\s*)?(10|11|12)/i', (string) $namaKelas, $matches)) {
            return $matches[1];
        }

        return null;
    }

    public function submit(Request $request)
    {
        $data = $request->validate([
            'score' => 'required|integer|min:0|max:100',
            'correct' => 'required|integer|min:0',
            'wrong' => 'required|integer|min:0',
            'total' => 'required|integer|min:1',
            'answers' => 'required|array',
            'essays' => 'required|array',
            'hots' => 'required|array',
            'assessment' => 'required|array',
            'assessment.student_name' => 'required|string|max:255',
            'assessment.class_level' => 'nullable|string|max:50',
            'assessment.subject' => 'nullable|string|max:255',
            'assessment.score_label' => 'nullable|string|max:50',
            'assessment.predicate' => 'required|string|max:100',
        ]);

        $attempt = QuizAttempt::create([
            'user_id' => Auth::id(),
            'score' => $data['score'],
            'correct' => $data['correct'],
            'wrong' => $data['wrong'],
            'total' => $data['total'],
            'payload' => [
                'answers' => $data['answers'],
                'essays' => $data['essays'],
                'hots' => $data['hots'],
                'assessment' => $data['assessment'],
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'ok' => true,
            'id' => $attempt->id,
        ]);
    }

    public function pdf(QuizAttempt $attempt)
    {
        $payload = $attempt->payload ?? [];
        $pdf = Pdf::loadView('latihan_soal_pdf', [
            'attempt' => $attempt,
            'answers' => $payload['answers'] ?? [],
            'essays' => $payload['essays'] ?? [],
            'hots' => $payload['hots'] ?? [],
            'assessment' => $payload['assessment'] ?? [],
        ]);

        return $pdf->download('latihan-soal-' . $attempt->id . '.pdf');
    }
}
