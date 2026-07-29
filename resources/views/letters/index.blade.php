<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Превью писем — {{ $plate }}</title>
    <style>
        :root {
            --accent: #465898;
            --bg: #f0f2f7;
            --card: #fff;
            --line: #d9deea;
            --text: #1f2430;
            --muted: #5c6578;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Georgia, "Times New Roman", serif;
            background: linear-gradient(180deg, #e8ecf6 0%, var(--bg) 220px);
            color: var(--text);
        }
        .wrap {
            max-width: 980px;
            margin: 0 auto;
            padding: 28px 18px 64px;
        }
        h1 {
            margin: 0 0 8px;
            font-size: 1.9rem;
            color: var(--accent);
        }
        .meta {
            color: var(--muted);
            margin-bottom: 24px;
            line-height: 1.5;
        }
        .toc {
            background: var(--card);
            border: 1px solid var(--line);
            padding: 16px 20px;
            margin-bottom: 28px;
        }
        .toc h2 {
            margin: 0 0 10px;
            font-size: 1.1rem;
        }
        .toc ol {
            margin: 0;
            padding-left: 1.3rem;
        }
        .toc a {
            color: var(--accent);
            text-decoration: none;
        }
        .toc a:hover { text-decoration: underline; }
        .letter {
            background: var(--card);
            border: 1px solid var(--line);
            margin-bottom: 28px;
            overflow: hidden;
        }
        .letter-head {
            padding: 14px 18px;
            border-bottom: 1px solid var(--line);
            background: #f7f8fc;
        }
        .letter-head h2 {
            margin: 0 0 6px;
            font-size: 1.15rem;
        }
        .letter-head .subject {
            color: var(--muted);
            font-size: 0.95rem;
        }
        .letter-head code {
            font-family: Consolas, monospace;
            font-size: 0.8rem;
            color: #3a4a7d;
        }
        .letter-body {
            padding: 0;
            background: #fff;
        }
        .letter-body iframe {
            display: block;
            width: 100%;
            min-height: 420px;
            border: 0;
            background: #fff;
        }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Превью писем</h1>
    <div class="meta">
        Источник: <b>{{ $source }}</b>, номер <b>{{ $plate }}</b><br>
        Владелец: {{ $owner }} · {{ $email }}<br>
        Письма не отправляются — только HTML-рендер шаблонов.
    </div>

    <nav class="toc">
        <h2>Варианты ({{ count($letters) }})</h2>
        <ol>
            @foreach($letters as $letter)
                <li><a href="#{{ $letter['id'] }}">{{ $letter['title'] }}</a></li>
            @endforeach
        </ol>
    </nav>

    @foreach($letters as $letter)
        <article class="letter" id="{{ $letter['id'] }}">
            <div class="letter-head">
                <h2>{{ $letter['title'] }}</h2>
                <div class="subject"><b>Subject:</b> {{ $letter['subject'] }}</div>
                <div><code>{{ $letter['id'] }}</code></div>
            </div>
            <div class="letter-body">
                <iframe title="{{ $letter['title'] }}" srcdoc="{{ $letter['html'] }}"></iframe>
            </div>
        </article>
    @endforeach
</div>
</body>
</html>
