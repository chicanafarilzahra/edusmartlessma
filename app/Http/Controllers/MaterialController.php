<?php

namespace App\Http\Controllers;

use App\Models\Material;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class MaterialController extends Controller
{
    public function show(int $id): View|RedirectResponse
    {
        $user = auth()->user();
        if (!$user || !$user->hasActiveSubscription()) {
            return redirect()->route('siswa.pembayaran')
                ->with('error', 'Akses materi dikunci. Aktifkan langganan bulanan Rp 30.000 terlebih dahulu.');
        }

        $material = Material::query()
            ->with(['questions'])
            ->findOrFail($id);

        $videoEmbedUrl = $material->youtube_embed_url;
        $pptUrl = $this->resolveFileUrl($material->ppt_file ?: $material->file_path);

        return view('material.show', [
            'material' => $material,
            'videoEmbedUrl' => $videoEmbedUrl,
            'pptUrl' => $pptUrl,
        ]);
    }

    private function resolveFileUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        return asset('storage/' . ltrim($path, '/'));
    }
}

