<!DOCTYPE html>
<html>
<head>
    <title>AI Image Search</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-5">
    <div class="container">
        <h3>🔍 Cari Gambar Menggunakan AI</h3>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <form action="{{ route('search.process') }}" method="POST" enctype="multipart/form-data" class="mt-4">
            @csrf
            <div class="mb-3">
                <label for="image" class="form-label">Upload Gambar untuk Pencarian</label>
                <input type="file" name="image" id="image" class="form-control" required>
            </div>
            <button class="btn btn-primary">Cari Gambar Mirip</button>
        </form>
    </div>
</body>
</html>
