<?php
// Ortsnamen und Lage auf der Karte: Name|x|y, gruppiert nach Art. Einheit ist ein Rasterfeld (etwa eine Meile),
// x von links (0 bis 9), y von oben (0 bis 13). Feld G7 liegt also bei x 6 bis 7, y 6 bis 7.
// Rasterfelder nach https://gta6.mgn.gg/every-place-on-the-gta-6-map, die Lage innerhalb des Feldes ist geschätzt.
// Eigene Funktion, damit die Variablen beim Einbinden keine gleichnamigen überschreiben.
return (static function (): array {
$out = [];
foreach ([
    'city' => 'Vice City|6.2|6.5;Vice Beach|7.85|6.3',
    'town' => 'Bonanza|4.5|1.35;Grayson|3.65|2.5;Moreau|4.65|2.2;Millport|6.35|2.62;Draper Island|2.6|3.55;Port Gellhorn|2.65|4.5;Ambrosia|5.0|4.4;
        Waning Sands|6.55|4.45;Gellhorn|3.3|5.3;Belville|6.45|5.35;Capri|2.65|6.8;Hamlet|5.5|8.85;Watson Bay|3.8|9.4;Key Lento|5.3|10.75;Southwind|2.95|11.2',
    'county' => 'Lummox County|4.35|2.42;Kelly County|3.65|5.55;Leonard County|6.05|4.12;Vice-Dale County|6.3|7.15;Mariana County|3.75|9.15',
    'park' => 'Mount Kalaga National Park|4.45|2.78;Richard Barebone State Park|6.5|3.75;Grassrivers|4.1|8.25',
    'area' => 'Manifest Canyon|3.6|3.75;Frogswater|3.5|4.25;Vinewood Beach|7.2|4.6;Wild Hog Point|2.3|5.65;Emerald Springs|4.5|5.65;Buckskin Swamp|4.5|6.4;
        Big Pine|3.5|8.15;Pelican Valley|4.6|9.35;Leaf Links|7.3|5.15',
    'district' => 'Decor District|6.75|5.75;Stockyard|6.3|5.8;Washington Beach|7.75|5.75;Balsero|5.6|6.65;Rockridge|6.15|6.2;Crosstown|6.5|6.18;Bayside|6.82|6.3;
        La Perle|6.5|6.42;Downtown|6.8|6.62;Little Cuba|6.3|6.8;Ocean Beach|7.85|6.85;Salton|5.4|7.35;Tequesta|6.4|7.4;Tequesta Retreat|6.65|7.7;Southside|5.85|8.1;
        Bluegrass|5.4|8.25;Peacock Bay|6.35|8.2;Peacock Estates|6.4|8.55',
    'island' => 'Featherstone Islands|3.4|1.35;Saint Attaway Islands|4.75|1.03;Frampton Islands|5.8|1.12;Hyde Island|5.8|1.5;Zephyr Islands|2.2|3.25;Little Hardin Island|7.5|3.5;
        Sandbars|1.5|5.2;Crude Islands|1.3|5.8;Oldby Island|7.3|5.45;Penmarch Isle|7.5|5.65;Washington Island|7.3|5.85;Rialto Islands|7.1|6.12;Casanova Island|7.35|6.25;
        Vespucci Island|7.4|6.5;Starfish Island|7.25|6.7;Catalan Island|6.95|6.9;Salton Memorial Island|7.15|6.9;Waxman Island|7.4|6.93;Belpoint|1.75|7.5;Dalton Island|8.4|7.3;
        Bobcat Key|2.5|8.4;Catalan Key|6.8|8.75;Gloriana Key|7.3|8.6;Corsair Key|6.5|9.45;Shoeless Keys|5.95|9.8;Riquezas Keys|1.6|10.5;Abismo Key|4.75|11.15;
        Maroon Key|4.3|11.25;Permit Keys|3.6|11.3;Goose Key|2.45|11.55',
    'landmark' => 'MacAlister Gold Mine|4.15|2.12;Tallaloko Lakeside Resort|5.2|2.72;Father Scrumpy\'s Red Apple Orchard|3.55|3.2;Ambrosia Raceway Park|4.6|3.7;Mount Hailes Country Club|6.4|3.3;
        Wild Hog Airfield|2.6|4.85;Howe Dairy|3.6|4.75;Allied Crystal|4.85|4.7;Ambrosia Rodeo Association|4.65|4.15;Thrillbilly Mud Club|4.25|4.4;Tucker\'s Citrus Farms|4.3|4.8;
        Chateau Cellerica|5.5|4.92;Evergreen Mall of Waning Sands|6.35|4.7;Sabal Palms|6.75|4.85;Gellhorn Raceway|2.75|5.4;Leonida State Prison|3.7|5.85;Cellerica|5.5|5.3;
        Tisha-Wocka Flea Market|5.0|6.6;Fleeca Field|5.8|6.3;FLAM|6.9|6.45;Sahara Arena|6.88|6.75;Breakwater Quarry|3.4|7.3;VCIA|5.65|7.6;Port Vice City|7.3|7.25;
        Henry J Edwards Airport|3.75|8.65;Hamlet Correctional Institution|5.0|8.75;Paradise RV Park|4.5|8.75;Sahara Network Data Center|4.6|8.4;Courtland Park|6.65|8.1;
        Vice City Oceanarium|6.85|8.35;Boone Speedway|4.3|9.1;T.H. Power Station|5.65|9.25;Mile Zero Air Station|2.6|11.35',
    'sea' => 'Atlantic Ocean|8.45|4.5;Gulf of Leonida|.75|8.5;Leonida Straits|2.6|12.4',
    'water' => 'Okchiloha Bay|3.5|1.7;Partridge Bay|5.45|1.72;San Malo Bay|2.65|2.5;Lake Tallaloko|5.6|2.55;Millport Basin|6.82|2.35;Draper Bay|2.15|4.15;Lake Leonida|5.6|4.5;
        Borrachero Sound|1.75|5.45;Capri Sound|1.75|6.5;Tortoise Lake|2.88|6.3;Bobcat Bight|2.5|7.55;Three Toe Lake|4.5|7.4;Catalan Bay|7.25|7.75;Tola Bay|3.12|8.7;
        Leonida Bay|3.25|9.75;Gullet Marsh|4.9|9.1;Wetman Bay|4.3|9.92;Peregrine Bay|5.4|9.65;Cottonmouth Lake|4.85|9.85;Gambit Bay|5.85|10.45;
        Moreau River|5.06|1.95;Emerald River|4.0|5.25;Burial Creek|3.4|6.4;Nehrling River|3.6|7.7;Pelican River|4.4|9.5',
] as $kind => $list) {
    foreach (explode(';', $list) as $p) {
        [$n, $x, $y] = explode('|', trim($p));
        $out[] = [$n, (float) $x, (float) $y, $kind];
    }
}
return $out;
})();
