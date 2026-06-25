<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateLlmPatentJob;
use App\Jobs\ResumeLlmPatentFiguresJob;
use App\Models\PatentLlmDraft;
use App\Services\PatentDocxService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PatentLlmDraftController extends Controller
{
    private const FIELD_MAP = [
        'title'                          => 'judul_invensi',
        'technical_field'                => 'bidang_teknik_invensi',
        'background_art'                 => 'latar_belakang_masalah',
        'summary_of_invention'           => 'uraian_singkat_invensi',
        'brief_description_of_drawing'   => 'uraian_singkat_gambar',
        'detailed_description'           => 'uraian_lengkap_invensi',
        'claims'                         => 'klaim',
        'abstract'                       => 'abstrak',
    ];

    private const SUPPORTED_MODELS = ['llama', 'mistral', 'qwen'];

    private const PATENT_TYPES = [
        'Sistem','Proses','Metode','Alat','Peralatan','Komposisi','Formula',
        'Sistem dan Metode','Peralatan dan Metode','Metode dan Komposisi',
        'Alat dan Metode','Alat dan Proses','Peralatan dan Proses',
        'Sistem dan Alat','Sistem dan Peralatan',
    ];

    public function __construct(private readonly PatentDocxService $patentService) {}

    public function index()
    {
        $drafts = PatentLlmDraft::latest()->paginate(10);

        return view('patents-llm.index', compact('drafts'));
    }

    public function create()
    {
        return view('patents-llm.create', [
            'models'      => self::SUPPORTED_MODELS,
            'patentTypes' => self::PATENT_TYPES,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'idea'        => ['required', 'string', 'max:5000'],
            'model'       => ['required', 'string', 'in:'.implode(',', self::SUPPORTED_MODELS)],
            'patent_type' => ['required', 'string', 'in:'.implode(',', self::PATENT_TYPES)],
        ], [
            'idea.required'        => 'Ide invensi wajib diisi.',
            'model.required'       => 'Model wajib dipilih.',
            'model.in'             => 'Model tidak valid.',
            'patent_type.required' => 'Tipe paten wajib dipilih.',
            'patent_type.in'       => 'Tipe paten tidak valid.',
        ]);

        $draft = PatentLlmDraft::create([
            'session_id'   => $request->session()->getId(),
            'idea'         => $validated['idea'],
            'model'        => $validated['model'],
            'patent_type'  => $validated['patent_type'],
            'target_pages' => 20,
            'status'       => 'processing',
        ]);

        GenerateLlmPatentJob::dispatch($draft->id);

        return redirect()->route('patents-llm.show', $draft);
    }

    public function show(PatentLlmDraft $patent)
    {
        return view('patents-llm.show', ['draft' => $patent]);
    }

    public function update(Request $request, PatentLlmDraft $patent)
    {
        $rules = array_fill_keys(array_keys(self::FIELD_MAP), ['nullable', 'string']);
        $validated = $request->validate($rules);

        $patentData = $patent->patent_data ?? [];
        foreach ($validated as $key => $value) {
            $patentData[$key] = $value ?? '';
        }

        $patent->update(['patent_data' => $patentData]);

        return redirect()->route('patents-llm.show', $patent)->with('status', 'Tersimpan.');
    }

    public function retry(PatentLlmDraft $patent)
    {
        if ($patent->status !== 'failed') {
            return redirect()->route('patents-llm.show', $patent);
        }

        $patent->update(['status' => 'processing', 'error' => null]);
        GenerateLlmPatentJob::dispatch($patent->id);

        return redirect()->route('patents-llm.show', $patent);
    }

    public function resumeFigures(PatentLlmDraft $patent)
    {
        if (! $patent->task_id) {
            return back()->withErrors([
                'msg' => 'Draft ini tidak punya task_id — tidak bisa di-resume. Generate ulang dari awal.',
            ]);
        }

        if ($patent->status !== 'completed') {
            return back()->withErrors(['msg' => 'Resume hanya bisa dijalankan setelah generate selesai.']);
        }

        $patent->update(['status' => 'resuming', 'error' => null]);
        ResumeLlmPatentFiguresJob::dispatch($patent->id);

        return redirect()->route('patents-llm.show', $patent)
            ->with('status', 'Resume figures sedang diproses…');
    }

    public function download(Request $request, PatentLlmDraft $patent): BinaryFileResponse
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
            Log::error('Patent LLM draft download failed: '.$e->getMessage());
            abort(500, 'Gagal membuat dokumen.');
        }
    }
}
