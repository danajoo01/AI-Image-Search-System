<!DOCTYPE html>
<html>
<head>
    <title>Hasil Pencarian AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-5">
<div class="container">
    <h3>📸 Hasil Gambar yang Mirip</h3>
    <form action="{{ route('search.save') }}" method="POST" class="mt-4">
        @csrf
        <div class="row">
            @foreach($results as $result)
                <div class="col-md-3 mb-4 text-center">
                    <img src="{{ asset($result['path']) }}" class="img-thumbnail" style="height:180px;object-fit:cover;">
                    <div class="form-check mt-2">
                        <input type="checkbox" name="selected_images[]" value="{{ $result['path'] }}" class="form-check-input">
                        <label class="form-check-label">Pilih</label>
                    </div>
                    <small class="text-muted">Skor: {{ number_format($result['score'] * 100, 1) }}%</small>
                </div>
            @endforeach
        </div>

        <hr>
        <div class="mb-3">
            <label>Nama:</label>
            <input type="text" name="name" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Email:</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <button class="btn btn-success">Simpan Pilihan</button>
        <a href="{{ route('search.form') }}" class="btn btn-secondary">Cari Lagi</a>
    </form>
</div>
</body>
</html>
