<?php

namespace App\Jobs;

use App\Models\PatentDraft;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GeneratePatentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 1800;

    public int $tries = 1;

    public function __construct(public int $draftId, public ?string $patentType = null) {}

    public function handle(): void
    {
        $draft = PatentDraft::find($this->draftId);
        if (! $draft) return;

        $payload = [
            'idea'          => $draft->idea,
            'prior_art'     => $draft->prior_art,
            'target_pages'  => 25,
            'approach'      => 'single',
            'resume_task_id' => $draft->manus_task_id,
            'patent_type'   => $this->patentType,
        ];

        $response = Http::withToken(config('services.patent_api.token'))
            ->connectTimeout(10)
            ->timeout(1800)
            ->acceptJson()
            ->post(rtrim(config('services.patent_api.url'), '/').'/generate', $payload)
            ->throw()
            ->json();

        $imagePaths = [];
        foreach ($response['images'] ?? [] as $image) {
            $filename = basename($image['filename'] ?? 'fig.png');
            $relative = "patents/{$draft->id}/{$filename}";
            Storage::disk('public')->put($relative, base64_decode($image['content_base64']));
            $imagePaths[] = $relative;
        }

        $draft->update([
            'manus_task_id' => $response['task_id'] ?? $draft->manus_task_id,
            'patent_data'   => $response['patent_data'] ?? null,
            'image_paths'   => $imagePaths,
            'credits_note'  => $response['credits_note'] ?? null,
            'status'        => 'completed',
            'error'         => null,
        ]);
    }

    public function failed(Throwable $e): void
    {
        Log::error('GeneratePatentJob failed', ['draft_id' => $this->draftId, 'error' => $e->getMessage()]);

        $draft = PatentDraft::find($this->draftId);
        if (! $draft) return;

        $draft->update([
            'status' => 'failed',
            'error'  => $e->getMessage(),
        ]);
    }
}
