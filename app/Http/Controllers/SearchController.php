<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SelectedPhoto;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class SearchController extends Controller
{
    // Halaman utama (upload form)
    public function index()
    {
        return view('search');
    }

    // Kirim gambar ke Python AI service
    public function search(Request $request)
    {
        $request->validate([
            'image' => 'required|image|max:5120' // max 5MB
        ]);

        // Simpan sementara gambar upload user
        $path = $request->file('image')->store('uploads', 'public');

        // Kirim ke Python API (ubah URL sesuai service kamu)
        $response = Http::attach(
            'image',
            fopen(Storage::disk('public')->path($path), 'r'),
            basename($path)
        )->post('http://127.0.0.1:8000/api/search');

        if ($response->failed()) {
            return back()->with('error', 'Gagal terhubung ke AI service');
        }

        $results = $response->json()['results'] ?? [];

        return view('results', compact('results'));
    }

    // Simpan hasil pilihan ke DB
    public function saveSelection(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email',
            'selected_images' => 'required|array|min:1'
        ]);

        SelectedPhoto::create([
            'name' => $request->name,
            'email' => $request->email,
            'selected_images' => $request->selected_images
        ]);

        return redirect()->route('search.form')->with('success', 'Pilihan berhasil disimpan!');
    }
}
