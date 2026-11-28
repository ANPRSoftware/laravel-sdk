<?php

namespace Anpr\LaravelSdk\Contracts;

interface TransportInterface
{
    /**
     * Send an authenticated multipart POST with an image upload.
     *
     * @param  array<string, mixed>  $params  Custom metadata, sent as the JSON `params` form field
     * @param  array<string, mixed>  $query   Query-string options
     * @return array<string, mixed>  Decoded JSON response
     */
    public function postMultipart(string $uri, mixed $image, array $params = [], array $query = []): array;

    /**
     * Send an authenticated multipart POST with several files and receive a binary response.
     *
     * @param  array<string, mixed>  $files   Form field name => image
     * @param  array<string, mixed>  $fields  Additional form fields
     * @return array{body: string, headers: array<string, string>}
     */
    public function postFiles(string $uri, array $files, array $fields = []): array;

    /**
     * Send an authenticated GET request.
     *
     * @return array<string, mixed>  Decoded JSON response
     */
    public function get(string $uri, array $query = []): array;

    /**
     * Send an unauthenticated GET request (public endpoints).
     *
     * @return array<string, mixed>  Decoded JSON response
     */
    public function getPublic(string $uri): array;
}
