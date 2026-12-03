<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class RichContentService
{
    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowElement('img', ['src', 'alt', 'title', 'width', 'height'])
            ->allowElement('iframe', ['src', 'title', 'width', 'height', 'allow', 'allowfullscreen'])
            ->allowElement('pre')
            ->allowElement('code', ['class'])
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowMediaSchemes(['http', 'https']);
        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function sanitize(string $html): string
    {
        $html = $this->sanitizer->sanitize($html);
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8" ?><body>'.$html.'</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        foreach (iterator_to_array($document->getElementsByTagName('iframe')) as $iframe) {
            if (! $iframe instanceof DOMElement || ! $this->isSafeEmbed($iframe->getAttribute('src'))) {
                $iframe->remove();
            }
        }
        $body = $document->getElementsByTagName('body')->item(0);
        if (! $body) {
            return '';
        }
        $output = '';
        foreach ($body->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return trim($output);
    }

    public function embedUrl(string $url): string
    {
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        parse_str($parts['query'] ?? '', $query);
        if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true) && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $query['v'] ?? '')) {
            return 'https://www.youtube-nocookie.com/embed/'.$query['v'];
        }
        if ($host === 'youtu.be' && preg_match('/^[A-Za-z0-9_-]{6,20}$/', trim($parts['path'] ?? '', '/'), $match)) {
            return 'https://www.youtube-nocookie.com/embed/'.$match[0];
        }
        if (in_array($host, ['vimeo.com', 'www.vimeo.com'], true) && preg_match('/^\/(\d+)$/', $parts['path'] ?? '', $match)) {
            return 'https://player.vimeo.com/video/'.$match[1];
        }
        throw ValidationException::withMessages(['url' => ['Only YouTube and Vimeo video URLs are supported.']]);
    }

    private function isSafeEmbed(string $url): bool
    {
        return (bool) preg_match('#^https://(?:www\.youtube-nocookie\.com/embed/[A-Za-z0-9_-]+|player\.vimeo\.com/video/\d+)$#', $url);
    }
}
