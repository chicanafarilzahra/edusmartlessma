# Modul Pembelajaran Matematika Kelas 11 Semester 2
## Kurikulum Merdeka

---

## Bab I: Statistika (Analisis Data Bivariat)

### A. Diagram Pencar (Scatter Plot)
**Penjelasan:**  
Diagram pencar adalah grafik yang menampilkan hubungan antara dua variabel. Setiap titik pada grafik mewakili pasangan data (x, y). Diagram ini membantu kita melihat pola hubungan antara variabel.

**Rumus/Aturan:**  
- Sumbu horizontal (x): Variabel independen  
- Sumbu vertikal (y): Variabel dependen  
- Titik-titik data: (x₁, y₁), (x₂, y₂), ..., (xₙ, yₙ)

**Contoh Soal:**  
Data tinggi badan dan berat badan 5 siswa:  
(160, 50), (165, 55), (170, 60), (175, 65), (180, 70)  

**Pembahasan:**  
Buat diagram pencar dengan tinggi di sumbu x dan berat di sumbu y. Titik-titik akan membentuk garis lurus naik, menunjukkan hubungan positif.

**Latihan Soal:**  
1. Buatlah diagram pencar untuk data: (1,2), (2,4), (3,6), (4,8).  
2. Apa yang dapat disimpulkan dari diagram pencar yang titik-titiknya menyebar acak?  
3. Gambarlah diagram pencar untuk data cuaca: hari vs suhu.

**Jawaban Latihan:**  
1. Titik-titik membentuk garis lurus dari (1,2) ke (4,8).  
2. Tidak ada hubungan linier antara variabel.  
3. (Jawaban tergantung data, tapi umumnya titik-titik menunjukkan pola harian).

### B. Korelasi
**Penjelasan:**  
Korelasi mengukur kekuatan dan arah hubungan antara dua variabel.  
- Positif: Jika x naik, y naik (misal: tinggi badan vs berat badan)  
- Negatif: Jika x naik, y turun (misal: kecepatan vs waktu tempuh)  
- Tidak ada: Tidak ada pola jelas

**Rumus:**  
Koefisien korelasi Pearson: r = Σ((x-x̄)(y-ȳ)) / √[Σ(x-x̄)² Σ(y-ȳ)²]  
- r ≈ 1: Korelasi positif kuat  
- r ≈ -1: Korelasi negatif kuat  
- r ≈ 0: Tidak ada korelasi

**Contoh Soal:**  
Data: x = [1,2,3,4], y = [2,4,6,8]  
Hitung r.

**Pembahasan:**  
x̄ = 2.5, ȳ = 5  
r = 1 (korelasi positif sempurna)

**Latihan Soal:**  
1. Data x=[1,3,5], y=[2,6,10]. Hitung r.  
2. Jelaskan korelasi negatif dengan contoh.  
3. Apa artinya jika r = 0.5?

**Jawaban:**  
1. r = 1  
2. Misal: Usia vs jumlah gigi susu yang tanggal.  
3. Korelasi positif sedang.

### C. Regresi Linear
**Penjelasan:**  
Regresi linear membuat model garis lurus untuk memprediksi nilai y berdasarkan x.

**Rumus:**  
Persamaan garis: ŷ = a + bx  
a = ȳ - b x̄  
b = Σ((x-x̄)(y-ȳ)) / Σ(x-x̄)²

**Contoh Soal:**  
Data sama seperti di atas. Buat persamaan regresi.

**Pembahasan:**  
b = 2, a = 0, jadi ŷ = 2x

**Latihan Soal:**  
1. Data x=[0,1,2], y=[1,3,5]. Cari persamaan.  
2. Prediksi y untuk x=3.  
3. Interpretasi slope b.

**Jawaban:**  
1. ŷ = 2x + 1  
2. ŷ = 7  
3. Setiap kenaikan x sebesar 1, y naik 2.

### D. Penerapan dalam Kehidupan Nyata
**Penjelasan:**  
Contoh: Prediksi penjualan berdasarkan iklan, tinggi anak berdasarkan tinggi orang tua.

**Ringkasan Bab I:**  
Statistika bivariat membantu menganalisis hubungan dua variabel melalui diagram pencar, korelasi, dan regresi linear.

---

## Bab II: Fungsi dan Pemodelannya

### A. Fungsi Rasional
**Penjelasan:**  
Fungsi rasional adalah f(x) = p(x)/q(x), dimana p dan q polinomial.

**Rumus:**  
Domain: x ≠ akar q(x)  
Asimtot: vertikal x = akar q, horizontal derajat p < q.

**Contoh Soal:**  
f(x) = 1/(x-1). Gambar grafik.

**Pembahasan:**  
Asimtot vertikal x=1, horizontal y=0.

**Latihan:**  
1. Domain f(x)=2/(x+2)  
2. Asimtot f(x)=(x+1)/(x-1)  
3. Gambar f(x)=1/x

**Jawaban:**  
1. x ≠ -2  
2. Vertikal x=1, horizontal y=1  
3. Hiperbola.

### B. Fungsi Akar
**Penjelasan:**  
f(x) = √x atau f(x) = ∛x, domain x ≥ 0 untuk akar genap.

**Rumus:**  
Grafik: Paraboloid atau kubik.

**Contoh:**  
f(x) = √(x-1), domain x ≥ 1.

**Latihan:**  
1. Domain f(x)=√(2x-3)  
2. Gambar f(x)=∛x  
3. Cari f(4) untuk f(x)=√x

**Jawaban:**  
1. x ≥ 1.5  
2. Grafik kubik.  
3. 2

### C. Fungsi Eksponensial dan Logaritma
**Penjelasan:**  
f(x) = a^x, a > 0, a ≠ 1.  
Log: y = log_a x ↔ a^y = x

**Rumus:**  
log_a (xy) = log_a x + log_a y  
log_a (x/y) = log_a x - log_a y

**Contoh:**  
f(x) = 2^x, cari f(3).

**Pembahasan:**  
8

**Latihan:**  
1. log_2 8 = ?  
2. 3^log_3 5 = ?  
3. Gambar f(x)=e^x

**Jawaban:**  
1. 3  
2. 5  
3. Kurva naik.

### D. Fungsi Lainnya
**Penjelasan:**  
Nilai mutlak: |x|, bentuk V.  
Tangga: f(x) = ⌊x⌋  
Piecewise: berbeda di interval.

**Contoh:**  
f(x) = |x-1|

**Latihan:**  
1. Gambar |x| + 1  
2. f(x) = ⌊x⌋ untuk x=2.5  
3. Piecewise: f(x)=x untuk x<0, 2x untuk x≥0

**Jawaban:**  
1. V naik 1  
2. 2  
3. Grafik patah.

### E. Pemodelan
**Penjelasan:**  
Gunakan fungsi untuk model masalah nyata.

**Contoh:**  
Populasi bakteri: P(t) = P0 e^kt

**Ringkasan Bab II:**  
Berbagai jenis fungsi dan aplikasinya dalam pemodelan.

---

## Bab III: Lingkaran (Lanjutan)

### A. Persamaan Lingkaran
**Penjelasan:**  
Lingkaran: (x-a)² + (y-b)² = r², pusat (a,b), jari-jari r.

**Rumus:**  
Jarak dari titik ke pusat = r.

**Contoh:**  
Lingkaran pusat (0,0), r=5: x² + y² = 25

**Latihan:**  
1. Pusat (2,3), r=4  
2. Cari persamaan jika melalui (1,1) dan pusat (0,0)  
3. Gambar x² + y² = 9

**Jawaban:**  
1. (x-2)² + (y-3)² = 16  
2. x² + y² = 2  
3. Lingkaran r=3.

### B. Busur dan Tali Busur
**Penjelasan:**  
Busur: bagian lengkung. Tali busur: garis lurus menghubungkan dua titik.

**Rumus:**  
Sudut pusat = 2 × sudut keliling.

**Contoh:**  
Sudut keliling 30°, sudut pusat = 60°.

**Latihan:**  
1. Sudut pusat 90°, sudut keliling?  
2. Tali busur panjang 10, r=5, cari sudut.  
3. Gambar busur 180°.

**Jawaban:**  
1. 45°  
2. 120°  
3. Setengah lingkaran.

### C. Luas Juring
**Penjelasan:**  
Juring: daerah antara dua jari-jari dan busur.

**Rumus:**  
Luas = (θ/360°) × π r²

**Contoh:**  
θ=90°, r=2, luas = π

**Latihan:**  
1. θ=180°, r=3  
2. Luas juring vs luas segmen  
3. Cari θ jika luas = π r²

**Jawaban:**  
1. 9π/2  
2. Segmen = juring - segitiga  
3. 360°

### D. Garis Singgung
**Penjelasan:**  
Garis yang menyentuh lingkaran di satu titik.

**Rumus:**  
Jarak dari pusat ke garis = r.

**Contoh:**  
Lingkaran x² + y² = 4, singgung y=2.

**Latihan:**  
1. Persamaan singgung di (1,√3) untuk x²+y²=4  
2. Jumlah singgung dari titik luar.  
3. Gambar singgung.

**Jawaban:**  
1. x + √3 y = 4  
2. 2 garis  
3. (Gambar vertikal).

**Ringkasan Bab III:**  
Konsep lanjutan lingkaran: persamaan, busur, luas, singgung.

---

## Bab IV: Materi Pengayaan

### A. Transformasi Geometri
**Penjelasan:**  
Translasi: geser. Refleksi: cerminkan. Rotasi: putar. Dilatasi: ubah ukuran.

**Rumus:**  
Translasi: (x,y) → (x+a, y+b)  
Refleksi x: (x,y) → (-x,y)  
Rotasi 90°: (x,y) → (-y,x)  
Dilatasi k: (x,y) → (k x, k y)

**Contoh:**  
Translasi (1,2) ke (2,3): geser kanan 1, atas 1.

**Latihan:**  
1. Refleksi (3,4) thd y=x  
2. Rotasi 180° (1,0)  
3. Dilatasi 2 kali (2,3)

**Jawaban:**  
1. (4,3)  
2. (-1,0)  
3. (4,6)

### B. Polinomial
**Penjelasan:**  
Suku banyak: ax^n + bx^{n-1} + ... + c

**Rumus:**  
Operasi: tambah, kurang, kali seperti aljabar.

**Contoh:**  
( x+1 )(x-1) = x² - 1

**Latihan:**  
1. (x+2)(x-3)  
2. Akar x² - 4 = 0  
3. Derajat (x³ + x² + 1)

**Jawaban:**  
1. x² - x - 6  
2. x=±2  
3. 3

### C. Matriks
**Penjelasan:**  
Matriks: tabel angka.

**Rumus:**  
Penjumlahan: elemen-wise  
Perkalian: baris × kolom  
Determinan 2×2: ad - bc  
Invers: 1/det × adjugate

**Contoh:**  
A = [1 2; 3 4], det = 1*4 - 2*3 = -2

**Latihan:**  
1. A + B untuk matriks 2×2  
2. A × B  
3. Invers [1 0; 0 1]

**Jawaban:**  
1. Elemen tambah  
2. Ikuti aturan  
3. Itu sendiri

**Ringkasan Bab IV:**  
Konsep pengayaan: transformasi, polinomial, matriks.