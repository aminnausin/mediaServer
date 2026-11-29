<?php

namespace App\Jobs\Metadata;

use App\Enums\HardwareType;
use App\Enums\TaskStatus;
use App\Exceptions\FFmpegException;
use App\Exceptions\StoryboardNotSupportedException;
use App\Jobs\ManagedSubTask;
use App\Models\Metadata;
use App\Models\Storyboard;
use App\Models\SubTask;
use App\Services\FFmpeg\FFmpegCommandBuilder;
use App\Services\FFmpeg\FFmpegService;
use App\Services\Hardware\HardwareDecodeSupport;
use App\Services\Images\Storyboard\StoryboardOptions;
use App\Services\TaskService;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class GenerateStoryboard extends ManagedSubTask {
    protected string $filePath;

    protected string $uuid;

    public int $tries = 1;

    public int $backoff = 0;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(string $filePath, string $uuid, int $taskId) {
        $this->filePath = $filePath;
        $this->uuid = $uuid;

        $subTask = SubTask::create([
            'task_id' => $taskId,
            'status' => TaskStatus::PENDING,
            'name' => 'Generate storyboard for ' . basename(dirname($filePath)) . '/' . basename($filePath),
            'reference_uuid' => $uuid,
            'reference_type' => Storyboard::class,
        ]);

        $this->taskId = $taskId;
        $this->subTaskId = $subTask->id;
    }

    /**
     * Execute the job.
     */
    public function handle(TaskService $taskService, FFmpegCommandBuilder $builder, FFmpegService $ffmpeg): void {
        if (! $this->beginSubTask($taskService, "Generating storyboard for $this->filePath")) {
            return;
        }

        try {
            $summary = $this->handleGenerateStoryboard($builder, $ffmpeg);
            $this->completeSubTask($taskService, $summary);
        } catch (StoryboardNotSupportedException $th) {
            $this->skipSubTask($taskService, 'Skipped: ' . $th->getMessage());
            $this->updateStoryboardScannedAt(now());
        } catch (\Throwable $th) {
            Log::warning('Storyboard generation failed', [
                'uuid' => $this->uuid,
                'file' => basename($this->filePath),
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString(),
            ]);

            $this->updateStoryboardScannedAt(null);
            $this->failSubTask($taskService, $th);
            // Don't stop subsequent jobs if this one fails (so don't throw)
            if ($this->batch()->totalJobs === 1) {
                throw $th;
            } // Throw on reset storyboard which is for one file
        }
    }

    private function handleGenerateStoryboard(FFmpegCommandBuilder $builder, FFmpegService $ffmpeg): string {
        $metadata = Metadata::with('video')->where('uuid', $this->uuid)->firstOrFail();

        if (! $metadata->video) {
            throw new FileNotFoundException("No video found for metadata: {$this->uuid}");
        }

        $outputDir = 'metadata/metadata/' . Metadata::buildMetadataDirectory($metadata) . '/storyboard';

        $publicDisk = Storage::disk('public');
        $publicDisk->makeDirectory($outputDir);

        $filePath = $publicDisk->path(str_replace('storage/', '', $metadata->video->path));

        if (! file_exists($filePath)) {
            throw new FileNotFoundException("File not found: {$filePath}");
        }

        $start = microtime(true);

        $options = StoryboardOptions::fromMetadata($metadata);
        $hw = $builder->resolveStoryboardHardware($options);

        $outputPattern = $publicDisk->path($outputDir) . '/%d.jpg';

        try {
            $rawCommand = $ffmpeg->run($builder->storyboard($filePath, $outputPattern, $options), 2400, 'Storyboard')->command;
        } catch (FFmpegException $th) {
            if ($hw === HardwareType::CPU) {
                throw $th;
            }

            Log::warning('Hardware accelerated storyboard generation failed, retrying on CPU', [
                'uuid' => $this->uuid,
                'file' => basename($this->filePath),
                'hardware' => $hw->label(),
            ]);

            $rawCommand = $ffmpeg->run($builder->storyboard($filePath, $outputPattern, $options, true), 2400, 'Storyboard')->command;

            HardwareDecodeSupport::markUnsupported($hw, $options->stream);
        }

        $timeElapsed = round(microtime(true) - $start, 2);

        $sheets = $publicDisk->files($outputDir);
        $sheetCount = count($sheets);

        if ($sheetCount === 0) {
            throw new FFmpegException('FFmpeg produced no output files');
        }

        DB::transaction(function () use ($options, $timeElapsed, $rawCommand, $outputDir) {
            Storyboard::updateOrCreate(['metadata_uuid' => $this->uuid], [
                'tile_rows' => $options->rows,
                'tile_cols' => $options->cols,
                'tile_width' => $options->width,
                'tile_height' => $options->height,
                'tile_count' => $options->tileCount,
                'interval_seconds' => 1 / $options->fps,
                'modified_at' => now(),
                'generation_time' => $timeElapsed,
                'command' => $rawCommand,
                'path' => $outputDir,
            ]);

            $this->updateStoryboardScannedAt(now());
        });

        return "Generated storyboard for {$this->uuid} in {$timeElapsed}s on " . $hw->label();
    }

    /**
     * Updates storyboard scanned flag on metadata based on the uuid
     *
     * @param  ?Carbon  $time  Timestamp saved to metadata (null on error)
     */
    private function updateStoryboardScannedAt(?Carbon $time) {
        Metadata::where('uuid', $this->uuid)->update([
            'storyboard_scanned_at' => $time,
        ]);
    }
}
