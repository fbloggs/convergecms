<?php

namespace App\Support;

/**
 * Converts a TipTap/ProseMirror JSON document to safe HTML.
 * Handles all extensions bundled in the CMS (StarterKit, Underline, Link, Image).
 */
class TiptapRenderer
{
    public static function toHtml(array|null $doc): string
    {
        if (empty($doc)) {
            return '';
        }

        return static::renderNode($doc);
    }

    protected static function renderNode(array $node): string
    {
        $children = '';
        foreach ($node['content'] ?? [] as $child) {
            $children .= static::renderNode($child);
        }

        return match ($node['type'] ?? '') {
            'doc'            => $children,
            'paragraph'      => $children !== '' ? "<p>{$children}</p>" : '',
            'heading'        => static::heading($node, $children),
            'bulletList'     => "<ul>{$children}</ul>",
            'orderedList'    => "<ol>{$children}</ol>",
            'listItem'       => "<li>{$children}</li>",
            'blockquote'     => "<blockquote>{$children}</blockquote>",
            'codeBlock'      => static::codeBlock($node, $children),
            'horizontalRule' => '<hr>',
            'hardBreak'      => '<br>',
            'image'          => static::image($node),
            'text'           => static::text($node),
            default          => $children,
        };
    }

    protected static function heading(array $node, string $children): string
    {
        $level = max(1, min(6, (int) ($node['attrs']['level'] ?? 2)));
        return "<h{$level}>{$children}</h{$level}>";
    }

    protected static function codeBlock(array $node, string $children): string
    {
        $lang = htmlspecialchars($node['attrs']['language'] ?? '', ENT_QUOTES);
        $class = $lang ? " class=\"language-{$lang}\"" : '';
        return "<pre><code{$class}>{$children}</code></pre>";
    }

    protected static function image(array $node): string
    {
        $src   = htmlspecialchars($node['attrs']['src']   ?? '', ENT_QUOTES);
        $alt   = htmlspecialchars($node['attrs']['alt']   ?? '', ENT_QUOTES);
        $title = htmlspecialchars($node['attrs']['title'] ?? '', ENT_QUOTES);
        $titleAttr = $title ? " title=\"{$title}\"" : '';
        return "<img src=\"{$src}\" alt=\"{$alt}\"{$titleAttr} class=\"max-w-full rounded\">";
    }

    protected static function text(array $node): string
    {
        $text = htmlspecialchars($node['text'] ?? '', ENT_QUOTES);

        // Apply marks from innermost outward (reverse order)
        foreach (array_reverse($node['marks'] ?? []) as $mark) {
            $text = match ($mark['type']) {
                'bold'      => "<strong>{$text}</strong>",
                'italic'    => "<em>{$text}</em>",
                'underline' => "<u>{$text}</u>",
                'strike'    => "<s>{$text}</s>",
                'code'      => "<code>{$text}</code>",
                'link'      => static::link($mark, $text),
                default     => $text,
            };
        }

        return $text;
    }

    protected static function link(array $mark, string $text): string
    {
        $href   = htmlspecialchars($mark['attrs']['href']   ?? '#', ENT_QUOTES);
        $target = htmlspecialchars($mark['attrs']['target'] ?? '_self', ENT_QUOTES);
        $rel    = $target === '_blank' ? ' rel="noopener noreferrer"' : '';
        return "<a href=\"{$href}\" target=\"{$target}\"{$rel}>{$text}</a>";
    }
}
