<?php

namespace App\Jobs;

use App\Enums\TaskStatus;
use App\Models\SubTask;
use App\Models\Video;
use App\Services\Server\ServerConfigService;
use App\Services\TaskService;
use Carbon\Carbon;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

#[DeleteWhenMissingModels]
class EmbedUidInMetadata extends ManagedSubTask {
    protected string $filePath;

    protected string $uuid;

    protected int $videoId;

    public $timeout = 86400;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(string $filePath, string $uuid, int $taskId, $videoId = null) {
        $this->filePath = $filePath;
        $this->uuid = $uuid;
        $this->videoId = $videoId;

        $subTask = SubTask::create(['task_id' => $taskId, 'status' => TaskStatus::PENDING, 'name' => 'Embed UID in video file ' . basename(dirname($filePath)) . '/' . basename($filePath)]);

        $this->taskId = $taskId;
        $this->subTaskId = $subTask->id;
    }

    /**
     * Execute the job.
     */
    public function handle(TaskService $taskService, ServerConfigService $config): void {
        if (! $this->beginSubTask($taskService, "Adding uuid to $this->filePath")) {
            return;
        }

        try {
            $summary = $this->handleEmbed($config);
            $task = $this->completeSubTask($taskService, $summary);

            if ($this->videoId) {
                Video::where('id', $this->videoId)->update(['uuid' => $this->uuid]);
            }

            if ($this->batch()) {
                return;
            }

            // Update the parent task if this was dispatched and not batched

            // Task not found or there are still pending tasks
            if (! $task || $task->sub_tasks_pending != 0) {
                return;
            }
            $status = $task->sub_tasks_complete < $task->sub_tasks_total ? TaskStatus::INCOMPLETE : TaskStatus::COMPLETED;
            $ended_at = now();

            $started_at = $task->started_at ? Carbon::parse($task->started_at) : null;
            $duration = $started_at ? (int) $ended_at->diffInSeconds($started_at) : 0;

            $taskService->updateTask($task->id, [
                'status' => $status,
                'ended_at' => $ended_at,
                'duration' => $duration < 0 ? $duration * -1 : $duration,
            ], $status === TaskStatus::COMPLETED);
        } catch (\Throwable $th) {
            dump($th->getMessage());
            $this->failSubTask($taskService, $th);
            if ($this->batch()) {
                // Batch error handling is in the job service
                throw $th;
            }
            $taskService->updateTask($this->taskId, ['status' => TaskStatus::FAILED], true);
            Log::error('Task Failed', ['task_id' => $this->taskId, 'subtask_id' => $this->subTaskId, 'error' => $th->getMessage()]);
        }
    }

    private function handleEmbed(ServerConfigService $config) {
        if (! $config->get('uuid_embed')) {
            return 'UUID embed jobs are not enabled';
        }

        $ext = pathinfo($this->filePath, PATHINFO_EXTENSION);

        dump("Adding uuid $this->uuid to $this->filePath with extension $ext");

        if (! file_exists($this->filePath)) {
            dump('UUID Fail file does not exist');
            throw new \Exception('UUID Fail file does not exist');
        }

        if (! uuid_is_valid($this->uuid)) {
            dump('Invalid UUID');
            throw new \Exception('Invalid UUID');
        }

        $tempFilePath = $this->filePath . '.tmp';

        $formatMap = ['mp4' => 'mp4', 'm4a' => 'mp4', 'mkv' => 'matroska', 'mp3' => 'mp3', 'ogg' => 'opus', 'opus' => 'opus', 'flac' => 'flac'];
        $format = $formatMap[$ext] ?? $ext;

        if ($ext === 'mp4') {
            try {
                $this->addMetadataWithExifTool();

                return ' ExifTool';
            } catch (\Exception $e) {
                dump('ExifTool failed, falling back to ffmpeg: ' . $e->getMessage());
            }
        }

        try {
            $this->addMetadataWithFFMpeg($format, $tempFilePath);
        } finally {
            if (file_exists($tempFilePath)) {
                dump("Cleaning up temporary file: $tempFilePath");
                unlink($tempFilePath);  // delete the temp file
            }
        }

        return ' FFmpeg';
    }

    private function addMetadataWithExifTool() {
        dump('Attempting to add uuid using exiftool');

        $command = [
            'exiftool',
            '-encoder=' . $this->uuid, // ExifTool sucks and can't write a custom tag into files like ffmpeg so I have to use encoder
            '-preserve',
            '-overwrite_original',
            $this->filePath,
        ];

        $process = new Process($command);
        $process->setTimeout(3600);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new \Exception('ExifTool failed: ' . $process->getErrorOutput());
        }

        // nothing to do
        if (strpos($process->getOutput(), 'Nothing to do') !== false) {
            throw new \Exception('ExifTool: Nothing to do, no changes made to the file.');
        }

        dump('ExifTool succeeded in adding uuid');
    }

    private function addMetadataWithFFMpeg($format, $tempFilePath) {
        dump('Fallback to ffmpeg to add uuid');

        $command = [
            'ffmpeg',
            '-i',
            $this->filePath,
            '-map',
            $format === 'opus' ? '0:a' : '0', // remuxing opus with ffmpeg does not support anything other than audio streams, meaning album art is removed
            '-map_metadata',
            '0',
            '-map_chapters',
            '0',
            '-c',
            'copy',
            '-movflags',
            'use_metadata_tags',
            '-metadata',
            "uuid=$this->uuid",
            '-f',
            $format,
            $tempFilePath,
        ];

        $process = new Process($command);
        $process->setTimeout(3600);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        if (! file_exists($tempFilePath)) {
            throw new \RuntimeException(
                "FFmpeg completed successfully, but the output file was not created: {$tempFilePath}"
            );
        }

        $originalModifiedTime = filemtime($this->filePath);

        // Get the original file's timestamps
        if ($originalModifiedTime === false) {
            throw new \RuntimeException(
                "Failed to read the original file's modification time: {$this->filePath}"
            );
        }

        // Replace the original file with the temporary file
        if (! rename($tempFilePath, $this->filePath)) {
            throw new \RuntimeException(
                "Failed to replace original file '{$this->filePath}' with temporary file '{$tempFilePath}'."
            );
        }

        // Restore the original timestamps
        if (! touch($this->filePath, $originalModifiedTime)) {
            throw new \RuntimeException(
                "File was replaced successfully, but failed to restore its modification time: {$this->filePath}"
            );
        }
    }
}

/*
TEST:

Writing to same disk (HDD) vs writing to cache disk (NVME SSD)

File: 3.59 GB 25:37 Minute Long MP4 Recording

=========================
         RESULTS
=========================
Test 1 Cache Disk Method
Write: 1.4006357 sec
Move : 10.0204311 sec
TOTAL: 11.4210668 sec
-------------------------
Test 2 Same Disk Method
Write: 20.4764739 sec
Move : 0.7254721 sec
TOTAL: 21.201946 sec
=========================
*/
