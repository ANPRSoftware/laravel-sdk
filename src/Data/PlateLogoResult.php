<?php

namespace Anpr\LaravelSdk\Data;

/** The edited JPEG returned when a plate is replaced with a logo. */
final class PlateLogoResult
{
    /**
     * @param  string                 $image    JPEG bytes
     * @param  array<string, string>  $headers  Response headers, lower-cased names
     */
    public function __construct(
        public readonly string $image,
        public readonly array $headers = [],
    ) {}

    /** Read a response header such as `X-Plate-Bbox` or `X-Logo-Size`. */
    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    /** True when part of the logo fell outside the plate and was cut off. */
    public function logoClipped(): bool
    {
        return $this->header('X-Logo-Clipped') === '1';
    }

    /** Write the image to disk. Returns false on failure. */
    public function save(string $path): bool
    {
        return file_put_contents($path, $this->image) !== false;
    }

    public function __toString(): string
    {
        return $this->image;
    }
}
