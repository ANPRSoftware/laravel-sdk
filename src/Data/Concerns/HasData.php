<?php

namespace Anpr\LaravelSdk\Data\Concerns;

/**
 * Read-only access to a decoded API response.
 *
 * Fields can be read with the API's own snake_case names or with camelCase:
 * `$result->plates_found` and `$result->platesFound` return the same value.
 * Unknown fields return null, so new API fields are available without an SDK update.
 */
trait HasData
{
    public function __get(string $name): mixed
    {
        if (array_key_exists($name, $this->data)) {
            return $this->data[$name];
        }

        return $this->data[self::snake($name)] ?? null;
    }

    public function __isset(string $name): bool
    {
        return isset($this->data[$name]) || isset($this->data[self::snake($name)]);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->__get($key) ?? $default;
    }

    public function toArray(): array
    {
        return $this->data;
    }

    public function jsonSerialize(): array
    {
        return $this->data;
    }

    private static function snake(string $name): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $name));
    }
}
