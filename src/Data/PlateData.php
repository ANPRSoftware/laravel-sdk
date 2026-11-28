<?php

namespace Anpr\LaravelSdk\Data;

use Anpr\LaravelSdk\Data\Concerns\HasData;

/**
 * One detected plate: `plate_id`, `car_id`, `detection_confidence`, `source`,
 * plus the typed `text`, `attributes`, `position`, `quality` and `uk` objects.
 */
final class PlateData implements \JsonSerializable
{
    use HasData {
        __get as private getData;
    }

    private array $data;

    public readonly PlateText $text;
    public readonly PlateAttributes $attributes;
    public readonly ?PlatePosition $position;
    public readonly ?PlateQuality $quality;

    /** Present on UK plates only. */
    public readonly ?UkMark $uk;

    public function __construct(array $data)
    {
        $this->text = PlateText::fromArray($data['text'] ?? []);
        $this->attributes = PlateAttributes::fromArray($data['attributes'] ?? []);
        $this->position = isset($data['position'])
            ? PlatePosition::fromArray($data['position'])
            : null;
        $this->quality = isset($data['quality'])
            ? PlateQuality::fromArray($data['quality'])
            : null;
        $this->uk = isset($data['uk'])
            ? UkMark::fromArray($data['uk'])
            : null;

        $this->data = $data;
    }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public function __get(string $name): mixed
    {
        // The API renamed `confidence` to `detection_confidence`; keep the old name readable.
        if ($name === 'confidence' && ! array_key_exists('confidence', $this->data)) {
            return $this->data['detection_confidence'] ?? null;
        }

        return $this->getData($name);
    }

    public function isUk(): bool
    {
        return $this->attributes->country === 'uk';
    }
}
