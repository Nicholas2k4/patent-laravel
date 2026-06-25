<?php

namespace App\Http\Controllers;

use App\Services\PatentDocxService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PatentController extends Controller
{
    public function __construct(
        private readonly PatentDocxService $patentService
    ) {}

    /**
     * Show the patent form.
     */
    public function create()
    {
        return view('patent.form');
    }

    /**
     * Validate input, generate DOCX, and stream it as download.
     */
    public function generate(Request $request): BinaryFileResponse
    {
        $validated = $request->validate([
            'judul_invensi'          => ['required', 'string', 'max:500'],
            'bidang_teknik_invensi'  => ['required', 'string', 'max:5000'],
            'latar_belakang_masalah' => ['required', 'string', 'max:10000'],
            'uraian_singkat_invensi' => ['required', 'string', 'max:10000'],
            'uraian_singkat_gambar'  => ['required', 'string', 'max:5000'],
            'uraian_lengkap_invensi' => ['required', 'string', 'max:20000'],
            'klaim'                  => ['required', 'string', 'max:10000'],
            'abstrak'                => ['required', 'string', 'max:2000'],
            'gambar'                 => ['nullable', 'array', 'max:20'],
            'gambar.*'               => ['file', 'image', 'mimes:png,jpg,jpeg,gif', 'max:8192'],
        ], [
            'judul_invensi.required'          => 'Judul Invensi wajib diisi.',
            'bidang_teknik_invensi.required'  => 'Bidang Teknik Invensi wajib diisi.',
            'latar_belakang_masalah.required' => 'Latar Belakang Masalah wajib diisi.',
            'uraian_singkat_invensi.required' => 'Uraian Singkat Invensi wajib diisi.',
            'uraian_singkat_gambar.required'  => 'Uraian Singkat Gambar wajib diisi.',
            'uraian_lengkap_invensi.required' => 'Uraian Lengkap Invensi wajib diisi.',
            'klaim.required'                  => 'Klaim wajib diisi.',
            'abstrak.required'                => 'Abstrak wajib diisi.',
            'abstrak.max'                     => 'Abstrak tidak boleh lebih dari 2000 karakter (gabungan tidak boleh lebih dari 200 kata).',
            'gambar.max'                      => 'Maksimal 20 gambar dapat diunggah.',
            'gambar.*.image'                  => 'File gambar harus berupa PNG, JPG, JPEG, atau GIF.',
            'gambar.*.mimes'                  => 'File gambar harus berupa PNG, JPG, JPEG, atau GIF.',
            'gambar.*.max'                    => 'Setiap gambar maksimal 8 MB.',
        ]);

        $imagePaths = [];
        $uploadDir  = storage_path('app/temp/uploads');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }
        foreach ($request->file('gambar', []) as $uploaded) {
            if ($uploaded === null || !$uploaded->isValid()) continue;
            $ext  = strtolower($uploaded->getClientOriginalExtension() ?: 'png');
            $name = 'patent_img_' . \Illuminate\Support\Str::uuid() . '.' . $ext;
            $uploaded->move($uploadDir, $name);
            $imagePaths[] = $uploadDir . DIRECTORY_SEPARATOR . $name;
        }

        $fields = collect($validated)->except(['gambar'])->all();

        try {
            // Optionally cleanup old temp files
            $this->patentService->cleanupOldFiles();

            // Generate the file
            $filePath = $this->patentService->generate($fields, $imagePaths);

            // Build a sanitized filename
            $judul   = preg_replace('/[^a-zA-Z0-9_\-]/', '_', substr($validated['judul_invensi'], 0, 50));
            $filename = 'Deskripsi_Paten_' . $judul . '.docx';

            $response = response()->download(
                $filePath,
                $filename,
                [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                ]
            )->deleteFileAfterSend(true); // auto-delete temp file after download

            foreach ($imagePaths as $p) {
                @unlink($p);
            }

            return $response;

        } catch (\Exception $e) {
            Log::error('Patent DOCX generation failed: ' . $e->getMessage());
            foreach ($imagePaths as $p) {
                @unlink($p);
            }
            return back()
                ->withInput()
                ->withErrors(['error' => 'Gagal membuat dokumen. Silakan coba lagi.']);
        }
    }
}
