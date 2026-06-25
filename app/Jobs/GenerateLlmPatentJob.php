<?php

namespace App\Jobs;

use App\Models\PatentLlmDraft;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GenerateLlmPatentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 1800;

    public int $tries = 1;

    public function __construct(public int $draftId) {}

    public function handle(): void
    {
        $draft = PatentLlmDraft::find($this->draftId);
        if (! $draft) return;

        $payload = [
            'idea'         => $draft->idea,
            'model'        => $draft->model,
            'patent_type'  => $draft->patent_type,
            'target_pages' => $draft->target_pages ?? 20,
        ];

        $response = Http::withToken(config('services.patent_llm_api.token'))
            ->connectTimeout(10)
            ->timeout(1800)
            ->acceptJson()
            ->post(rtrim(config('services.patent_llm_api.url'), '/').'/generate', $payload)
            ->throw()
            ->json();

        $imagePaths = [];
        foreach ($response['images'] ?? [] as $image) {
            $filename = basename($image['filename'] ?? 'fig.png');
            $relative = "patents-llm/{$draft->id}/{$filename}";
            Storage::disk('public')->put($relative, base64_decode($image['content_base64']));
            $imagePaths[] = $relative;
        }

        $draft->update([
            'task_id'       => $response['task_id'] ?? $draft->task_id,
            'patent_data'   => $response['patent_data'] ?? null,
            'image_paths'   => $imagePaths,
            'prior_art'     => $response['prior_art'] ?? [],
            'run_summary'   => $response['run_summary'] ?? null,
            'figures_count' => count($imagePaths),
            'status'        => 'completed',
            'error'         => null,
        ]);
    }

    public function failed(Throwable $e): void
    {
        Log::error('GenerateLlmPatentJob failed', ['draft_id' => $this->draftId, 'error' => $e->getMessage()]);

        $draft = PatentLlmDraft::find($this->draftId);
        if (! $draft) return;

        $draft->update([
            'status' => 'failed',
            'error'  => $e->getMessage(),
        ]);
    }
}
