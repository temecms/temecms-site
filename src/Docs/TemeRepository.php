<?php

/**
 * Teme's public repository as the docs sync reads it: its newest release,
 * the files of that release with their checksums, and one file's text.
 *
 * @package TemecmsSite
 * @since   1.2.0
 * @license MIT
 */

declare(strict_types=1);

namespace Temecms\Site\Docs;

use JsonException;
use RuntimeException;
use Teme\Contracts\Http\HostRefused;
use Teme\Contracts\Http\HttpAnswer;
use Teme\Contracts\Http\OutboundHttp;
use Teme\Contracts\Http\RequestFailed;

/**
 * Reads temecms/teme on GitHub, with no key.
 *
 * @since 1.2.0
 */
final readonly class TemeRepository
{
    private const string API = 'https://api.github.com/repos/temecms/teme';

    private const string RAW = 'https://raw.githubusercontent.com/temecms/teme';

    public function __construct(private OutboundHttp $http) {}

    /**
     * The newest release's tag, such as v4.9.9.
     *
     * @throws RuntimeException when GitHub doesn't say
     *
     * @since 1.2.0
     */
    public function newestRelease(): string
    {
        $tag = $this->json(self::API.'/releases/latest')['tag_name'] ?? null;

        if (! is_string($tag) || preg_match('/^v\d+\.\d+\.\d+$/', $tag) !== 1) {
            throw new RuntimeException('GitHub named no release of Teme.');
        }

        return $tag;
    }

    /**
     * Every file in a release's docs folder, by its path in the repository.
     * The whole repository's list would be larger than a plugin may read.
     *
     * @return array<string, array{sha: string, size: int}>
     *
     * @throws RuntimeException when GitHub doesn't answer, or answers only a part
     *
     * @since 1.2.0
     */
    public function files(string $tag): array
    {
        $answer = $this->json(self::API."/git/trees/{$tag}:docs?recursive=1");

        if (! is_array($answer['tree'] ?? null) || ($answer['truncated'] ?? false) === true) {
            throw new RuntimeException("GitHub didn’t list every guide of {$tag}.");
        }

        $files = [];

        foreach ($answer['tree'] as $entry) {
            if (is_array($entry) && ($entry['type'] ?? null) === 'blob' && is_string($entry['path'] ?? null) && is_string($entry['sha'] ?? null)) {
                $files['docs/'.$entry['path']] = ['sha' => $entry['sha'], 'size' => (int) ($entry['size'] ?? 0)];
            }
        }

        return $files;
    }

    /**
     * One file's text.
     *
     * @throws RuntimeException when it can't be read
     *
     * @since 1.2.0
     */
    public function text(string $tag, string $path): string
    {
        return $this->get(self::address($tag, $path))->body;
    }

    /**
     * Where one file of a release is read from.
     *
     * @since 1.2.0
     */
    public static function address(string $tag, string $path): string
    {
        return self::RAW."/{$tag}/{$path}";
    }

    /**
     * @return array<string, mixed>
     */
    private function json(string $url): array
    {
        try {
            $answer = $this->get($url, ['Accept' => 'application/vnd.github+json'])->json();
        } catch (JsonException) {
            $answer = null;
        }

        return is_array($answer) ? $answer : throw new RuntimeException("GitHub’s answer for {$url} isn’t JSON.");
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function get(string $url, array $headers = []): HttpAnswer
    {
        try {
            $answer = $this->http->get($url, ['User-Agent' => 'temecms-site', ...$headers], 30);
        } catch (HostRefused|RequestFailed $failure) {
            throw new RuntimeException("GitHub didn’t answer for {$url}: {$failure->getMessage()}", previous: $failure);
        }

        return $answer->status === 200 ? $answer : throw new RuntimeException("GitHub answered {$answer->status} for {$url}.");
    }
}
