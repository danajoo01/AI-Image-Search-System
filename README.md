# 📸 FotoCari — AI Image Search System (Laravel + Python + CLIP)

**FotoCari** adalah sistem pencarian gambar mirip berbasis kecerdasan buatan menggunakan model **OpenAI CLIP (ViT-B/32)** yang diintegrasikan dengan **Laravel** sebagai backend utama dan **Python (Flask)** sebagai _image search service_.  
Proyek ini memungkinkan pengguna mengunggah gambar dan menemukan gambar serupa secara otomatis dari koleksi lokal.

---

## 🧭 Fitur Utama

- 🔍 Pencarian gambar mirip berbasis AI (CLIP Model)
- 🤝 Integrasi penuh antara Laravel ↔ Python Flask API
- 🧠 Indexing otomatis pada folder gambar (`storage/app/public`)
- 💾 Menyimpan hasil pilihan pengguna ke database Laravel
- 🖼️ Tampilan antarmuka hasil pencarian dengan skor kemiripan (%)
- ⚡ Dukungan GPU (CUDA) untuk percepatan inference (opsional)

---

## 📂 Struktur Proyek

```
C:\laragon\www\fotocari\
│
├── app/                     # Laravel backend utama
├── public/
│   └── storage/             # Link simbolik ke storage (hasil artisan storage:link)
│
├── storage/
│   └── app/public/          # Folder sumber data gambar
│
└── python_service/          # Folder service Python (Flask + CLIP)
    ├── ai_model.py          # Model indexing & searching
    ├── app.py               # Flask API endpoint
    └── venv/                # Virtual environment Python
```

---

## ⚙️ Instalasi Laravel

### 1️⃣ Jalankan Laragon
Pastikan proyek Laravel dapat diakses:
```
http://fotocari.test
```

### 2️⃣ Konfigurasi `.env`
Edit file `.env` Laravel:
```env
APP_URL=http://fotocari.test
FILESYSTEM_DISK=public
```

### 3️⃣ Buat Storage Link
```bash
php artisan storage:link
```

### 4️⃣ Migrasi Database
Pastikan database sudah dikonfigurasi di `.env`, lalu jalankan:
```bash
php artisan migrate
```

---

## 🧠 Instalasi Python AI Service

### 1️⃣ Masuk ke folder Python service
```bash
cd C:\laragon\www\fotocari\python_service
```

### 2️⃣ Buat Virtual Environment
```bash
python -m venv venv
```

### 3️⃣ Aktifkan Virtual Environment
```bash
venv\Scripts\activate
```

### 4️⃣ Instalasi Dependensi
```bash
pip install torch torchvision ftfy regex tqdm Pillow flask python-multipart openai-clip
```

---

## 📜 File Penting

### 🧩 `ai_model.py`
Modul utama untuk melakukan **indexing gambar** dan **pencarian gambar mirip** menggunakan model CLIP.

```python
import os
import torch
import clip
from PIL import Image
from tqdm import tqdm

class ImageSearchEngine:
    def __init__(self, image_folder):
        self.device = "cuda" if torch.cuda.is_available() else "cpu"
        self.model, self.preprocess = clip.load("ViT-B/32", device=self.device)
        self.image_folder = image_folder
        self.image_features = []
        self.image_paths = []
        self._index_images()

    def _index_images(self):
        print("📸 Indexing images...")
        for filename in tqdm(os.listdir(self.image_folder)):
            if filename.lower().endswith(('.jpg', '.jpeg', '.png')):
                image_path = os.path.join(self.image_folder, filename)
                try:
                    image = self.preprocess(Image.open(image_path)).unsqueeze(0).to(self.device)
                    with torch.no_grad():
                        feature = self.model.encode_image(image)
                    self.image_features.append(feature)
                    self.image_paths.append(filename)
                except Exception as e:
                    print(f"⚠️ Error processing {filename}: {e}")
        self.image_features = torch.cat(self.image_features)
        self.image_features /= self.image_features.norm(dim=-1, keepdim=True)
        print(f"✅ Indexed {len(self.image_paths)} images.")

    def search_similar(self, query_image_path, top_k=5):
        image = self.preprocess(Image.open(query_image_path)).unsqueeze(0).to(self.device)
        with torch.no_grad():
            query_feature = self.model.encode_image(image)
        query_feature /= query_feature.norm(dim=-1, keepdim=True)
        similarities = (self.image_features @ query_feature.T).squeeze(1)
        best_scores, best_indices = similarities.topk(top_k)
        results = []
        for score, idx in zip(best_scores, best_indices):
            results.append({
                "filename": self.image_paths[idx],
                "score": float(score)
            })
        return results
```

---

### 🔌 `app.py`
API Flask untuk menerima file gambar dari Laravel dan mengembalikan hasil pencarian gambar mirip.

```python
from flask import Flask, request, jsonify
from ai_model import ImageSearchEngine
import os

app = Flask(__name__)

IMAGE_FOLDER = r"C:\laragon\www\fotocari\storage\app\public"
search_engine = ImageSearchEngine(IMAGE_FOLDER)

@app.route('/search', methods=['POST'])
def search():
    uploaded_file = request.files['image']
    temp_path = os.path.join(IMAGE_FOLDER, 'temp_query.jpg')
    uploaded_file.save(temp_path)
    results = search_engine.search_similar(temp_path, top_k=5)
    return jsonify(results)

if __name__ == '__main__':
    app.run(port=5000, debug=True)
```

---

## 🔗 Integrasi Laravel ↔ Python

Pada `SearchController.php` di Laravel:

```php
use Illuminate\Support\Facades\Http;

public function search(Request $request)
{
    $image = $request->file('image');
    $path = $image->store('public');

    $pythonUrl = 'http://127.0.0.1:5000/search';
    $response = Http::attach(
        'image', file_get_contents(storage_path('app/' . $path)), $image->getClientOriginalName()
    )->post($pythonUrl);

    $results = collect($response->json())->map(function ($r) {
        return [
            'path' => 'storage/' . $r['filename'],
            'score' => $r['score'],
        ];
    });

    return view('results', compact('results'));
}
```

---

## ▶️ Cara Menjalankan Sistem

### 🧠 Jalankan Python Service
```bash
cd C:\laragon\www\fotocari\python_service
venv\Scripts\activate
python app.py
```
Output:
```
* Running on http://127.0.0.1:5000
📸 Indexing images...
✅ Indexed X images.
```

### 🌐 Jalankan Laravel App
```bash
cd C:\laragon\www\fotocari
php artisan serve
```

Akses di browser:
```
http://127.0.0.1:8000
```

---

## 🔁 Alur Sistem

1. 🧑‍💻 Pengguna mengunggah gambar via Laravel.  
2. 🚀 Laravel mengirim file ke Flask API (`/search`).  
3. 🤖 Python CLIP mencari gambar paling mirip di `storage/app/public`.  
4. 📨 Flask mengembalikan hasil berupa JSON ke Laravel.  
5. 🖼️ Laravel menampilkan gambar hasil pencarian.  
6. 💾 Pengguna dapat memilih dan menyimpan hasilnya ke database.

---

## ⚠️ Catatan

- Pastikan folder gambar berada di `storage/app/public`, bukan `public/images`.
- Jika muncul error `Undefined array key "path"`, pastikan JSON dari Flask sesuai struktur:
  ```json
  [{"filename": "example.jpg", "score": 0.98}]
  ```
- Gunakan GPU jika tersedia (`torch.cuda.is_available()` akan otomatis aktif).

---

## 💡 Tech Stack

| Komponen | Teknologi |
|-----------|------------|
| **Backend Web** | Laravel 12 |
| **AI Engine** | Python 3.10+ |
| **Model AI** | OpenAI CLIP (ViT-B/32) |
| **API Framework** | Flask |
| **Database** | MySQL / MariaDB |
| **Dev Tool** | Laragon (Windows) |
| **Image Folder** | `storage/app/public` |

---

## 👨‍💻 Tim Pengembang

- **Danang Fathurrohman** — Fullstack Developer

---

## 📄 Lisensi

Proyek ini dilisensikan di bawah **MIT License**.

---

## 🏁 Status

✅ **Stable & Functional**  
Proyek telah berjalan penuh di Windows dengan Laragon + Python 3.10.
