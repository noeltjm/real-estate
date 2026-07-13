<?php

namespace App\Analytics\Jobs;

use App\Analytics\Models\PageVisit;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RecordPageVisitJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @param  array<string, mixed>  $attributes */
    public function __construct(
        private readonly array $attributes,
    ) {
        $this->onQueue('analytics');
    }

    public function handle(): void
    {
        PageVisit::create($this->attributes);
    }
}
