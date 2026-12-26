<?php
$g = fn(string $q, string $lang) => 'https://news.google.com/rss/search?q=' . rawurlencode($q)
    . ($lang === 'de' ? '&hl=de&gl=DE&ceid=DE:de' : '&hl=en-US&gl=US&ceid=US:en');
return [
    ['Google News: Easter Eggs (deutsch)', $g('"GTA 6" "Easter Egg" when:14d', 'de')],
    ['Google News: Easter Eggs (englisch)', $g('"GTA 6" "easter egg" when:14d', 'en')],
    ['Google News: Cheats (englisch)', $g('"GTA 6" cheat codes when:14d', 'en')],
    ['Google News: Geheimnisse (englisch)', $g('"GTA 6" secret OR hidden location when:14d', 'en')],
    ['Google News: Tipps (deutsch)', $g('"GTA 6" Tipps OR Geheimnis OR Fundorte when:14d', 'de')],
    ['Bing News: Easter Eggs', 'https://www.bing.com/news/search?q=%22GTA+6%22+easter+egg&format=rss'],
    ['Reddit: r/GTA6 Easter Eggs', 'https://www.reddit.com/r/GTA6/search.rss?q=easter+egg&restrict_sr=1&sort=new'],
];
