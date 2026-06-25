<?php

namespace App\Http\Controllers;

use App\Jobs\GeneratePatentJob;
use App\Models\PatentDraft;
use App\Services\PatentDocxService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PatentDraftController extends Controller
{
    private const FIELD_MAP = [
        'title'                          => 'judul_invensi',
        'technical_field'                => 'bidang_teknik_invensi',
        'background'                     => 'latar_belakang_masalah',
        'summary_of_invention'           => 'uraian_singkat_invensi',
        'brief_description_of_drawings'  => 'uraian_singkat_gambar',
        'detailed_description'           => 'uraian_lengkap_invensi',
        'claims'                         => 'klaim',
        'abstract'                       => 'abstrak',
    ];

    public function __construct(private readonly PatentDocxService $patentService) {}

    public function index()
    {
        $drafts = PatentDraft::latest()->paginate(10);

        return view('patents.index', compact('drafts'));
    }

    public function create()
    {
        return view('patents.create');
    }

    public function store(Request $request)
    {
        $patentTypes = ['Sistem','Proses','Metode','Alat','Peralatan','Komposisi','Formula','Sistem dan Metode','Peralatan dan Metode','Metode dan Komposisi','Alat dan Metode','Alat dan Proses','Peralatan dan Proses','Sistem dan Alat','Sistem dan Peralatan'];

        $validated = $request->validate([
            'idea'        => ['required', 'string', 'max:5000'],
            'prior_art'   => ['required', 'string', 'max:50000'],
            'patent_type' => ['required', 'string', 'in:'.implode(',', $patentTypes)],
        ], [
            'idea.required'        => 'Ide invensi wajib diisi.',
            'prior_art.required'   => 'Prior art wajib diisi.',
            'patent_type.required' => 'Tipe paten wajib dipilih.',
            'patent_type.in'       => 'Tipe paten tidak valid.',
        ]);

        $draft = PatentDraft::create([
            'session_id' => $request->session()->getId(),
            'idea'       => $validated['idea'],
            'prior_art'  => $validated['prior_art'],
            'status'     => 'processing',
        ]);

        GeneratePatentJob::dispatch($draft->id, $validated['patent_type']);

        return redirect()->route('patents.show', $draft);
    }

    public function show(PatentDraft $patent)
    {
        return view('patents.show', ['draft' => $patent]);
    }

    public function update(Request $request, PatentDraft $patent)
    {

        $rules = array_fill_keys(array_keys(self::FIELD_MAP), ['nullable', 'string']);
        $validated = $request->validate($rules);

        $patentData = $patent->patent_data ?? [];
        foreach ($validated as $key => $value) {
            $patentData[$key] = $value ?? '';
        }

        $patent->update(['patent_data' => $patentData]);

        return redirect()->route('patents.show', $patent)->with('status', 'Tersimpan.');
    }

    public function retry(PatentDraft $patent)
    {
        if ($patent->status !== 'failed') {
            return redirect()->route('patents.show', $patent);
        }

        $patent->update(['status' => 'processing', 'error' => null]);
        GeneratePatentJob::dispatch($patent->id);

        return redirect()->route('patents.show', $patent);
    }

    public function download(Request $request, PatentDraft $patent): BinaryFileResponse
    {
        abort_unless($patent->status === 'completed' && $patent->patent_data, 404);

        $rules = array_fill_keys(array_keys(self::FIELD_MAP), ['nullable', 'string']);
        $overrides = $request->isMethod('get') ? [] : $request->validate($rules);

        $data = [];
        foreach (self::FIELD_MAP as $src => $dst) {
            $value = \array_key_exists($src, $overrides)
                ? ($overrides[$src] ?? '')
                : ($patent->patent_data[$src] ?? '');
            $data[$dst] = (string) $value;
        }

        $imagePaths = [];
        foreach ((array) ($patent->image_paths ?? []) as $relative) {
            if (!is_string($relative) || $relative === '') continue;
            $abs = Storage::disk('public')->path($relative);
            if (is_file($abs)) $imagePaths[] = $abs;
        }

        try {
            $this->patentService->cleanupOldFiles();
            $filePath = $this->patentService->generate($data, $imagePaths);

            $judulRaw = $patent->patent_data['title'] ?? ('draft_'.$patent->id);
            $judul    = preg_replace('/[^a-zA-Z0-9_\-]/', '_', substr($judulRaw, 0, 50));
            $filename = 'Deskripsi_Paten_'.$judul.'.docx';

            return response()->download($filePath, $filename, [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ])->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            Log::error('Patent draft download failed: '.$e->getMessage());
            abort(500, 'Gagal membuat dokumen.');
        }
    }
}
