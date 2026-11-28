<?php

namespace Anpr\LaravelSdk\Data;

use Anpr\LaravelSdk\Data\Concerns\HasData;

/**
 * Response for a pre-cropped plate image: `success`, `confidence`, `cost`, `credits`,
 * `timestamp`, plus the typed `text`, `attributes` and `quality` objects.
 */
final class ReadResult implements \JsonSerializable
{
    use HasData;

    private array $data;

    public readonly PlateText $text;
    public readonly PlateAttributes $attributes;
    public readonly ?PlateQuality $quality;

    public function __construct(array $data)
    {
        $this->text = PlateText::fromArray($data['text'] ?? []);
        $this->attributes = PlateAttributes::fromArray($data['attributes'] ?? []);
        $this->quality = isset($data['quality'])
            ? PlateQuality::fromArray($data['quality'])
            : null;

        $this->data = $data;
    }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }
}
