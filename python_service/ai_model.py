import os
import torch
import clip
from PIL import Image
from tqdm import tqdm


class ImageSearchEngine:
    def __init__(self, image_folder: str):
        """
        image_folder: path ke folder dataset (misalnya ../storage/app/public/images)
        """
        self.device = "cuda" if torch.cuda.is_available() else "cpu"
        print(f"🚀 Using device: {self.device}")

        # Load model CLIP
        self.model, self.preprocess = clip.load("ViT-B/32", device=self.device)

        self.image_folder = image_folder
        self.image_features = []
        self.image_paths = []

        # Index semua gambar saat startup
        self._index_images()

    def _index_images(self):
        """Membaca semua gambar dari folder dan membuat embedding-nya."""
        print("📸 Indexing images...")

        # Pastikan folder ada
        if not os.path.exists(self.image_folder):
            raise FileNotFoundError(f"Folder gambar tidak ditemukan: {self.image_folder}")

        for filename in tqdm(os.listdir(self.image_folder)):
            if filename.lower().endswith((".jpg", ".jpeg", ".png")):
                image_path = os.path.join(self.image_folder, filename)
                try:
                    image = self.preprocess(Image.open(image_path)).unsqueeze(0).to(self.device)
                    with torch.no_grad():
                        feature = self.model.encode_image(image)
                    self.image_features.append(feature)
                    self.image_paths.append(filename)
                except Exception as e:
                    print(f"⚠️ Gagal memproses {filename}: {e}")

        if not self.image_features:
            raise ValueError("❌ Tidak ada gambar valid ditemukan untuk diindeks.")

        # Gabungkan dan normalisasi fitur
        self.image_features = torch.cat(self.image_features)
        self.image_features /= self.image_features.norm(dim=-1, keepdim=True)

        print(f"✅ Indexed {len(self.image_paths)} images dari {self.image_folder}")

    def search_similar(self, query_image_path: str, top_k: int = 5):
        """Cari gambar paling mirip dari query image."""
        if not os.path.exists(query_image_path):
            raise FileNotFoundError(f"Gambar query tidak ditemukan: {query_image_path}")

        # Encode query
        image = self.preprocess(Image.open(query_image_path)).unsqueeze(0).to(self.device)
        with torch.no_grad():
            query_feature = self.model.encode_image(image)
        query_feature /= query_feature.norm(dim=-1, keepdim=True)

        # Hitung cosine similarity
        similarities = (self.image_features @ query_feature.T).squeeze(1)
        best_scores, best_indices = similarities.topk(top_k)

        results = []
        for score, idx in zip(best_scores, best_indices):
            filename = self.image_paths[idx]

            # Buat path publik yang bisa dipakai Laravel
            public_path = f"storage/images/{filename}"

            results.append({
                "path": public_path,
                "score": float(score)
            })

        return results
