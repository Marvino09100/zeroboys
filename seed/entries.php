<?php
// Startbestand, Stand 26.12.2026. Texte sind eigene Zusammenfassungen; die Links dienen zum Nachprüfen.
// $x(Kategorie, Vertrauen, [Titel, Text, Ort, Freischalten] deutsch, dasselbe englisch, Code, Quellen, verpassbar)
$x = fn(string $cat, string $trust, array $de, array $en, string $code = '', array $src = [], bool $miss = false) => [
    'category' => $cat, 'trust' => $trust, 'code' => $code, 'sources' => implode("\n", $src), 'missable' => $miss,
    'title' => $de[0], 'body' => $de[1], 'location' => $de[2] ?? '', 'unlock' => $de[3] ?? '',
    'i18n' => ['en' => ['title' => $en[0], 'body' => $en[1], 'location' => $en[2] ?? '', 'unlock' => $en[3] ?? '']],
];
$pcg = 'https://www.pcgamer.com/games/grand-theft-auto/gta-6-cheats-list/';
$vice = 'https://www.vice.com/en/article/creepiest-gta-6-easter-eggs/';
$bull = 'https://www.redbull.com/int-en/gta-6-easter-eggs';
$ban = 'https://banrado.de/gta-6-easter-eggs';
$fan = 'https://www.4fansites.de/news,1789,GTA-6-Alle-Easter-Eggs-und-Geheimnisse-im-UEberblick';
$vdb = 'https://vicecitydb.org/easter-eggs';
$vleg = 'https://vicelegend.com/en/topic/references';
$beg = 'https://www.redbull.com/us-en/gta-6-beginners-guide';
$twist = 'https://twistedvoxel.com/gta-6-tips-tricks-hidden-controls-guide/';
$col = 'https://stealthygaming.com/gta-6-collectibles/';
$col2 = 'https://gtaplaybook.com/gta6/collectibles/';
$money = 'https://ggwtb.com/blog/gta-6-early-money-route-loot-spots--safe-codes--legendary-guns-and-rare-cars';
$money2 = 'https://www.gta-xtreme.com/en/gta-6-where-to-find-money';
$leg = 'https://beebom.com/gta-6-legendary-weapons/';
$leg2 = 'https://games.gg/grand-theft-auto-vi/guides/all-legendary-weapons-locations-in-gta-6/';
$trophy = 'https://beebom.com/do-cheats-disable-trophies-in-gta-6/';
$hundred = 'https://www.gtabase.com/articles/gta-6/gta-6-100-completion-guide-interactive-checklist';
$miss = 'https://finalboss.io/gta-6-missables';

return [
    // ---- Easter Eggs
    $x('easter-eggs', 'mehrere',
        ['Ostereier-Nest auf dem Funkturm', "Ganz oben auf dem höchsten Funkturm liegt ein Vogelnest mit bemalten Ostereiern, also ein wörtliches Easter Egg. Der Aufstieg dauert sechs bis sieben Minuten.\nLade die Wurfanzeige voll auf und wirf ein Ei: Es landet in einer kurzen Szene auf der Windschutzscheibe eines Cabrios. Gegenstände gibt es dafür nicht.", 'Höchster Funkturm im Süden von Vice-Dale County'],
        ['Easter egg nest on the radio tower', "At the very top of the tallest radio tower sits a bird's nest with painted eggs, a literal Easter egg. The climb takes six to seven minutes.\nCharge the throw meter fully and throw an egg: in a short scene it lands on the windshield of a convertible. You get no items for it.", 'Tallest radio tower in southern Vice-Dale County'], '', [$bull, $fan]),
    $x('easter-eggs', 'mehrere',
        ['Dexters Wohnung', 'Rockstar hat das Wohnhaus von Dexter Morgan aus der Serie „Dexter“ nachgebaut. Im Spiel heißt es Trinity Apartments, passend zum Trinity-Killer aus der vierten Staffel.', 'Trinity Apartments, Washington Island, Vice City'],
        ["Dexter's apartment", 'Rockstar recreated the apartment building of Dexter Morgan from the TV show “Dexter”. In the game it is called Trinity Apartments, a nod to the Trinity Killer of season four.', 'Trinity Apartments, Washington Island, Vice City'], '', [$bull, $ban]),
    $x('easter-eggs', 'einzeln',
        ['Pennywise im Aufzug', 'Geh vom Empfang nach links zu den Aufzügen. Vor dem linken Aufzug, der außer Betrieb ist, schwebt ein roter Ballon. Das spielt auf Pennywise aus Stephen Kings „Es“ an.', 'Haymarket-Gebäude, Ocean Beach'],
        ['Pennywise in the elevator', 'From the reception, turn left to the elevators. In front of the left one, which is out of order, floats a red balloon. It is a nod to Pennywise from Stephen King’s “It”.', 'Haymarket building, Ocean Beach'], '', [$fan]),
    $x('easter-eggs', 'einzeln',
        ['Mario- und Luigi-Kappen', 'In den Ruinen liegen zwei Kappen, die an Mario und Luigi erinnern.', 'Ruinen in Moreau, Lummox County'],
        ['Mario and Luigi caps', 'Two caps lying in the ruins are a nod to Mario and Luigi.', 'Ruins in Moreau, Lummox County'], '', [$ban]),
    $x('easter-eggs', 'uneinig',
        ['Portal ins Vice City von 1986', 'Ein Portal bringt dich ins Vice City des Jahres 1986. Als Belohnung gibt es Tommy Vercettis Hawaiihemd und nach einigen Angaben auch sein Motorrad. Ob Tommy selbst auftaucht, ist umstritten.'],
        ['Portal to 1986 Vice City', 'A portal takes you to the Vice City of 1986. The reward is Tommy Vercetti’s Hawaiian shirt and, by some accounts, his motorcycle. Whether Tommy himself appears is disputed.'], '', [$vleg, $vdb]),
    $x('easter-eggs', 'einzeln',
        ['Scarface-Hotelzimmer', 'Das Zimmer erreichst du zwischen 12 und 13 Uhr Spielzeit. Dahinter liegt ein Geheimraum mit der Maschinenpistole „Little Friend“, benannt nach dem bekannten Satz aus „Scarface“.', 'Hotel in Vice City'],
        ['Scarface hotel room', 'You can reach the room between 12 and 1 pm in-game time. Behind it is a secret room with the “Little Friend” SMG, named after the famous line from “Scarface”.', 'Hotel in Vice City'], '', [$vdb]),
    $x('easter-eggs', 'einzeln',
        ['Schildkröten in der Kanalisation', 'Gegen 22 Uhr Spielzeit triffst du in der Kanalisation auf Schildkröten, eine Anspielung auf die Teenage Mutant Ninja Turtles.', 'Kanalisation in Millport, nahe Lake Tallaloko'],
        ['Turtles in the sewers', 'Around 10 pm in-game time you can meet turtles in the sewers, a nod to the Teenage Mutant Ninja Turtles.', 'Sewers in Millport, near Lake Tallaloko'], '', [$vdb]),
    $x('easter-eggs', 'einzeln',
        ['Pizza auf dem Dach', 'Auf einem Hausdach liegt eine Pizza wie in der berühmten Szene aus „Breaking Bad“.', 'Ambrosia'],
        ['Pizza on the roof', 'A pizza lies on a house roof, just like in the famous “Breaking Bad” scene.', 'Ambrosia'], '', [$vdb]),
    $x('easter-eggs', 'einzeln',
        ['Dunder Mifflin aus „The Office“', 'In Downtown versteckt sich ein Verweis auf die Papierfirma Dunder Mifflin aus der Serie „The Office“.', 'Downtown, Vice City'],
        ['Dunder Mifflin from “The Office”', 'Downtown hides a nod to the paper company Dunder Mifflin from the TV show “The Office”.', 'Downtown, Vice City'], '', [$vdb]),
    $x('easter-eggs', 'einzeln',
        ['Poster „Glory Souls II“', 'Das Poster ist eine Parodie auf das Spiel „Dark Souls II“.', 'La Perle'],
        ['“Glory Souls II” poster', 'The poster is a parody of the game “Dark Souls II”.', 'La Perle'], '', [$vdb]),
    $x('easter-eggs', 'uneinig',
        ['Red-Dead-Roman', 'Ein Westernroman im Spiel verweist auf „Red Dead Redemption“. Eine Quelle nennt Jacob’s Tavern in Millport als Fundort, eine andere Brian’s Marina.', 'Jacob’s Tavern in Millport oder Brian’s Marina'],
        ['Red Dead novel', 'A Western novel in the game points to “Red Dead Redemption”. One source places it in Jacob’s Tavern in Millport, another at Brian’s Marina.', 'Jacob’s Tavern in Millport or Brian’s Marina'], '', [$vdb, $vleg]),
    $x('easter-eggs', 'einzeln',
        ['Love-Fist-Aufkleber', 'Im Motel klebt ein Sticker der Band Love Fist, die du aus „GTA: Vice City“ kennst.', 'Starlet Motel, Kelly County'],
        ['Love Fist sticker', 'The motel has a sticker of the band Love Fist, known from “GTA: Vice City”.', 'Starlet Motel, Kelly County'], '', ['https://conquestcapped.com/guides/gta-6/easter-eggs/']),
    $x('easter-eggs', 'einzeln',
        ['Aufgemalter Tunnel', 'Ein Tunnel ist nur auf die Wand gemalt, wie in den Looney-Tunes-Trickfilmen.', 'Decoy District'],
        ['Painted tunnel', 'A tunnel is just painted on the wall, as in the Looney Tunes cartoons.', 'Decoy District'], '', ['https://conquestcapped.com/guides/gta-6/easter-eggs/']),
    $x('easter-eggs', 'einzeln',
        ['Auto im Stil von Paul Walker', 'In der Garage einer Villa steht ein Wagen, der dem Mitsubishi Eclipse aus „The Fast and the Furious“ nachempfunden ist.', 'Garage einer Villa auf Vespucci Island'],
        ['Paul Walker style car', 'A villa garage holds a car modelled on the Mitsubishi Eclipse from “The Fast and the Furious”.', 'Villa garage on Vespucci Island'], '', ['https://conquestcapped.com/guides/gta-6/easter-eggs/']),
    $x('easter-eggs', 'mehrere',
        ['Cooler Hund auf dem Jetski', 'Auf dem offenen Wasser kannst du einem Hund auf einem Jetski begegnen. Ein versteckter Hundestrand gehört ebenfalls dazu: Dort liegen laut mehreren Seiten rund 1.200 Dollar und eine Sonnenbrille.', 'Offenes Wasser, zum Beispiel Gambit Bay in den Leonida Keys'],
        ['Cool Dog on the jet ski', 'Out on the open water you can run into a dog on a jet ski. A hidden dog beach belongs to it: several sites report about $1,200 and a pair of sunglasses there.', 'Open water, for example Gambit Bay in the Leonida Keys'], '', [$bull, $fan]),

    // ---- Cheats (alle 61 in cheats.php)
    ...require __DIR__ . '/cheats.php',

    // ---- Geheimnisse
    $x('geheimnisse', 'uneinig',
        ['Die UFO-Entführung', "Fahr nachts allein über die verlassenen Straßen. Dort steht ein Auto mit offenen Türen und blinkenden Lichtern. Geh in den Wald daneben und du wirst entführt.\nSchlaf danach weiter, bis der Traum im Raumschiff kommt. Zähl dort die Lichtbalken in den vier Spalten von links nach rechts: Das ist dein Türcode. Er ist in jedem Spielstand anders, also helfen Codes aus dem Netz nicht.\nMit dem Code öffnest du das Labor im Süden Leonidas. Als Belohnung steigen Gesundheit, Ausdauer und Fokus dauerhaft, dazu gibt es die Trophäe „The Truth Is Out There“.", 'Straße östlich von Port Gellhorn ab 22 Uhr. Andere Quellen nennen die Gegend am Starlet Motel nach 2 Uhr. Labor: südlich von Hamlet', 'Ab Kapitel 2'],
        ['The UFO abduction', "Drive the abandoned roads alone at night. You will find a car with open doors and flashing lights. Walk into the woods next to it and you get abducted.\nKeep sleeping afterwards until the dream in the spaceship comes. Count the light bars in the four columns there from left to right: that is your door code. It differs between save games, so codes from the internet will not help.\nThe code opens the lab in southern Leonida. The reward is a permanent boost to health, stamina and focus, plus the trophy “The Truth Is Out There”.", 'Road east of Port Gellhorn after 10 pm. Other sources name the area around the Starlet Motel after 2 am. Lab: south of Hamlet', 'From chapter 2'], '', ['https://www.videogameschronicle.com/guide/gta-6-full-alien-ufo-questline-walkthrough/', 'https://rarethief.com/gta-vi-alien-abduction-guide/']),
    $x('geheimnisse', 'mehrere',
        ['Der Skunk Ape', "Floridas Bigfoot lebt in den Sümpfen. Die erste Begegnung ist schon in Kapitel 1 möglich.\nIn Skeeter’s Bar in Hamlet hängt Kirks Zettel „Have You Seen Skunk Ape???“. Lies ihn, dann steht Kirk in deinen Kontakten. Ruf ihn an, um die Missionsreihe zu starten. In der zweiten Mission gibt es neun Baumfiguren in Pelican Valley, drei davon musst du untersuchen.", 'Sümpfe um Cottonmouth Lake, südlich von Hamlet'],
        ['The Skunk Ape', "Florida's Bigfoot lives in the swamps. A first encounter is possible as early as chapter 1.\nKirk's flyer “Have You Seen Skunk Ape???” hangs in Skeeter's bar in Hamlet. Read it and Kirk is added to your contacts. Call him to start the mission line. The second mission has nine tree effigies in Pelican Valley, and you need to inspect three.", 'Swamps around Cottonmouth Lake, south of Hamlet'], '', ['https://www.pcgamer.com/games/grand-theft-auto/gta-6-bigfoot-location-skunk-ape/', 'https://www.dexerto.com/wikis/gta-6/easter-eggs/skunk-ape-easter-egg/']),
    $x('geheimnisse', 'einzeln',
        ['Opferraum in der Evergreen Cabin', 'In der Hütte eines Milliardärs verbirgt sich ein geheimer Opferraum einer Sekte. Dort liegen ein einzigartiges Messer und Schmuck im Wert von über 60.000 Dollar.', 'Evergreen Cabin am Lake Tallaloko'],
        ['Sacrifice room in the Evergreen Cabin', 'A billionaire’s cabin hides the secret sacrifice room of a cult. Inside are a unique knife and jewellery worth over $60,000.', 'Evergreen Cabin on Lake Tallaloko'], '', [$vice]),
    $x('geheimnisse', 'einzeln',
        ['Die Vermissten von Port Gellhorn', 'In der Stadt hängen Vermisstenplakate. Die geheime Quest beginnt aber erst, wenn du die verlassene Fabrik mitten in der Stadt findest, in der Fotos aller Opfer hängen.', 'Verlassene Fabrik in der Stadtmitte von Port Gellhorn'],
        ['The missing people of Port Gellhorn', 'Missing-person posters hang all over town. The secret quest only starts once you find the abandoned factory in the middle of town, with photos of all the victims.', 'Abandoned factory in central Port Gellhorn'], '', [$vice]),
    $x('geheimnisse', 'einzeln',
        ['Das Geisterschiff', 'Stell dich ans Ufer und schau aufs offene Meer hinaus. Mit etwas Glück zeigt sich ein Geisterschiff.', 'Little Hardin Island'],
        ['The ghost ship', 'Stand on the shore and look out at the open sea. With some luck a ghost ship appears.', 'Little Hardin Island'], '', ['https://gameceo.com/gta-6-horror-easter-eggs']),
    $x('geheimnisse', 'einzeln',
        ['Die Kiste mit dem Auge', 'In einem offenen Frachtcontainer steht eine Kiste mit einem unheimlichen Auge, mit der du interagieren kannst.', 'Holzfäller- und Baustelle am Südostufer des Lake Tallaloko, nördlich von Millport'],
        ['The box with the eye', 'An open shipping container holds a box with a creepy eye that you can interact with.', 'Logging and construction site on the southeast shore of Lake Tallaloko, north of Millport'], '', [$vice]),
    $x('geheimnisse', 'einzeln',
        ['Die Frau unter der Laterne', 'Bei Nachtfahrten wurde eine geisterhafte Frau gesehen, die plötzlich unter einer Straßenlaterne steht. Einen festen Ort kennt bisher niemand.', 'Unbekannt, nachts am Straßenrand'],
        ['The woman under the streetlight', 'On night drives a ghostly woman has been seen appearing under a streetlight. Nobody knows a fixed location yet.', 'Unknown, by the roadside at night'], '', [$vice]),
    $x('geheimnisse', 'einzeln',
        ['Das Pilz-Labyrinth', 'Ein surreales Labyrinth mit schwebenden Containern und Baumstämmen. Der genaue Zugang ist noch nicht gut beschrieben.', 'Lake Tallaloko'],
        ['The mushroom maze', 'A surreal maze with floating containers and logs. How exactly to get in is not well documented yet.', 'Lake Tallaloko'], '', [$fan]),

    // ---- Tipps
    $x('tipps', 'mehrere',
        ['Bargeld nach jeder Mission einzahlen', 'Bei Tod oder Verhaftung ist das Geld in der Brieftasche weg. Zahl es am Automaten oder in der BuckMe-App ein. In die Brieftasche passen höchstens 20.000 Dollar.'],
        ['Deposit cash after every mission', 'If you die or get arrested, the money in your wallet is gone. Deposit it at an ATM or in the BuckMe app. Your wallet holds $20,000 at most.'], '', [$beg, $money]),
    $x('tipps', 'einzeln',
        ['Versteck unter den Dielen', 'Bevor BuckMe verfügbar ist, kannst du Geld unter den losen Dielen in Jasons Schlafzimmer lagern. Vorsicht: Gegen Ende von Kapitel 1 wird auch dieses Versteck geleert.', 'Jasons Schlafzimmer'],
        ['Stash under the floorboards', 'Before BuckMe is available you can store cash under the loose floorboards in Jason’s bedroom. Careful: near the end of chapter 1 this stash is wiped too.', 'Jason’s bedroom'], '', ['https://leonidaverse.com/en/codex/gta-6-tips'], true),
    $x('tipps', 'einzeln',
        ['Geld vor dem Ende von Kapitel 1 sichern', 'In der Mission „Recalibration“ verlierst du Brieftasche, BuckMe-Guthaben und das Versteck unter den Dielen. Nur was in den Family Savings liegt, bleibt erhalten.', '', 'Vor „Recalibration“ in Kapitel 1'],
        ['Secure your money before chapter 1 ends', 'During the mission “Recalibration” you lose your wallet, your BuckMe balance and the floorboard stash. Only what is in Family Savings survives.', '', 'Before “Recalibration” in chapter 1'], '', [$miss], true),
    $x('tipps', 'einzeln',
        ['Donnie rechtzeitig beliefern', 'Donnie kauft dir nur Drogen ab, bis du Mission 17 „Swamped“ startest. Verkauf vorher alles.', '', 'Vor Mission 17 „Swamped“'],
        ['Sell to Donnie in time', 'Donnie only buys drugs until you start mission 17, “Swamped”. Sell everything before that.', '', 'Before mission 17, “Swamped”'], '', [$miss], true),
    $x('tipps', 'mehrere',
        ['Schalldämpfer zuerst kaufen', 'Hol dir bei Ammu-Nation früh einen Schalldämpfer. So schaltest du Gegner einzeln aus, statt mit dem ersten Schuss alle zu alarmieren.', 'Ammu-Nation'],
        ['Buy a suppressor first', 'Get a suppressor from Ammu-Nation early. It lets you take enemies out one by one instead of alerting everyone with the first shot.', 'Ammu-Nation'], '', [$beg]),
    $x('tipps', 'mehrere',
        ['Fokus-Modus auch ohne Kampf nutzen', 'Drück L3 und R3. Im Kampf wird die Zeit langsamer. Außerhalb verbraucht der Modus nichts und zeigt Gegner und nützliche Gegenstände, alarmgesicherte Türen erscheinen rot.'],
        ['Use Focus Mode outside combat too', 'Press L3 and R3. In combat, time slows down. Outside combat it drains nothing and reveals enemies and useful objects, with alarmed doors shown in red.'], '', [$beg, $twist]),
    $x('tipps', 'einzeln',
        ['Im Auto ducken', 'Halte im Wagen Kreis (PS5) oder B (Xbox), um dich unter die Fenster zu ducken. Vorbeifahrende Polizisten übersehen dich dann oft.'],
        ['Duck inside the car', 'Hold Circle (PS5) or B (Xbox) in a vehicle to duck below the windows. Passing police will often miss you.'], '', [$twist]),
    $x('tipps', 'einzeln',
        ['Motor laufen lassen', 'Drück beim Aussteigen zweimal schnell Dreieck. Der Motor bleibt an und du kannst bei der Flucht sofort losfahren.'],
        ['Leave the engine running', 'Double-tap Triangle when getting out. The engine stays on and you can drive off at once when you need to escape.'], '', [$twist]),
    $x('tipps', 'einzeln',
        ['Schnellreise mit RydeMe', 'Eine Teleport-Funktion auf der Karte gibt es nicht. Setz einen Wegpunkt, ruf in der RydeMe-App einen Wagen und überspring die Fahrt für 100 Dollar.'],
        ['Fast travel with RydeMe', 'There is no teleport on the map. Set a waypoint, book a ride in the RydeMe app and skip the trip for $100.'], '', [$beg]),
    $x('tipps', 'einzeln',
        ['Begehbare Gebäude erkennen', 'Auf der Karte sind betretbare Gebäude dunkelblau, alle anderen hellblau.'],
        ['Spot enterable buildings', 'On the map, buildings you can enter are dark blue. All others are light blue.'], '', ['https://thetab.com/2026/11/27/37-helpful-gta-6-tips-i-wish-i-knew-from-the-start-and-you-will-too']),
    $x('tipps', 'einzeln',
        ['Aus dem Auto mit Leuten reden', 'Halte im Fahrzeug das Steuerkreuz nach oben, um Personen in der Nähe anzusprechen, ohne auszusteigen.'],
        ['Talk to people from the car', 'Hold up on the D-pad in a vehicle to talk to people nearby without getting out.'], '', [$twist]),
    $x('tipps', 'einzeln',
        ['Werte dauerhaft steigern', 'Krafttraining erhöht die Gesundheit. Laufen, Radfahren und Schwimmen erhöhen die Ausdauer. Angeln, Billard und Golf erhöhen den Fokus.'],
        ['Raise your stats for good', 'Weight training raises health. Running, cycling and swimming raise stamina. Fishing, pool and golf raise focus.'], '', ['https://leonidaverse.com/en/codex/gta-6-tips']),
    $x('tipps', 'einzeln',
        ['Autos an Moses verkaufen', 'In Kapitel 1 lohnt sich Geldsammeln kaum. Ab Kapitel 2 zahlt Moses etwa 1.000 Dollar und mehr für Autos ohne Tracker.', 'Port Gellhorn', 'Mission „Moses“ in Kapitel 2'],
        ['Sell cars to Moses', 'Grinding money in chapter 1 is hardly worth it. From chapter 2, Moses pays about $1,000 and up for cars without trackers.', 'Port Gellhorn', 'Mission “Moses” in chapter 2'], '', ['https://eso-ui.com/news/gta-6-fast-money-chapter-2/']),
    $x('tipps', 'mehrere',
        ['Vor jedem Cheat von Hand speichern', 'Nach dem ersten Cheat sind Trophäen und Erfolge für die Sitzung aus. Mehrere Quellen berichten, dass auch das Speichern gesperrt ist. Lade danach deinen alten Spielstand, dann ist alles wieder normal.'],
        ['Save manually before any cheat', 'After the first cheat, trophies and achievements are off for the session. Several sources report that saving is blocked too. Reload your old save afterwards and everything is back to normal.'], '', [$trophy, $pcg]),

    // ---- Waffen und Autos
    $x('waffen-und-autos', 'mehrere',
        ['Assassin Nipper .38', 'Schallgedämpfte Pistole in einem alten Spionageboot. Öffne die Luke im Deck.', 'Wrack an der Südostspitze der östlichen Insel, Permit Keys'],
        ['Assassin Nipper .38', 'Suppressed pistol in an old spy boat. Open the hatch in the deck.', 'Wreck at the southeast tip of the eastern island, Permit Keys'], '', [$leg, $leg2]),
    $x('waffen-und-autos', 'einzeln',
        ['Conspiracist Type 9', 'Maschinenpistole in einer unterirdischen Waffenkammer. Such den Wohnwagen voller Antennen und öffne die Bodenluke.', 'Balsero, südwestlich der Griffin Shooting Range'],
        ['Conspiracist Type 9', 'SMG in an underground armory. Look for the trailer covered in antennas and open the floor hatch.', 'Balsero, southwest of Griffin Shooting Range'], '', [$leg]),
    $x('waffen-und-autos', 'uneinig',
        ['Cockroach Xtreme 556', 'Ein Gewehr, laut einer Quelle hinter gestapelten Klopapierrollen in der Garage eines Motels. Eine andere nennt ein Lagerabteil in Vice-Dale County.', 'Garage des Sunrise Motel, Tequesta'],
        ['Cockroach Xtreme 556', 'A rifle that one source places behind stacked toilet rolls in a motel garage. Another names a storage lock-up in Vice-Dale County.', 'Garage of the Sunrise Motel, Tequesta'], '', [$leg, $leg2]),
    $x('waffen-und-autos', 'einzeln',
        ['Drug Mule KZ-59', 'Liegt unter Wasser bei einem gesunkenen Schnellboot. Halte nach treibenden Paketen Ausschau und tauch mit Ausrüstung zum Wrack.', 'Vor der Nordküste der Riquezas Keys'],
        ['Drug Mule KZ-59', 'Underwater next to a sunken speedboat. Look for floating packages and dive to the wreck with scuba gear.', 'Off the northern coast of Riquezas Keys'], '', [$leg]),
    $x('waffen-und-autos', 'uneinig',
        ['Swamp Bait Akulus', 'Liegt im Sumpf. Eine Quelle nennt eine Hütte in Pelican Valley, eine andere den Sumpfboden südwestlich von Hamlet.', 'Pelican Valley oder südwestlich von Hamlet'],
        ['Swamp Bait Akulus', 'Found in the swamp. One source names a cabin in Pelican Valley, another the marsh floor southwest of Hamlet.', 'Pelican Valley or southwest of Hamlet'], '', [$leg, $leg2]),
    $x('waffen-und-autos', 'mehrere',
        ['Progen Emerus „Purple Drank“', 'Der Sportwagen steht in einem offenen blauen Container und hat keinen Tracker. Im selben Lager gibt es einen Safe.', 'Chatfield Storage, Waxman Island'],
        ['Progen Emerus “Purple Drank”', 'The sports car sits in an open blue container and has no tracker. The same storage site also has a safe.', 'Chatfield Storage, Waxman Island'], '', [$money, $money2]),
    $x('waffen-und-autos', 'einzeln',
        ['Progen Emerus „Royal Ruby“', 'Zweite besondere Ausführung des Emerus, ebenfalls ohne Tracker.', 'Garage im Innenhof der Vespucci Mansion, Neptune Circle'],
        ['Progen Emerus “Royal Ruby”', 'A second special version of the Emerus, also without a tracker.', 'Courtyard garage of the Vespucci Mansion, Neptune Circle'], '', [$money]),

    // ---- Tresor-Codes
    $x('tresor-codes', 'mehrere', ['Safe im Haus in Pelican Valley', 'Früher Safe mit Bargeld im Wohnhaus.', 'Haus in Pelican Valley'], ['House safe in Pelican Valley', 'An early cash safe inside the house.', 'House in Pelican Valley'], '0072', [$money, $money2]),
    $x('tresor-codes', 'mehrere', ['Safe im Nebengebäude in Pelican Valley', 'Steht im Nebengebäude desselben Grundstücks.', 'Nebengebäude in Pelican Valley'], ['Outbuilding safe in Pelican Valley', 'Located in the outbuilding on the same property.', 'Outbuilding in Pelican Valley'], '0212', [$money, $money2]),
    $x('tresor-codes', 'einzeln', ['Safe im Palmer Warehouse', 'Safe im Lagerhaus.', 'Palmer Warehouse'], ['Palmer Warehouse safe', 'A safe in the warehouse.', 'Palmer Warehouse'], '1886', [$money]),
    $x('tresor-codes', 'mehrere', ['Safe bei Brooks Boatworks', 'Einer von drei Geldsafes in Port Gellhorn.', 'Brooks Boatworks, Port Gellhorn'], ['Brooks Boatworks safe', 'One of three cash safes in Port Gellhorn.', 'Brooks Boatworks, Port Gellhorn'], '6823', [$money2, 'https://teamup.pro/g/gta6/locations']),
    $x('tresor-codes', 'mehrere', ['Safe im La Cascara Motel', 'Einer von drei Geldsafes in Port Gellhorn.', 'La Cascara Motel, Port Gellhorn'], ['La Cascara Motel safe', 'One of three cash safes in Port Gellhorn.', 'La Cascara Motel, Port Gellhorn'], '6969', [$money2, 'https://teamup.pro/g/gta6/locations']),
    $x('tresor-codes', 'mehrere', ['Dritter Safe in Port Gellhorn', 'Einer von drei Geldsafes in Port Gellhorn. Den genauen Ort nennen die Quellen nicht einheitlich.', 'Port Gellhorn'], ['Third safe in Port Gellhorn', 'One of three cash safes in Port Gellhorn. Sources are not consistent about the exact spot.', 'Port Gellhorn'], '0300', [$money2, 'https://teamup.pro/g/gta6/locations']),
    $x('tresor-codes', 'uneinig', ['Safe auf Waxman Island', 'Die Quellen nennen 5800 oder 580. Den Code für deinen Spielstand zeigt der Laptop im Frachtcontainer. Notfalls sprengst du den Safe mit C4.', 'Chatfield Storage, Waxman Island'], ['Waxman Island safe', 'Sources give 5800 or 580. The laptop inside the shipping container shows the code for your save. Failing that, blow the safe open with C4.', 'Chatfield Storage, Waxman Island'], '5800', [$money, $money2]),

    // ---- Sammelobjekte
    $x('sammelobjekte', 'mehrere', ['Sammelkarten', '480 Karten in 18 Serien. Für 100 % brauchst du 15 vollständige Serien, für die Trophäe „Don’t Touch My Deck“ reichen drei. Pfandhäuser verkaufen Karten.', 'Ganz Leonida, Pfandhäuser'], ['Collectible cards', '480 cards in 18 sets. You need 15 complete sets for 100%, and three for the trophy “Don’t Touch My Deck”. Pawn shops sell cards.', 'All over Leonida, pawn shops'], '', [$col, $col2]),
    $x('sammelobjekte', 'mehrere', ['Kokain-Flamingos', '125 gibt es, 100 zählen für 100 %. Nach 50 zerstörten schaltest du einen Cheat für einen aufblasbaren Flamingo frei.', 'Ganz Leonida'], ['Cocaine Flamingos', 'There are 125, and 100 count towards 100%. Destroying 50 unlocks an inflatable flamingo cheat.', 'All over Leonida'], '', [$col, $col2]),
    $x('sammelobjekte', 'uneinig', ['WAiNK-Scans', 'Mit der WAiNK-App scannst du Sehenswürdigkeiten, Kuriositäten und Skulpturen. Je nach Quelle gibt es 108 oder 112, für 100 % brauchst du 100.', 'Ganz Leonida'], ['WAiNK scans', 'Use the WAiNK app to scan landmarks, curiosities and sculptures. Sources count 108 or 112, and you need 100 for 100%.', 'All over Leonida'], '', [$col, 'https://zero1gaming.io/games/grand-theft-auto-vi/collectibles']),
    $x('sammelobjekte', 'mehrere', ['Styles und Luxusuhren', '79 Styles gibt es, 70 zählen für 100 %. Dazu gehören die Luxusuhren: 10 schalten den Cheat „Zeit vorstellen“ frei, 20 den Cheat „Tageszeit anhalten“.', 'Ganz Leonida'], ['Styles and luxury watches', 'There are 79 styles, and 70 count towards 100%. They include the luxury watches: 10 unlock the “Move Time Forward” cheat, 20 unlock “Pause Time of Day”.', 'All over Leonida'], '', [$col, $col2]),
    $x('sammelobjekte', 'einzeln', ['Unterwasser-Funde', '33 Funde liegen unter Wasser. Für 100 % brauchst du alle.', 'Küsten und Gewässer Leonidas'], ['Underwater discoveries', '33 discoveries lie underwater. You need all of them for 100%.', 'Coasts and waters of Leonida'], '', [$col]),
    $x('sammelobjekte', 'einzeln', ['Zeitschriften, Bücher und Comics', '34 gibt es insgesamt, 30 zählen für 100 %.', 'Ganz Leonida'], ['Magazines, books and comics', 'There are 34 in total, and 30 count towards 100%.', 'All over Leonida'], '', [$col]),
    $x('sammelobjekte', 'mehrere', ['Meditationsorte', '18 Orte gibt es, 15 reichen für 100 % und die Trophäe. Lucias Meditation auf dem Balkon von Jasons Haus geht nur in Kapitel 1.', 'Ganz Leonida'], ['Meditation spots', 'There are 18 spots, and 15 are enough for 100% and the trophy. Lucia’s meditation on the balcony of Jason’s house is only possible in chapter 1.', 'All over Leonida'], '', [$hundred, $miss], true),
    $x('sammelobjekte', 'einzeln', ['100 % ohne Druck', 'Nichts, was für 100 % zählt, ist dauerhaft verpassbar. Du kannst alles nach der Story im freien Spiel nachholen. Bei 100 % gibt es die Trophäe „A Long Road“.'], ['100% without pressure', 'Nothing that counts towards 100% is permanently missable. You can finish everything in free roam after the story. At 100% you get the trophy “A Long Road”.'], '', [$hundred]),
];
