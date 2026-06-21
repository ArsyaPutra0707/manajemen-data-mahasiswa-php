<?php
// Mahasiswa.php
declare(strict_types=1);

// ==========================================
// BAGIAN 1: ABSTRAKSI & PEWARISAN (OOP)
// ==========================================

// Abstract class sebagai blueprint dasar
abstract class Person {
    protected string $nama;
    public function __construct(string $nama) {
        $this->nama = $nama;
    }
    abstract public function getRole(): string;
}

// Class Mahasiswa mewarisi (extends) dari Person
class Mahasiswa extends Person {
    // Enkapsulasi: Menggunakan private property
    private string $nim;
    private ?string $tgl_lahir;
    private ?string $prodi;
    private ?string $semester;
    private ?string $kelas;
    private ?string $email;

    public function __construct(string $nim, string $nama, ?string $tgl_lahir = null, ?string $prodi = null, ?string $semester = null, ?string $kelas = null, ?string $email = null) {
        parent::__construct($nama);
        $this->nim = $nim;
        $this->tgl_lahir = $tgl_lahir;
        $this->prodi = $prodi;
        $this->semester = $semester;
        $this->kelas = $kelas;
        $this->email = $email;
    }

    // Getter untuk mengakses data private
    public function getNim(): string { return $this->nim; }
    public function getNama(): string { return $this->nama; }
    public function getTanggalLahir(): ?string { return $this->tgl_lahir; }
    public function getProdi(): ?string { return $this->prodi; }
    public function getSemester(): ?string { return $this->semester; }
    public function getKelas(): ?string { return $this->kelas; }
    public function getEmail(): ?string { return $this->email; }
    
    public function getRole(): string {
        return "Mahasiswa";
    }
}

// ==========================================
// BAGIAN 2: MANAJEMEN DATA & ALGORITMA
// ==========================================

class ManajemenMahasiswa {
    private string $file = 'data_mahasiswa.json';
    private array $dataMahasiswa = [];

    public function __construct() {
        $this->bacaDariFile();
    }

    // --- MANAJEMEN FILE ---
    
    private function bacaDariFile(): void {
        if (file_exists($this->file)) {
            $json = file_get_contents($this->file);
            $data = json_decode($json, true) ?? [];
            foreach ($data as $row) {
                $this->dataMahasiswa[] = new Mahasiswa(
                    $row['nim'], 
                    $row['nama'],
                    $row['tgl_lahir'] ?? null,
                    $row['prodi'] ?? null,
                    $row['semester'] ?? null,
                    $row['kelas'] ?? null,
                    $row['email'] ?? null
                );
            }
        }
    }

    private function simpanKeFile(): void {
        $data = [];
        foreach ($this->dataMahasiswa as $mhs) {
            $data[] = [
                'nim' => $mhs->getNim(),
                'nama' => $mhs->getNama(),
                'tgl_lahir' => $mhs->getTanggalLahir(),
                'prodi' => $mhs->getProdi(),
                'semester' => $mhs->getSemester(),
                'kelas' => $mhs->getKelas(),
                'email' => $mhs->getEmail()
            ];
        }
        file_put_contents($this->file, json_encode($data, JSON_PRETTY_PRINT));
    }

    public function getData(): array {
        return $this->dataMahasiswa;
    }

    // --- OPERASI CRUD ---

    public function tambahData(string $nim, string $nama, string $tgl_lahir, string $prodi, string $semester, string $kelas, string $email): void {
        // Validasi format masukan menggunakan Regular Expression (Regex)
        if (!preg_match('/^[0-9]{12}$/', $nim)) {
            throw new Exception("Format NIM salah! Harus tepat 12 digit angka.");
        }
        // Validasi pencegahan duplikasi NIM
        foreach ($this->dataMahasiswa as $mhs) {
            if ($mhs->getNim() === $nim) throw new Exception("NIM {$nim} sudah terdaftar!");
        }
        $this->dataMahasiswa[] = new Mahasiswa($nim, $nama, $tgl_lahir, $prodi, $semester, $kelas, $email);
        $this->simpanKeFile();
    }

    public function editData(string $nimLama, string $nimBaru, string $namaBaru, string $tglLahirBaru, string $prodiBaru, string $semesterBaru, string $kelasBaru, string $emailBaru): void {
        if (!preg_match('/^[0-9]{12}$/', $nimBaru)) {
            throw new Exception("Format NIM Baru salah! Harus tepat 12 digit angka.");
        }

        // Pengecekan konflik NIM baru dengan data yang sudah ada
        if ($nimLama !== $nimBaru) {
            foreach ($this->dataMahasiswa as $mhs) {
                if ($mhs->getNim() === $nimBaru) throw new Exception("NIM {$nimBaru} sudah dipakai mahasiswa lain!");
            }
        }

        $found = false;
        
        // Memodifikasi objek secara langsung di memori menggunakan Reference/Pointer (&)
        foreach ($this->dataMahasiswa as &$mhs) { 
            if ($mhs->getNim() === $nimLama) {
                $mhs = new Mahasiswa($nimBaru, $namaBaru, $tglLahirBaru, $prodiBaru, $semesterBaru, $kelasBaru, $emailBaru);
                $found = true;
                break;
            }
        }
        unset($mhs); // Memutus referensi pointer untuk mencegah memory leak

        if (!$found) throw new Exception("Data mahasiswa tidak ditemukan untuk diedit!");
        $this->simpanKeFile();
    }

    public function hapusData(string $nim): void {
        foreach ($this->dataMahasiswa as $key => $mhs) {
            if ($mhs->getNim() === $nim) {
                unset($this->dataMahasiswa[$key]);
                // Menyusun ulang indeks array setelah ada elemen yang dihapus
                $this->dataMahasiswa = array_values($this->dataMahasiswa);
                $this->simpanKeFile();
                return;
            }
        }
        throw new Exception("Data tidak ditemukan!");
    }

    // --- ALGORITMA PENGURUTAN (SORTING) ---

    // FUNGSI BUBBLE SORT (Pengurutan Nama)
    // TIME COMPLEXITY: O(N^2) - Membandingkan dan menukar elemen yang bersebelahan
    public function sortByNamaBubble(): void {
        $n = count($this->dataMahasiswa);
        for ($i = 0; $i < $n - 1; $i++) {
            for ($j = 0; $j < $n - $i - 1; $j++) {
                if (strcasecmp($this->dataMahasiswa[$j]->getNama(), $this->dataMahasiswa[$j + 1]->getNama()) > 0) {
                    $temp = $this->dataMahasiswa[$j];
                    $this->dataMahasiswa[$j] = $this->dataMahasiswa[$j + 1];
                    $this->dataMahasiswa[$j + 1] = $temp;
                }
            }
        }
        $this->simpanKeFile(); 
    }

    // FUNGSI INSERTION SORT (Pengurutan NIM)
    // TIME COMPLEXITY: O(N^2) - Menyisipkan elemen ke posisi urutan yang tepat
    public function sortByNimInsertion(): void {
        $n = count($this->dataMahasiswa);
        for ($i = 1; $i < $n; $i++) {
            $key = $this->dataMahasiswa[$i];
            $j = $i - 1;
            while ($j >= 0 && strcmp($this->dataMahasiswa[$j]->getNim(), $key->getNim()) > 0) {
                $this->dataMahasiswa[$j + 1] = $this->dataMahasiswa[$j];
                $j = $j - 1;
            }
            $this->dataMahasiswa[$j + 1] = $key;
        }
        $this->simpanKeFile(); 
    }

    // --- ALGORITMA PENCARIAN (SEARCHING) ---

    // FUNGSI SEQUENTIAL SEARCH
    // TIME COMPLEXITY: O(N) - Mengecek setiap data satu per satu dari awal
    public function cariSequentialNim(string $targetNim): ?Mahasiswa {
        foreach ($this->dataMahasiswa as $mhs) {
            if ($mhs->getNim() === $targetNim) {
                return $mhs; 
            }
        }
        return null; 
    }
    
    // FUNGSI BINARY SEARCH
    // TIME COMPLEXITY: O(log N) - Mencari dengan membelah himpunan data menjadi dua
    public function cariBinaryNim(string $targetNim): ?Mahasiswa {
        // Tahap pra-kondisi: Data wajib diurutkan sebelum pencarian Binary
        $this->sortByNimInsertion(); 
        
        $low = 0;
        $high = count($this->dataMahasiswa) - 1;
        
        while ($low <= $high) {
            $mid = (int) floor(($low + $high) / 2);
            $mhs = $this->dataMahasiswa[$mid];
            
            if ($mhs->getNim() === $targetNim) {
                return $mhs; 
            }
            
            if (strcmp($mhs->getNim(), $targetNim) < 0) {
                $low = $mid + 1; 
            } else {
                $high = $mid - 1; 
            }
        }
        
        return null; 
    }
}
?>