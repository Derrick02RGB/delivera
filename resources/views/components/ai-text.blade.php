@props(['text' => ''])

@php
    $escaped = e((string) $text);
    $lines = preg_split("/\r\n|\n|\r/", $escaped);
    $formatted = array_map(function (string $line): string {
        $line = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $line);
        $line = preg_replace('/\*(.+?)\*/', '<em>$1</em>', $line);
        if (str_starts_with($line, '- ')) {
            return '<div style="padding-left:10px;">• '.substr($line, 2).'</div>';
        }

        return $line === '' ? '<div style="height:6px;"></div>' : '<div>'.$line.'</div>';
    }, $lines ?: []);
@endphp
<div {{ $attributes->merge(['class' => 'ai-rich-text']) }}>{!! implode('', $formatted) !!}</div>
