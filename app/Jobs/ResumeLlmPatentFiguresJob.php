<?php

namespace App\Jobs;

use App\Models\PatentLlmDraft;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ResumeLlmPatentFiguresJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 900;
    public int $tries = 5;
    public array $backoff = [60, 300, 900, 1800, 3600];

    public function __construct(public int $draftId) {}

    public function middleware(): array
    {
        return [(new WithoutOverlapping($this->draftId))->expireAfter(900)];
    }

    public function handle(): void
    {
        $draft = PatentLlmDraft::find($this->draftId);
        if (! $draft) return;

        if (! $draft->task_id) {
            $draft->update([
                'status' => 'failed',
                'error'  => 'Tidak ada task_id — tidak bisa resume figures. Generate ulang dari awal.',
            ]);
            return;
        }

        $draft->update(['status' => 'resuming']);

        $response = Http::withToken(config('services.patent_llm_api.token'))
            ->connectTimeout(10)
            ->timeout(900)
            ->acceptJson()
            ->post(rtrim(config('services.patent_llm_api.url'), '/').'/resume-figures', [
                'task_id' => $draft->task_id,
            ])
            ->throw()
            ->json();

        $relativeDir = "patents-llm/{$draft->id}";
        Storage::disk('public')->deleteDirectory($relativeDir);

        $imagePaths = [];
        foreach ($response['images'] ?? [] as $image) {
            $filename = basename($image['filename'] ?? 'fig.png');
            $relative = "{$relativeDir}/{$filename}";
            Storage::disk('public')->put($relative, base64_decode($image['content_base64']));
            $imagePaths[] = $relative;
        }

        $draft->update([
            'patent_data'   => $response['patent_data'] ?? $draft->patent_data,
            'prior_art'     => $response['prior_art'] ?? $draft->prior_art,
            'image_paths'   => $imagePaths,
            'run_summary'   => $response['run_summary'] ?? $draft->run_summary,
            'figures_count' => \count($imagePaths),
            'status'        => 'completed',
            'error'         => null,
        ]);
    }

    public function failed(Throwable $e): void
    {
        Log::error('ResumeLlmPatentFiguresJob failed', [
            'draft_id' => $this->draftId,
            'error'    => $e->getMessage(),
        ]);

        $draft = PatentLlmDraft::find($this->draftId);
        if (! $draft) return;

        $draft->update([
            'status' => 'completed',
            'error'  => $e->getMessage(),
        ]);
    }
}
