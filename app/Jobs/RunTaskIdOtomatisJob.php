<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Api\PengirimanTaskIDController;

class RunTaskIdOtomatisJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $urlQL;
    protected $tanggal;

    public $timeout = 600;
    public $tries = 1;

    public function __construct(string $urlQL = 'QLJ', ?string $tanggal = null)
    {
        $this->urlQL = $urlQL;
        $this->tanggal = $tanggal;
        $this->onQueue('sync_lokal');
    }

    public function handle(): void
    {
        Log::info("[RunTaskIdOtomatisJob - {$this->urlQL}] START: Running taskID_otomatis in background worker.");
        try {
            $controller = new PengirimanTaskIDController();
            $controller->taskID_otomatis($this->urlQL, $this->tanggal);
            Log::info("[RunTaskIdOtomatisJob - {$this->urlQL}] FINISHED.");
        } catch (\Throwable $e) {
            Log::error("[RunTaskIdOtomatisJob - {$this->urlQL}] ERROR: " . $e->getMessage());
            throw $e;
        }
    }
}
