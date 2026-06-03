<?php
/**
 * Quiz Importer - Handle CSV/Excel upload untuk bulk import soal & jawaban
 * 
 * Format CSV:
 * Column 1: Pertanyaan
 * Column 2: Jawaban 1
 * Column 3: Jawaban 2
 * Column 4: Jawaban 3
 * Column 5: Jawaban 4 (opsional)
 * Column 6: Jawaban Benar (Index: 0=Jawaban1, 1=Jawaban2, dst)
 * Column 7: Tipe (opsional: multiple_choice, true_false) default: multiple_choice
 * Column 8: Image Path (opsional)
 */

class QuizImporter {
    private $conn;
    private $quiz_id;
    private $pengajar_id;
    private $errors = [];
    private $success_count = 0;
    
    public function __construct($conn, $quiz_id, $pengajar_id) {
        $this->conn = $conn;
        $this->quiz_id = $quiz_id;
        $this->pengajar_id = $pengajar_id;
    }
    
    /**
     * Parse CSV file dan return data array
     */
    public function parseCSV($file_path) {
        if (!file_exists($file_path)) {
            $this->errors[] = "File tidak ditemukan";
            return false;
        }
        
        $file = fopen($file_path, 'r');
        if (!$file) {
            $this->errors[] = "Gagal membuka file";
            return false;
        }
        
        $data = [];
        $row_num = 0;
        
        while (($row = fgetcsv($file, 0, ',')) !== false) {
            $row_num++;
            
            // Skip header (baris pertama)
            if ($row_num === 1) {
                continue;
            }
            
            // Skip empty rows
            if (empty(trim($row[0] ?? ''))) {
                continue;
            }
            
            // Validate & extract data
            $pertanyaan = trim($row[0] ?? '');
            $jawaban_1 = trim($row[1] ?? '');
            $jawaban_2 = trim($row[2] ?? '');
            $jawaban_3 = trim($row[3] ?? '');
            $jawaban_4 = trim($row[4] ?? '');
            $jawaban_benar = trim($row[5] ?? '0'); // Default index 0
            $tipe = trim($row[6] ?? 'multiple_choice');
            $image_path = trim($row[7] ?? '');
            
            // Validate
            if (empty($pertanyaan)) {
                $this->errors[] = "Baris $row_num: Pertanyaan tidak boleh kosong";
                continue;
            }
            
            if (empty($jawaban_1) || empty($jawaban_2)) {
                $this->errors[] = "Baris $row_num: Minimal perlu 2 jawaban";
                continue;
            }
            
            // Collect answers
            $answers = [];
            $answers[] = $jawaban_1;
            $answers[] = $jawaban_2;
            if (!empty($jawaban_3)) $answers[] = $jawaban_3;
            if (!empty($jawaban_4)) $answers[] = $jawaban_4;
            
            // Validate jawaban_benar index
            if (!is_numeric($jawaban_benar) || $jawaban_benar >= count($answers)) {
                $this->errors[] = "Baris $row_num: Index jawaban benar tidak valid";
                continue;
            }
            
            $data[] = [
                'pertanyaan' => $pertanyaan,
                'answers' => $answers,
                'jawaban_benar' => (int)$jawaban_benar,
                'tipe' => in_array($tipe, ['multiple_choice', 'true_false']) ? $tipe : 'multiple_choice',
                'image_path' => $image_path,
                'row_num' => $row_num
            ];
        }
        
        fclose($file);
        return $data ?: false;
    }
    
    /**
     * Import questions & answers ke database
     */
    public function import($parsed_data) {
        if (!is_array($parsed_data) || empty($parsed_data)) {
            $this->errors[] = "Tidak ada data untuk diimport";
            return false;
        }
        
        // Get max urutan for questions
        $max_q = $this->conn->query("SELECT MAX(urutan) as max_urutan FROM quiz_questions WHERE quiz_id = '{$this->quiz_id}'");
        $max = $max_q->fetch_assoc();
        $urutan = ($max['max_urutan'] ?? 0) + 1;
        
        foreach ($parsed_data as $item) {
            // Validate image path jika ada
            $image_path = '';
            if (!empty($item['image_path'])) {
                if (!file_exists($item['image_path'])) {
                    $this->errors[] = "Baris {$item['row_num']}: Gambar tidak ditemukan - {$item['image_path']}";
                    continue;
                }
                $image_path = $item['image_path'];
            }
            
            // Insert question
            $pertanyaan_esc = $this->conn->real_escape_string($item['pertanyaan']);
            $image_path_esc = $this->conn->real_escape_string($image_path);
            
            $query = "INSERT INTO quiz_questions (quiz_id, pertanyaan, tipe, urutan, image_path) 
                      VALUES ('{$this->quiz_id}', '$pertanyaan_esc', '{$item['tipe']}', '$urutan', '$image_path_esc')";
            
            if (!$this->conn->query($query)) {
                $this->errors[] = "Baris {$item['row_num']}: Gagal insert pertanyaan - " . $this->conn->error;
                continue;
            }
            
            $question_id = $this->conn->insert_id;
            
            // Insert answers
            $jawaban_benar_index = $item['jawaban_benar'];
            
            foreach ($item['answers'] as $idx => $jawaban) {
                $is_correct = ($idx === $jawaban_benar_index) ? 1 : 0;
                $jawaban_esc = $this->conn->real_escape_string($jawaban);
                
                $ans_query = "INSERT INTO quiz_answers (question_id, jawaban, is_correct, urutan) 
                             VALUES ('$question_id', '$jawaban_esc', '$is_correct', '" . ($idx + 1) . "')";
                
                if (!$this->conn->query($ans_query)) {
                    $this->errors[] = "Baris {$item['row_num']}: Gagal insert jawaban - " . $this->conn->error;
                    continue;
                }
            }
            
            $urutan++;
            $this->success_count++;
        }
        
        return $this->success_count > 0;
    }
    
    /**
     * Get import errors
     */
    public function getErrors() {
        return $this->errors;
    }
    
    /**
     * Get success count
     */
    public function getSuccessCount() {
        return $this->success_count;
    }
    
    /**
     * Get template CSV content
     */
    public static function getTemplateCSV() {
        $header = "Pertanyaan,Jawaban 1,Jawaban 2,Jawaban 3,Jawaban 4,Jawaban Benar (Index),Tipe (multiple_choice/true_false),Gambar (path)";
        $example = "\"Apa kepanjangan dari HTML?\",\"Hyper Text Markup Language\",\"High Tech Modern Language\",\"Home Tool Markup Language\",\"\",\"0\",\"multiple_choice\",\"\"";
        
        return $header . "\n" . $example;
    }
}
?>
