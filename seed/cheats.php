<?php
// Alle 61 Cheats, Stand PC Gamer 30.11.2026, abgeglichen mit weiteren Listen.
// [Name de, Name en, Code, Freischalten de, Freischalten en, Text de, Text en, Vertrauen]
$pcg = 'https://www.pcgamer.com/games/grand-theft-auto/gta-6-cheats-list/';
$gsp = 'https://www.gamespot.com/articles/all-gta-6-cheats-and-how-to-unlock-them/';
$rant = 'https://gamerant.com/all-grand-theft-auto-vi-gta-6-cheat-codes-list/';
$rows = [
    ['250.000 Dollar', '$250,000', 'URDLULDR', 'Hauptstory abschließen', 'Finish the main story', 'Der einzige bekannte Geld-Cheat: Du bekommst sofort 250.000 Dollar. Einige Quellen nennen als Bedingung stattdessen 250.000 Dollar Umsatz mit Hehlerware.', 'The only known money cheat: you instantly get $250,000. Some sources name $250,000 earned from fenced goods as the condition instead.', 'uneinig'],
    ['Schutzweste', 'Body Armor', 'DULUUUUUDD', '100 Trainingseinheiten absolvieren', 'Complete 100 workouts', 'Gibt dir sofort eine volle Schutzweste.', 'Instantly gives you full body armor.', 'mehrere'],
    ['Volle Munition', 'Max Ammo', 'DURDLLUUDL', '20 Bronzemedaillen oder besser an Schießständen', '20 bronze medals or better at shooting ranges', 'Füllt die Munition aller Waffen auf. Einzelne Quellen nennen 25 Medaillen.', 'Refills ammo for all weapons. Some sources name 25 medals.', 'uneinig'],
    ['Unendlich Munition', 'Infinite Ammo', 'DURDLLUDDD', '25 Silbermedaillen oder besser an Schießständen', '25 silver medals or better at shooting ranges', 'Deine Munition geht nicht mehr aus, nachladen musst du weiterhin.', 'You never run out of ammo, but still have to reload.', 'mehrere'],
    ['Kein Nachladen', 'No Reload', 'DURDLLUDDU', '25 Goldmedaillen an Schießständen', '25 gold medals at shooting ranges', 'Du schießt ohne Pause weiter, das Nachladen entfällt.', 'Keep firing without a break, no reloading needed.', 'mehrere'],
    ['Alle Waffen explosiv', 'All Explosive Weapons', 'RULURULUL', '100 Granaten werfen', 'Throw 100 grenades', 'Alle Waffen verschießen explosive Munition.', 'All weapons fire explosive rounds.', 'mehrere'],
    ['Brandmunition', 'Incendiary Ammo', '', '100 Gegner mit Feuerschaden verbrennen', 'Burn 100 enemies with fire damage', 'Deine Munition setzt Ziele in Brand.', 'Your ammo sets targets on fire.', 'einzeln'],
    ['Explodierende Flaschen', 'Exploding Bottles', 'DULLRDDUL', '100 Molotowcocktails werfen', 'Throw 100 molotovs', 'Geworfene Flaschen explodieren beim Aufprall.', 'Thrown bottles explode on impact.', 'einzeln'],
    ['Explosive Schrotflinte', 'Explosive Shotgun', 'DURDLDURDL', '100 Gegner mit Explosionsschaden treffen', 'Hit 100 enemies with explosive damage', 'Deine Schrotflinte verschießt explosive Munition.', 'Your shotgun fires explosive shells.', 'einzeln'],
    ['Hauners H-AT', 'Hauners H-AT', 'RULURULUU', '100 Fahrzeuge sprengen', 'Blow up 100 vehicles', 'Gibt dir die Hauners H-AT.', 'Gives you the Hauners H-AT.', 'einzeln'],
    ['Attack Force', 'Attack Force', 'DULLRDDUD', '', '', 'Kampf-Cheat. Wie du ihn freischaltest, ist noch nicht gesichert.', 'A combat cheat. How to unlock it is not confirmed yet.', 'einzeln'],
    ['Explodierende Bälle', 'Exploding Balls', 'DULLRDDUR', '', '', 'Geworfene Bälle explodieren. Wie du den Cheat freischaltest, ist noch nicht gesichert.', 'Thrown balls explode. How to unlock the cheat is not confirmed yet.', 'einzeln'],
    ['Vehicle Force', 'Vehicle Force', 'DULLRDLUD', '25 Gegner mit einem Fahrzeug töten', 'Kill 25 enemies with a vehicle', 'Kampf-Cheat rund um Fahrzeuge.', 'A combat cheat built around vehicles.', 'einzeln'],
    ['Fahndungslevel erhöhen', 'Raise Wanted Level', 'LDRDURU', '50-mal einem Fahndungslevel von 3 Sternen entkommen', 'Lose a 3-star wanted level 50 times', 'Erhöht dein Fahndungslevel. Einen Cheat zum Senken gibt es nicht.', 'Raises your wanted level. There is no cheat to lower it.', 'mehrere'],
    ['Heat-Level erhöhen', 'Raise Heat Level', 'LDRDUDU', '25-mal einem Fahndungslevel von 3 Sternen entkommen', 'Lose a 3-star wanted level 25 times', 'Erhöht dein Heat-Level. Nicht mit dem Fahndungslevel verwechseln: Nur die vorletzte Taste ist anders.', 'Raises your heat level. Do not confuse it with the wanted level cheat: only the second to last button differs.', 'mehrere'],
    ['Unbegrenzter Fokus', 'Unlimited Focus', 'DUUDUDUDUR', 'Hauptstory abschließen oder 100 Kopfschüsse', 'Finish the main story or get 100 headshots', 'Der Fokus-Modus läuft nicht mehr ab. Zur Bedingung machen die Quellen verschiedene Angaben.', 'Focus mode no longer runs out. Sources differ on the condition.', 'uneinig'],
    ['Betrunken', 'Drunk', 'ULRUULRULR', '2.500 Dollar für Alkohol ausgeben', 'Spend $2,500 on alcohol', 'Deine Figur ist sofort betrunken. Andere Listen nennen eine abweichende Tastenfolge.', 'Your character is instantly drunk. Other lists give a different sequence.', 'uneinig'],
    ['Kein Fallschaden', 'No Fall Damage', '', '20-mal einen freien Fall aus rund 12 Metern (40 Fuß) überleben', 'Survive a freefall from 40 ft 20 times', 'Stürze schaden dir nicht mehr. Für die Tastenfolge kursieren verschiedene Angaben.', 'Falls no longer hurt you. Different sequences are going around.', 'uneinig'],
    ['Fallschirm', 'Parachute', '', '50 Fallschirm- oder Basejumps aus über 90 Metern (300 Fuß)', 'Complete 50 skydives or base jumps from over 300 ft', 'Gibt dir einen Fallschirm.', 'Gives you a parachute.', 'einzeln'],
    ['Fahrzeug reparieren', 'Repair Vehicle', '', '10 Rennen auf Gellhorn Raceway, Thrillby Mud Club und Boone Speedway gewinnen', 'Finish first in 10 races at Gellhorn Raceway, Thrillby Mud Club and Boone Speedway', 'Repariert dein aktuelles Fahrzeug.', 'Repairs your current vehicle.', 'einzeln'],
    ['Unbegrenztes Nitro', 'Unlimited Nitrous', '', '50 Stuntsprünge schaffen', 'Complete 50 stunt jumps', 'Dein Nitro wird nicht mehr leer.', 'Your nitrous never runs out.', 'einzeln'],
    ['Zeit vorstellen', 'Move Time Forward', '', '10 Luxusuhren sammeln', 'Collect 10 luxury watches', 'Dreht die Tageszeit weiter.', 'Advances the time of day.', 'mehrere'],
    ['Tageszeit anhalten', 'Pause Time of Day', '', '20 Luxusuhren sammeln', 'Collect 20 luxury watches', 'Friert die Tageszeit ein.', 'Freezes the time of day.', 'mehrere'],
    ['Wetter wechseln', 'Cycle Weather', 'DRUDRUR', 'Hauptstory abschließen', 'Finish the main story', 'Schaltet bei jeder Eingabe zum nächsten Wetter weiter.', 'Moves on to the next weather type each time you enter it.', 'mehrere'],
];
// Fahrzeuge: [Name, Code, de, en]
$cars = [
    ['Interstate Ambulance', '', 'Die Interstate Ambulance im Fortschrittsmenü entdecken', 'Discover the Interstate Ambulance in the Progress menu'],
    ['Airboat 09', '', '5 Survival-Herausforderungen abschließen', 'Complete 5 survival challenges'],
    ['Bravado Banshee', '', 'Alle Kampf-Herausforderungen abschließen', 'Complete all combat challenges'],
    ['Tuff BMX', '', '5 Fitness-Herausforderungen abschließen', 'Complete 5 fitness challenges'],
    ['Maibatsu Boomazoom', 'LURDLLUL', '5 Shopping-Herausforderungen abschließen', 'Complete 5 shopping challenges'],
    ['Nagasaki Carbon RS', '', 'Alle Erkundungs-Herausforderungen abschließen', 'Complete all exploration challenges'],
    ['’65 Vapid Dominator', '', 'Alle Fitness-Herausforderungen abschließen', 'Complete all fitness challenges'],
    ['Progen Emerus', '', 'Alle Fahrzeug-Herausforderungen abschließen', 'Complete all vehicle challenges'],
    ['Inflatable Flamingo', '', '50 Kokain-Flamingos zerstören', 'Destroy 50 Cocaine Flamingos'],
    ['MTL Pumper', 'LURDLRRU', 'Den MTL Pumper im Fortschrittsmenü entdecken', 'Discover the MTL Pumper in the Progress menu'],
    ['Vapid Stainer G2 Taxi', '', '5 Sport-Herausforderungen abschließen', 'Complete 5 sports challenges'],
    ['Hauners P-996 Lazer', '', 'Alle Herausforderungen abschließen', 'Complete all challenges'],
    ['HVY Bulldozer', 'LURDLRRD', '', ''],
    ['Lapwing Mallard', '', '5 Fahrzeug-Herausforderungen abschließen', 'Complete 5 vehicle challenges'],
    ['Brimstone Golfer', '', 'Alle Sport-Herausforderungen abschließen', 'Complete all sports challenges'],
    ['Hauners Rhino Tank', '', 'Alle Survival-Herausforderungen abschließen', 'Complete all survival challenges'],
    ['Maibatsu Sanchez', '', '5 kriminelle Herausforderungen abschließen', 'Complete 5 criminal challenges'],
    ['Nagasaki Sea Sparrow', '', '5 Erkundungs-Herausforderungen abschließen', 'Complete 5 exploration challenges'],
    ['Speeder 700 GT', '', '5 Kampf-Herausforderungen abschließen', 'Complete 5 combat challenges'],
    ['Truffade Thrax', '', 'Alle Shopping-Herausforderungen abschließen', 'Complete all shopping challenges'],
    ['Western Zombie Bobber', '', 'Alle kriminellen Herausforderungen abschließen', 'Complete all criminal challenges'],
];
$filters = [
    ['Golden Hour', '', '4 Stunden Händchen halten', 'Spend 4 hours holding hands'],
    ['Powdered Sugar', '', 'Allen Weltraumschrott mit WAiNK scannen', 'Scan all space debris with WAiNK'],
    ['Pinhole', 'DDURRULLUD', '25 Gang-Operationen mit deinem Partner räumen', 'Clear 25 gang operations with your partner'],
    ['Neon Jungle', '', 'Alle 16 Girlypop-Fahrzeuge entdecken', 'Discover all 16 Girlypop vehicles'],
    ['Yesteryear', '', 'Den Ridgway entdecken', 'Discover the Ridgway'],
    ['Cataclysm', 'DDURRULLRR', 'Den Martha’s Vamos im Fortschrittsmenü entdecken', 'Discover Martha’s Vamos in the Progress menu'],
    ['Videotape', 'DDURRULLRD', '50 Aktivitäten mit deinem Partner abschließen', 'Complete 50 activities with your partner'],
    ['Dark Mirror', 'DDURRULLRL', '500.000 Dollar mit Fahrzeugverkäufen verdienen', 'Make $500,000 selling vehicles'],
    ['Migraine', '', '6 Minuten mit 6 Fahndungssternen überleben', 'Survive 6 minutes with a 6-star wanted level'],
    ['Dollhouse', 'DDURRULLDR', '8 Stunden mit deinem Partner verbringen', 'Spend 8 hours with your partner'],
    ['Bubblegum', '', 'Alle 24 Sammelkarten der Vice City Flamingos finden', 'Find all 24 Vice City Flamingos collectible cards'],
    ['Fast Forward', '', '50-mal meditieren', 'Complete 50 meditations'],
    ['Fisheye', '', '100 Fische fangen', 'Catch 100 fish'],
    ['Faded Glory', 'DDURRULLLR', '50 Läden mit deinem Partner ausrauben', 'Rob 50 stores with your partner'],
    ['Pixel Art', '', '250.000 Dollar mit dem Verkauf von Sammelobjekten verdienen', 'Make $250,000 selling collectibles'],
    ['Hellscape', '', '100 Polizeifahrzeuge stehlen', 'Steal 100 cop vehicles'],
];
$multi = ['Maibatsu Boomazoom', 'Inflatable Flamingo', 'Cataclysm', 'Dollhouse', 'Bubblegum'];
foreach ($cars as [$n, $code, $de, $en]) {
    $rows[] = [$n, $n, $code, $de, $en, 'Lässt dieses Fahrzeug bei dir erscheinen.' . ($de ? '' : ' Wie du den Cheat freischaltest, ist noch nicht gesichert.'),
        'Spawns this vehicle next to you.' . ($en ? '' : ' How to unlock the cheat is not confirmed yet.'), in_array($n, $multi, true) ? 'mehrere' : 'einzeln'];
}
foreach ($filters as [$n, $code, $de, $en]) {
    $rows[] = ["Filter: $n", "Filter: $n", $code, $de, $en, 'Legt einen Bildfilter über das ganze Spiel.', 'Puts a screen filter over the whole game.',
        in_array($n, $multi, true) ? 'mehrere' : 'einzeln'];
}
return array_map(fn($r) => [
    'category' => 'cheats', 'title' => $r[0], 'body' => $r[5], 'code' => $r[2], 'unlock' => $r[3], 'trust' => $r[7],
    'sources' => implode("\n", $r[7] === 'einzeln' ? [$pcg] : [$pcg, $gsp, $rant]),
    'i18n' => ['en' => ['title' => $r[1], 'body' => $r[6], 'unlock' => $r[4]]],
], $rows);
