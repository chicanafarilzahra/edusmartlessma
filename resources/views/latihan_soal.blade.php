<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Latihan Soal Interaktif</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<style>
    :root{
        --bg:#f4f7ff;
        --card:#ffffff;
        --text:#0f172a;
        --muted:#64748b;
        --primary:#2563eb;
        --primary-soft:#dbeafe;
        --success:#16a34a;
        --success-soft:#dcfce7;
        --danger:#dc2626;
        --danger-soft:#fee2e2;
        --border:#e2e8f0;
        --shadow:0 22px 45px rgba(15,23,42,0.12);
    }
    *{box-sizing:border-box;}
    body{
        margin:0;
        font-family:'Plus Jakarta Sans',system-ui,-apple-system,sans-serif;
        background:radial-gradient(circle at top left,#dbeafe 0%,#f4f7ff 40%,#eef2ff 100%);
        color:var(--text);
        min-height:100vh;
        display:flex;
        align-items:center;
        justify-content:center;
        padding:24px;
    }
    .quiz-shell{
        width:min(860px,100%);
        display:grid;
        gap:16px;
    }
    .quiz-header{
        display:flex;
        justify-content:space-between;
        align-items:center;
        gap:16px;
        flex-wrap:wrap;
    }
    .quiz-title h1{
        margin:0;
        font-size:24px;
        font-weight:700;
    }
    .quiz-title p{
        margin:6px 0 0;
        color:var(--muted);
        font-size:13px;
    }
    .progress-wrap{
        background:#fff;
        padding:12px 16px;
        border-radius:16px;
        border:1px solid var(--border);
        box-shadow:0 10px 20px rgba(15,23,42,0.06);
        min-width:200px;
    }
    .progress-label{
        display:flex;
        justify-content:space-between;
        font-size:12px;
        color:var(--muted);
        margin-bottom:6px;
    }
    .progress-bar{
        width:100%;
        height:8px;
        background:#eef2ff;
        border-radius:999px;
        overflow:hidden;
    }
    .progress-bar span{
        display:block;
        height:100%;
        width:0%;
        background:linear-gradient(90deg,#38bdf8,#6366f1,#22d3ee);
        transition:width 0.4s ease;
    }

    .quiz-card{
        background:var(--card);
        border-radius:22px;
        padding:26px;
        border:1px solid var(--border);
        box-shadow:var(--shadow);
        position:relative;
        overflow:hidden;
    }
    .quiz-card.fade{
        animation:fadeIn 0.35s ease;
    }
    @keyframes fadeIn{
        from{opacity:0;transform:translateY(6px);}to{opacity:1;transform:translateY(0);}
    }
    .question-tag{
        display:inline-flex;
        align-items:center;
        gap:8px;
        padding:6px 12px;
        border-radius:999px;
        background:var(--primary-soft);
        color:var(--primary);
        font-size:12px;
        font-weight:600;
        margin-bottom:14px;
    }
    .question-text{
        font-size:18px;
        font-weight:600;
        margin:0 0 18px 0;
        line-height:1.5;
    }
    .options{
        display:grid;
        gap:12px;
    }
    .option{
        border:1px solid var(--border);
        border-radius:16px;
        padding:14px 16px;
        display:flex;
        gap:12px;
        align-items:center;
        cursor:pointer;
        transition:all 0.25s ease;
        background:#fff;
    }
    .option:hover{
        border-color:#cbd5f5;
        box-shadow:0 10px 20px rgba(37,99,235,0.08);
        transform:translateY(-1px);
    }
    .option .letter{
        width:34px;
        height:34px;
        border-radius:10px;
        display:grid;
        place-items:center;
        background:#eef2ff;
        color:#1e40af;
        font-weight:700;
        flex:0 0 auto;
        transition:all 0.2s ease;
    }
    .option.selected{
        border-color:#93c5fd;
        background:#f0f7ff;
        box-shadow:0 12px 26px rgba(59,130,246,0.12);
    }
    .option.selected .letter{
        background:#2563eb;
        color:#fff;
    }
    .option.correct{
        border-color:var(--success);
        background:var(--success-soft);
    }
    .option.correct .letter{
        background:var(--success);
        color:#fff;
    }
    .option.wrong{
        border-color:var(--danger);
        background:var(--danger-soft);
    }
    .option.wrong .letter{
        background:var(--danger);
        color:#fff;
    }
    .explanation{
        margin-top:18px;
        background:#f8fafc;
        border:1px dashed #cbd5f5;
        border-radius:14px;
        padding:14px 16px;
        font-size:13px;
        color:#334155;
        display:none;
    }
    .explanation.show{
        display:block;
        animation:fadeIn 0.3s ease;
    }
    .actions{
        margin-top:20px;
        display:flex;
        justify-content:flex-end;
        gap:10px;
    }
    .empty-state{
        text-align:center;
        padding:16px;
        border:1px dashed var(--border);
        border-radius:16px;
        color:var(--muted);
        background:#fff;
    }
    .btn{
        border:none;
        padding:12px 18px;
        border-radius:14px;
        font-weight:700;
        cursor:pointer;
        background:var(--primary);
        color:#fff;
        transition:all 0.2s ease;
        min-width:160px;
    }
    .btn:disabled{
        opacity:0.5;
        cursor:not-allowed;
        box-shadow:none;
    }
    .btn:hover:not(:disabled){
        background:#1d4ed8;
        transform:translateY(-1px);
        box-shadow:0 12px 24px rgba(37,99,235,0.18);
    }
    .result-wrap{
        display:grid;
        gap:14px;
    }
    .result-badge{
        display:inline-flex;
        align-items:center;
        gap:8px;
        padding:8px 12px;
        border-radius:999px;
        font-size:12px;
        font-weight:700;
    }
    .result-badge.excellent{
        background:#dcfce7;
        color:#166534;
    }
    .result-badge.good{
        background:#dbeafe;
        color:#1d4ed8;
    }
    .result-badge.ok{
        background:#fef3c7;
        color:#92400e;
    }
    .result-badge.needs{
        background:#fee2e2;
        color:#991b1b;
    }
    .result-score{
        font-size:44px;
        font-weight:800;
        line-height:1;
        margin:4px 0 0;
    }
    .result-grid{
        display:grid;
        grid-template-columns:repeat(3,minmax(0,1fr));
        gap:10px;
    }
    .result-tile{
        border:1px solid var(--border);
        border-radius:14px;
        padding:12px;
        background:#f8fafc;
    }
    .result-tile span{
        display:block;
        font-size:12px;
        color:var(--muted);
    }
    .result-tile strong{
        font-size:18px;
        font-weight:700;
    }
    .result-note{
        border:1px dashed #bfdbfe;
        border-radius:14px;
        padding:12px 14px;
        background:#eff6ff;
        color:#1e3a8a;
        font-size:13px;
        line-height:1.6;
    }
    .result-actions{
        display:flex;
        gap:10px;
        flex-wrap:wrap;
    }
    .btn-outline{
        background:#ffffff;
        color:#1d4ed8;
        border:1px solid #93c5fd;
    }
    .btn-outline:hover:not(:disabled){
        background:#eff6ff;
        box-shadow:0 12px 24px rgba(37,99,235,0.12);
    }
    .assessment-form{
        display:grid;
        gap:12px;
    }
    .assessment-grid{
        display:grid;
        grid-template-columns:repeat(2,minmax(0,1fr));
        gap:10px;
    }
    .assessment-field{
        display:grid;
        gap:6px;
    }
    .assessment-field label{
        font-size:12px;
        color:var(--muted);
        font-weight:600;
    }
    .assessment-field input,
    .assessment-field select,
    .assessment-field textarea{
        width:100%;
        border:1px solid var(--border);
        border-radius:12px;
        padding:10px 12px;
        font:inherit;
        color:var(--text);
        background:#fff;
    }
    .assessment-field textarea{
        min-height:96px;
        resize:vertical;
    }
    .assessment-field input[readonly]{
        background:#f8fafc;
    }
    .assessment-actions{
        display:flex;
        gap:10px;
        justify-content:flex-end;
        flex-wrap:wrap;
    }

    @media (max-width:640px){
        .quiz-card{padding:20px;}
        .question-text{font-size:16px;}
        .btn{width:100%;min-width:auto;}
        .actions{justify-content:stretch;}
        .result-grid{grid-template-columns:1fr;}
        .assessment-grid{grid-template-columns:1fr;}
        .assessment-actions{justify-content:stretch;}
    }
</style>
</head>
<body>
<div class="quiz-shell">
    @if (session('subscription_warning'))
        <div style="background:#fef3c7;border:1px solid #f59e0b;color:#92400e;padding:10px 14px;border-radius:12px;font-size:13px;">
            {{ session('subscription_warning') }}
        </div>
    @endif
    @if (session('error'))
        <div style="background:#fee2e2;border:1px solid #ef4444;color:#991b1b;padding:10px 14px;border-radius:12px;font-size:13px;">
            {{ session('error') }}
        </div>
    @endif

    <div class="quiz-header">
        <div class="quiz-title">
            <h1>Latihan Soal Interaktif</h1>
            <p>Pilih jawaban yang paling tepat. Satu soal = satu jawaban.</p>
        </div>
        <div class="progress-wrap">
            <div class="progress-label">
                <span id="progressText">Soal 1/15</span>
                <span id="progressPercent">0%</span>
            </div>
            <div class="progress-bar"><span id="progressBar"></span></div>
        </div>
    </div>

    <div class="quiz-card" id="quizCard">
        <span class="question-tag" id="questionTag"><i class="bi bi-lightning-charge"></i> Pilihan Ganda</span>
        <h2 class="question-text" id="questionText">...</h2>
        <div class="options" id="options"></div>
        <div class="explanation" id="explanation"></div>
        <div class="actions">
            <button class="btn" id="nextBtn" disabled>Selanjutnya</button>
        </div>
    </div>

    <div class="quiz-card" id="assessmentCard" style="display:none;">
        <span class="question-tag"><i class="bi bi-clipboard-check"></i> Form Penilaian Siswa</span>
        <p style="margin:0 0 14px;color:var(--muted);font-size:13px;">Lengkapi penilaian setelah siswa menyelesaikan latihan soal.</p>
        <form class="assessment-form" id="assessmentForm">
            <div class="assessment-grid">
                <div class="assessment-field">
                    <label for="assessmentStudentName">Nama Siswa</label>
                    <input id="assessmentStudentName" type="text" readonly>
                </div>
                <div class="assessment-field">
                    <label for="assessmentClassLevel">Kelas</label>
                    <input id="assessmentClassLevel" type="text" readonly>
                </div>
                <div class="assessment-field">
                    <label for="assessmentSubject">Mapel</label>
                    <input id="assessmentSubject" type="text" readonly>
                </div>
                <div class="assessment-field">
                    <label for="assessmentScore">Nilai Akhir</label>
                    <input id="assessmentScore" type="text" readonly>
                </div>
                <div class="assessment-field">
                    <label for="assessmentPredicate">Predikat</label>
                    <input id="assessmentPredicate" type="text" readonly>
                </div>
            </div>
            <div class="assessment-actions">
                <button class="btn btn-outline" id="backToResultBtn" type="button">Kembali ke Soal</button>
                <button class="btn" id="submitAssessmentBtn" type="submit">Simpan Penilaian</button>
            </div>
        </form>
    </div>

    <div class="quiz-card" id="resultCard" style="display:none;">
        <div class="result-wrap">
            <span class="result-badge" id="resultBadge"><i class="bi bi-award"></i> Hasil Akhir</span>
            <div>
                <p style="margin:0;color:var(--muted);font-size:13px;">Nilai kamu</p>
                <div class="result-score" id="resultScore">0</div>
                <p style="margin:6px 0 0;color:var(--muted);font-size:13px;" id="resultTitle">Predikat</p>
            </div>
            <div class="result-grid">
                <div class="result-tile">
                    <span>Jawaban Benar</span>
                    <strong id="resultCorrect">0</strong>
                </div>
                <div class="result-tile">
                    <span>Jawaban Salah</span>
                    <strong id="resultWrong">0</strong>
                </div>
                <div class="result-tile">
                    <span>Total Soal</span>
                    <strong id="resultTotal">0</strong>
                </div>
            </div>
            <div class="result-note" id="resultNote"></div>
            <div class="result-actions">
                <button class="btn btn-outline" id="backBtn" type="button">Kembali</button>
                <button class="btn btn-outline" id="retryBtn" type="button">Kerjakan Ulang</button>
                <a class="btn" id="downloadBtn" href="#" style="display:none;text-decoration:none;text-align:center;">Unduh Hasil PDF</a>
            </div>
        </div>
    </div>
</div>

<script>
const questions = @json($questions);
const submitUrl = @json(route('public.latihan_soal.submit'));
const pdfBaseUrl = @json(url('/latihan-soal'));
const backUrl = @json(route('siswa.dashboard'));
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
const currentStudentName = @json(auth()->user()?->name ?? 'Siswa');

let currentIndex = 0;
let selectedIndex = null;
let revealed = false;
let correctCount = 0;
let wrongCount = 0;
const answerPayload = [];

const quizCard = document.getElementById('quizCard');
const questionText = document.getElementById('questionText');
const optionsEl = document.getElementById('options');
const explanationEl = document.getElementById('explanation');
const nextBtn = document.getElementById('nextBtn');
const questionTag = document.getElementById('questionTag');
const progressText = document.getElementById('progressText');
const progressPercent = document.getElementById('progressPercent');
const progressBar = document.getElementById('progressBar');
const assessmentCard = document.getElementById('assessmentCard');
const assessmentForm = document.getElementById('assessmentForm');
const assessmentStudentName = document.getElementById('assessmentStudentName');
const assessmentClassLevel = document.getElementById('assessmentClassLevel');
const assessmentSubject = document.getElementById('assessmentSubject');
const assessmentScore = document.getElementById('assessmentScore');
const assessmentPredicate = document.getElementById('assessmentPredicate');
const submitAssessmentBtn = document.getElementById('submitAssessmentBtn');
const backToResultBtn = document.getElementById('backToResultBtn');
const resultCard = document.getElementById('resultCard');
const resultBadge = document.getElementById('resultBadge');
const resultScore = document.getElementById('resultScore');
const resultTitle = document.getElementById('resultTitle');
const resultCorrect = document.getElementById('resultCorrect');
const resultWrong = document.getElementById('resultWrong');
const resultTotal = document.getElementById('resultTotal');
const resultNote = document.getElementById('resultNote');
const backBtn = document.getElementById('backBtn');
const retryBtn = document.getElementById('retryBtn');
const downloadBtn = document.getElementById('downloadBtn');

const renderQuestion = () => {
    if (!questions || questions.length === 0) {
        questionText.textContent = 'Belum ada soal yang tersedia.';
        optionsEl.innerHTML = '<div class="empty-state">Pengajar belum menambahkan soal. Silakan kembali lagi nanti.</div>';
        explanationEl.classList.remove('show');
        explanationEl.textContent = '';
        nextBtn.disabled = true;
        progressText.textContent = 'Soal 0/0';
        progressPercent.textContent = '0%';
        progressBar.style.width = '0%';
        questionTag.innerHTML = '<i class="bi bi-lightning-charge"></i> Pilihan Ganda';
        return;
    }
    const q = questions[currentIndex];
    selectedIndex = null;
    revealed = false;
    quizCard.classList.remove('fade');
    void quizCard.offsetWidth;
    quizCard.classList.add('fade');

    questionText.textContent = q.question;
    optionsEl.innerHTML = '';
    const subjectLabel = q.subject ? ` • ${q.subject}` : '';
    const tingkatLabel = q.tingkat ? ` • Kelas ${q.tingkat}` : '';
    questionTag.innerHTML = `<i class="bi bi-lightning-charge"></i> Pilihan Ganda${subjectLabel}${tingkatLabel}`;

    q.options.forEach((opt, idx) => {
        const option = document.createElement('div');
        option.className = 'option';
        option.innerHTML = `<div class="letter">${String.fromCharCode(65 + idx)}</div><div>${opt}</div>`;
        option.addEventListener('click', () => handleSelect(idx, option));
        optionsEl.appendChild(option);
    });

    explanationEl.classList.remove('show');
    explanationEl.textContent = '';

    nextBtn.textContent = 'Selanjutnya';
    nextBtn.disabled = true;

    const progress = Math.round(((currentIndex + 1) / questions.length) * 100);
    progressText.textContent = `Soal ${currentIndex + 1}/${questions.length}`;
    progressPercent.textContent = `${progress}%`;
    progressBar.style.width = `${progress}%`;
};

const handleSelect = (idx, optionEl) => {
    if (revealed) return;
    selectedIndex = idx;
    [...optionsEl.children].forEach(el => el.classList.remove('selected'));
    optionEl.classList.add('selected');
    nextBtn.disabled = false;
};

const revealAnswer = () => {
    const q = questions[currentIndex];
    const isCorrect = selectedIndex === q.answer;
    const selectedLabel = selectedIndex === null ? '-' : `${String.fromCharCode(65 + selectedIndex)}. ${q.options[selectedIndex] ?? ''}`;
    const correctLabel = `${String.fromCharCode(65 + q.answer)}. ${q.options[q.answer] ?? ''}`;
    if (isCorrect) {
        correctCount += 1;
    } else {
        wrongCount += 1;
    }
    answerPayload.push({
        question_id: q.id,
        question: q.question,
        selected_index: selectedIndex,
        selected_label: selectedLabel,
        correct_index: q.answer,
        correct_label: correctLabel,
        is_correct: isCorrect,
        explanation: q.explanation ?? '',
        subject: q.subject ?? null,
        tingkat: q.tingkat ?? null,
    });

    const optionEls = [...optionsEl.children];
    optionEls.forEach((el, idx) => {
        if (idx === q.answer) el.classList.add('correct');
        if (idx === selectedIndex && selectedIndex !== q.answer) el.classList.add('wrong');
    });
    explanationEl.textContent = `Penjelasan: ${q.explanation}`;
    explanationEl.classList.add('show');
    revealed = true;
    nextBtn.textContent = currentIndex === questions.length - 1 ? 'Selesai' : 'Soal berikutnya';
};

const getResultSummary = (score) => {
    if (score >= 90) {
        return {
            badgeClass: 'excellent',
            title: 'Predikat: Luar Biasa',
            note: 'Kerja bagus. Pemahaman kamu sudah sangat kuat. Pertahankan konsistensi belajar ini.',
        };
    }
    if (score >= 80) {
        return {
            badgeClass: 'good',
            title: 'Predikat: Sangat Baik',
            note: 'Hasil kamu sudah bagus. Tingkatkan lagi ketelitian agar bisa tembus nilai maksimal.',
        };
    }
    if (score >= 70) {
        return {
            badgeClass: 'ok',
            title: 'Predikat: Baik',
            note: 'Kamu sudah di jalur yang benar. Ulangi pembahasan soal yang keliru agar makin mantap.',
        };
    }
    return {
        badgeClass: 'needs',
        title: 'Predikat: Perlu Latihan',
        note: 'Tetap semangat. Fokus dulu ke konsep dasar, lalu coba latihan ulang secara bertahap.',
    };
};

const deriveAssessmentMeta = () => {
    const firstWithSubject = answerPayload.find(item => item.subject);
    const firstWithClass = answerPayload.find(item => item.tingkat);
    return {
        subject: firstWithSubject?.subject || '-',
        classLevel: firstWithClass?.tingkat ? `Kelas ${firstWithClass.tingkat}` : '-',
    };
};

const openAssessmentForm = () => {
    const total = questions.length;
    const score = total > 0 ? Math.round((correctCount / total) * 100) : 0;
    const summary = getResultSummary(score);
    const meta = deriveAssessmentMeta();

    assessmentStudentName.value = currentStudentName;
    assessmentClassLevel.value = meta.classLevel;
    assessmentSubject.value = meta.subject;
    assessmentScore.value = `${score} / 100`;
    assessmentPredicate.value = summary.title.replace('Predikat: ', '');

    quizCard.style.display = 'none';
    resultCard.style.display = 'none';
    assessmentCard.style.display = 'block';
};

const showResult = (score, total, attemptId = null) => {
    const summary = getResultSummary(score);
    resultBadge.className = `result-badge ${summary.badgeClass}`;
    resultBadge.innerHTML = '<i class="bi bi-award"></i> Hasil Akhir';
    resultScore.textContent = String(score);
    resultTitle.textContent = summary.title;
    resultCorrect.textContent = String(correctCount);
    resultWrong.textContent = String(wrongCount);
    resultTotal.textContent = String(total);
    resultNote.textContent = summary.note;

    if (attemptId) {
        downloadBtn.href = `${pdfBaseUrl}/${attemptId}/pdf`;
        downloadBtn.style.display = 'inline-flex';
    } else {
        downloadBtn.style.display = 'none';
    }

    quizCard.style.display = 'none';
    resultCard.style.display = 'block';
};

const finishQuiz = async (assessment) => {
    const total = questions.length;
    const score = total > 0 ? Math.round((correctCount / total) * 100) : 0;
    if (submitAssessmentBtn) {
        submitAssessmentBtn.disabled = true;
        submitAssessmentBtn.textContent = 'Menyimpan...';
    }

    let attemptId = null;
    try {
        const response = await fetch(submitUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                score,
                correct: correctCount,
                wrong: wrongCount,
                total,
                answers: answerPayload,
                essays: [],
                hots: [],
                assessment,
            }),
        });

        const data = await response.json();
        if (!response.ok || !data?.ok) {
            throw new Error('Gagal menyimpan hasil latihan.');
        }
        attemptId = data.id || null;
    } catch (error) {}

    if (submitAssessmentBtn) {
        submitAssessmentBtn.disabled = false;
        submitAssessmentBtn.textContent = 'Simpan Penilaian';
    }

    showResult(score, total, attemptId);
};

nextBtn.addEventListener('click', () => {
    if (selectedIndex === null) return;
    if (!revealed) {
        revealAnswer();
        return;
    }
    if (currentIndex < questions.length - 1) {
        currentIndex += 1;
        renderQuestion();
        return;
    }
    openAssessmentForm();
});

assessmentForm?.addEventListener('submit', (event) => {
    event.preventDefault();

    finishQuiz({
        student_name: assessmentStudentName?.value || currentStudentName,
        class_level: assessmentClassLevel?.value || '-',
        subject: assessmentSubject?.value || '-',
        score_label: assessmentScore?.value || '-',
        predicate: assessmentPredicate?.value || '-',
    });
});

backToResultBtn?.addEventListener('click', () => {
    assessmentCard.style.display = 'none';
    quizCard.style.display = 'block';
});

retryBtn?.addEventListener('click', () => {
    window.location.reload();
});

backBtn?.addEventListener('click', () => {
    if (window.history.length > 1) {
        window.history.back();
        return;
    }
    window.location.href = backUrl;
});

renderQuestion();
</script>
</body>
</html>
