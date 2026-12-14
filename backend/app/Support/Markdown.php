<?php

namespace App\Support;

class Markdown
{
    public static function toHtml(string $markdown): string
    {
        $blocks = [];
        $text = preg_replace_callback('/```(\w+)?\n(.*?)```/s', function ($match) use (&$blocks) {
            $lang = htmlspecialchars($match[1] ?: 'text', ENT_QUOTES, 'UTF-8');
            $code = htmlspecialchars(rtrim($match[2]), ENT_QUOTES, 'UTF-8');
            $blocks[] = '<pre class="code"><code class="lang-'.$lang.'">'.$code.'</code></pre>';

            return '%%BLOCK'.(count($blocks) - 1).'%%';
        }, $markdown);

        $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/^### (.+)$/m', '<h3>$1</h3>', $text);
        $text = preg_replace('/^## (.+)$/m', '<h2>$1</h2>', $text);
        $text = preg_replace('/^# (.+)$/m', '<h1>$1</h1>', $text);
        $text = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);
        $text = preg_replace('/`([^`]+)`/', '<code>$1</code>', $text);
        $text = preg_replace('/\[(.+?)\]\((https?:\/\/[^\s)]+)\)/', '<a href="$2">$1</a>', $text);

        $lines = preg_split("/\r\n|\n|\r/", $text);
        $html = '';
        $list = null;
        $paragraph = [];

        $flush = function () use (&$paragraph, &$html) {
            if ($paragraph) {
                $html .= '<p>'.implode(' ', $paragraph).'</p>';
                $paragraph = [];
            }
        };

        foreach ($lines as $line) {
            if (preg_match('/^%%BLOCK(\d+)%%$/', trim($line), $match)) {
                $flush();
                if ($list) {
                    $html .= $list === 'ul' ? '</ul>' : '</ol>';
                    $list = null;
                }
                $html .= $blocks[(int) $match[1]];
                continue;
            }
            if (preg_match('/^<(h[1-3])>/', $line)) {
                $flush();
                if ($list) {
                    $html .= $list === 'ul' ? '</ul>' : '</ol>';
                    $list = null;
                }
                $html .= $line;
                continue;
            }
            if (preg_match('/^\s*[-*] (.+)/', $line, $match)) {
                $flush();
                if ($list !== 'ul') {
                    if ($list) {
                        $html .= '</ol>';
                    }
                    $html .= '<ul>';
                    $list = 'ul';
                }
                $html .= '<li>'.$match[1].'</li>';
                continue;
            }
            if (preg_match('/^\s*\d+\. (.+)/', $line, $match)) {
                $flush();
                if ($list !== 'ol') {
                    if ($list) {
                        $html .= '</ul>';
                    }
                    $html .= '<ol>';
                    $list = 'ol';
                }
                $html .= '<li>'.$match[1].'</li>';
                continue;
            }
            if (trim($line) === '') {
                $flush();
                if ($list) {
                    $html .= $list === 'ul' ? '</ul>' : '</ol>';
                    $list = null;
                }
                continue;
            }
            if ($list) {
                $html .= $list === 'ul' ? '</ul>' : '</ol>';
                $list = null;
            }
            $paragraph[] = $line;
        }
        $flush();
        if ($list) {
            $html .= $list === 'ul' ? '</ul>' : '</ol>';
        }

        return $html;
    }
}
