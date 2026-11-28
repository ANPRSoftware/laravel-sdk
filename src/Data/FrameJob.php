<?php

namespace Anpr\LaravelSdk\Data;

use Anpr\LaravelSdk\Data\Concerns\HasData;

/**
 * A frame submitted for background processing: `job_id`, `status`, `error`, ...
 *
 * Status is one of queued, processing, done, superseded, failed.
 */
final class FrameJob implements \JsonSerializable
{
    use HasData;

    public function __construct(
        private readonly array $data,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public function isDone(): bool
    {
        return $this->result() !== null;
    }

    /** Still waiting for, or being handled by, a worker. */
    public function isPending(): bool
    {
        return ! $this->isDone() && in_array($this->data['status'] ?? null, ['queued', 'processing'], true);
    }

    public function isFailed(): bool
    {
        return ($this->data['status'] ?? null) === 'failed';
    }

    /** Replaced by a newer frame from the same camera; never processed or billed. */
    public function isSuperseded(): bool
    {
        return ($this->data['status'] ?? null) === 'superseded';
    }

    /** The detection, once processed. Null while the job is pending, failed or superseded. */
    public function result(): ?DetectionResult
    {
        if (isset($this->data['result']) && is_array($this->data['result'])) {
            return DetectionResult::fromArray($this->data['result']);
        }

        // With the `wait` option the API answers with the detection itself.
        if (isset($this->data['plates'])) {
            return DetectionResult::fromArray($this->data);
        }

        return null;
    }
}
