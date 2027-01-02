<?php
declare(strict_types=1);

// Rechtliche Dokumente. Inhaltlicher Stand der Vorlagen:
const LEGAL_STATE = 'Dezember 2026';
const RETENTION_YEARS = 3; // Löschprüfung: volle Kalenderjahre nach dem letzten Vorgang

const AUTHORITIES = [
    'Baden-Württemberg' => ['Der Landesbeauftragte für den Datenschutz und die Informationsfreiheit Baden-Württemberg', 'www.baden-wuerttemberg.datenschutz.de'],
    'Bayern' => ['Bayerisches Landesamt für Datenschutzaufsicht (BayLDA)', 'www.lda.bayern.de'],
    'Berlin' => ['Berliner Beauftragte für Datenschutz und Informationsfreiheit', 'www.datenschutz-berlin.de'],
    'Brandenburg' => ['Die Landesbeauftragte für den Datenschutz und für das Recht auf Akteneinsicht Brandenburg', 'www.lda.brandenburg.de'],
    'Bremen' => ['Landesbeauftragte für Datenschutz und Informationsfreiheit Bremen', 'www.datenschutz.bremen.de'],
    'Hamburg' => ['Der Hamburgische Beauftragte für Datenschutz und Informationsfreiheit', 'www.datenschutz-hamburg.de'],
    'Hessen' => ['Der Hessische Beauftragte für Datenschutz und Informationsfreiheit', 'www.datenschutz.hessen.de'],
    'Mecklenburg-Vorpommern' => ['Landesbeauftragter für Datenschutz und Informationsfreiheit Mecklenburg-Vorpommern', 'www.datenschutz-mv.de'],
    'Niedersachsen' => ['Der Landesbeauftragte für den Datenschutz Niedersachsen', 'www.lfd.niedersachsen.de'],
    'Nordrhein-Westfalen' => ['Landesbeauftragte für Datenschutz und Informationsfreiheit Nordrhein-Westfalen', 'www.ldi.nrw.de'],
    'Rheinland-Pfalz' => ['Der Landesbeauftragte für den Datenschutz und die Informationsfreiheit Rheinland-Pfalz', 'www.datenschutz.rlp.de'],
    'Saarland' => ['Unabhängiges Datenschutzzentrum Saarland', 'www.datenschutz.saarland.de'],
    'Sachsen' => ['Sächsische Datenschutz- und Transparenzbeauftragte', 'www.datenschutz.sachsen.de'],
    'Sachsen-Anhalt' => ['Landesbeauftragte für den Datenschutz Sachsen-Anhalt', 'www.datenschutz.sachsen-anhalt.de'],
    'Schleswig-Holstein' => ['Unabhängiges Landeszentrum für Datenschutz Schleswig-Holstein (ULD)', 'www.datenschutzzentrum.de'],
    'Thüringen' => ['Thüringer Landesbeauftragter für den Datenschutz und die Informationsfreiheit', 'www.tlfdi.de'],
];

/** Angaben der Werkstatt, aus denen alle Dokumente gefüllt werden. */
function legal_fields(): array
{
    return [
        'firma' => ['Firma mit Rechtsform', 'text', 150, ['required' => true, 'wide' => true, 'ph' => 'z. B. Kfz Muster GmbH oder Max Muster e. K.']],
        'vertreten' => ['Inhaber oder Geschäftsführung', 'text', 150, ['required' => true]],
        'strasse' => ['Straße und Hausnummer', 'text', 120, ['required' => true]],
        'ort' => ['PLZ und Ort', 'text', 100, ['required' => true]],
        'land' => ['Bundesland', 'select', 40, ['required' => true, 'options' => array_keys(AUTHORITIES)]],
        'telefon' => ['Telefon', 'tel', 40, ['required' => true]],
        'email' => ['E-Mail', 'email', 160, ['required' => true]],
        'register' => ['Registergericht und -nummer', 'text', 120, ['hint' => 'Nur bei Eintragung, z. B. Amtsgericht Köln, HRB 12345']],
        'ustid' => ['Umsatzsteuer-ID', 'text', 20, ['hint' => 'Nur falls vorhanden']],
        'kammer' => ['Handwerkskammer', 'text', 120, ['hint' => 'Zuständige Kammer, bei Eintragung in die Handwerksrolle']],
        'personen' => ['Personen, die ständig mit Computern Personendaten verarbeiten', 'number', 5, ['required' => true, 'hint' => 'Auch Teilzeit und Auszubildende. Ab 20 ist ein Datenschutzbeauftragter Pflicht.']],
        'dsb' => ['Datenschutzbeauftragter (Name, Kontakt)', 'text', 250, ['hint' => 'Leer lassen, wenn keiner benannt ist']],
        'hoster' => ['Anbieter des Servers (Firma, Anschrift)', 'text', 250, ['required' => true, 'wide' => true, 'hint' => 'Das Unternehmen, bei dem Sie den Plesk-Server gemietet haben']],
        'standort' => ['Standort des Servers', 'select', 40, ['required' => true, 'options' => ['Deutschland', 'EU / EWR', 'Außerhalb der EU / des EWR']]],
        'avv' => ['Vertrag zur Auftragsverarbeitung vom', 'date', 10, ['hint' => 'Mit dem Server-Anbieter. Ohne diesen Vertrag keine echten Kundendaten speichern.']],
        'backup' => ['Externer Speicher für Backups', 'text', 200, ['hint' => 'Anbieter und Standort. Leer lassen, wenn noch keiner eingerichtet ist.']],
        'itservice' => ['IT-Dienstleister mit Zugriff', 'text', 200, ['hint' => 'Leer lassen, wenn es keinen gibt']],
        'logtage' => ['Aufbewahrung der Server-Protokolle in Tagen', 'number', 4, ['required' => true, 'hint' => 'Einstellung in Plesk unter „Protokolle“, z. B. 14']],
    ];
}

function legal_data(): array
{
    $d = json_decode(setting('legal', '{}'), true) ?: [];
    return $d + array_fill_keys(array_keys(legal_fields()), '');
}

function legal_missing(): array
{
    $d = legal_data();
    return array_values(array_map(fn ($f) => $f[0], array_filter(legal_fields(), fn ($f, $k) => !empty($f[3]['required']) && $d[$k] === '', ARRAY_FILTER_USE_BOTH)));
}

/** Titel und Kurzbeschreibung. Alle angemeldeten Personen dürfen sie lesen und herunterladen. */
function legal_docs(): array
{
    return [
        'leitfaden' => ['Checkliste vor dem ersten Kunden', 'Hier anfangen: was vor dem Start erledigt sein muss'],
        'kundeninfo' => ['Datenschutzhinweise für Kunden', 'Jedem Kunden bei der Erfassung geben (Art. 13 DSGVO)'],
        'einwilligung' => ['Einwilligung in Erinnerungen', 'Freiwillig, für HU- und Service-Erinnerungen per E-Mail, Telefon oder Nachricht'],
        'vvt' => ['Verzeichnis der Verarbeitungstätigkeiten', 'Intern, auf Anfrage für die Aufsichtsbehörde (Art. 30 DSGVO)'],
        'tom' => ['Technische und organisatorische Maßnahmen', 'Intern, beschreibt die Datensicherheit (Art. 32 DSGVO)'],
        'loeschkonzept' => ['Löschkonzept', 'Intern, legt Fristen und Ablauf der Löschung fest'],
        'dsfa' => ['Prüfvermerk Folgenabschätzung und Datenschutzbeauftragter', 'Intern, begründet, was nötig ist und was nicht'],
        'avv' => ['Prüfliste Auftragsverarbeitung', 'Für den Vertrag mit Server-Anbieter und IT-Dienstleister (Art. 28 DSGVO)'],
        'mitarbeiterinfo' => ['Datenschutzhinweise für Mitarbeiter', 'Jeder Person mit Zugang geben (Art. 13 DSGVO)'],
        'verpflichtung' => ['Verpflichtung auf Vertraulichkeit', 'Von jeder Person mit Zugang unterschreiben lassen'],
        'datenpanne' => ['Notfallplan Datenpanne', 'Ablauf, Fristen und Meldeblatt (Art. 33 und 34 DSGVO)'],
        'betroffenenrechte' => ['Auskunft, Berichtigung, Löschung', 'Ablauf und Musterantworten für Kundenanfragen'],
        'webseite' => ['Impressum und Datenschutz der Anmeldeseite', 'Wird automatisch auf der Anmeldeseite verlinkt'],
    ];
}

/**
 * Inhalt eines Dokuments als Liste von Bausteinen:
 * h = Überschrift, p = Absatz, box = Hinweis, ul = Liste, check = Ankreuzliste, table = [Kopf, Zeilen], sign = Unterschriften, br = Seitenwechsel
 * **fett** und [[offene Angabe]] sind im Text erlaubt.
 */
function legal_content(string $key): array
{
    $d = legal_data();
    $labels = legal_fields();
    $v = fn (string $k): string => $d[$k] !== '' ? strtr((string) $d[$k], ['**' => '', '[[' => '', ']]' => '']) : '[[Bitte ergänzen: ' . $labels[$k][0] . ']]';
    $has = fn (string $k): bool => $d[$k] !== '';
    $authority = $has('land') ? AUTHORITIES[$d['land']][0] . ', ' . AUTHORITIES[$d['land']][1] : '[[Bitte ergänzen: Bundesland]]';
    $company = "{$v('firma')}, vertreten durch {$v('vertreten')}, {$v('strasse')}, {$v('ort')}, Telefon {$v('telefon')}, E-Mail {$v('email')}";
    $persons = (int) $d['personen'];
    $dsb = $has('dsb') ? 'Unseren Datenschutzbeauftragten erreichen Sie so: ' . $v('dsb') : ($persons >= 20
        ? '[[Bitte ergänzen: Datenschutzbeauftragter, ab 20 Personen Pflicht]]'
        : 'Ein Datenschutzbeauftragter ist nicht benannt, weil dafür keine gesetzliche Pflicht besteht. Wenden Sie sich bei Fragen direkt an uns.');
    $outside = $d['standort'] === 'Außerhalb der EU / des EWR';
    $transfer = match (true) {
        !$has('standort') => '[[Bitte ergänzen: Standort des Servers]]',
        $outside => 'Der Server steht außerhalb der EU und des EWR. [[Bitte ergänzen: Land und rechtliche Grundlage der Übermittlung, z. B. Angemessenheitsbeschluss oder EU-Standardvertragsklauseln (Art. 44 bis 49 DSGVO), und wo eine Kopie erhältlich ist]]',
        default => "Der Server steht in folgendem Gebiet: {$v('standort')}. Eine Übermittlung in Länder außerhalb der EU und des EWR ist nicht vorgesehen.",
    };
    $processors = 'Server-Anbieter: ' . $v('hoster') . ($has('backup') ? '; Backup-Speicher: ' . $v('backup') : '') . ($has('itservice') ? '; IT-Dienstleister: ' . $v('itservice') : '');
    $years = RETENTION_YEARS;

    switch ($key) {
        case 'leitfaden':
            return [
                ['box', 'Tragen Sie erst dann echte Kunden ein, wenn alle Punkte unter 1 erledigt sind. Bewahren Sie diese Liste ausgefüllt auf. Sie ist Teil Ihres Nachweises nach Art. 5 Abs. 2 DSGVO.'],
                ['h', '1. Vor dem ersten echten Kunden'],
                ['check', [
                    'Firmenangaben im System vollständig ausgefüllt, sodass kein Dokument mehr markierte Lücken enthält.',
                    'Vertrag zur Auftragsverarbeitung mit dem Server-Anbieter geschlossen und abgelegt' . ($has('avv') ? ' (laut Ihren Angaben am ' . de_date($d['avv']) . ')' : '') . '. Meist lässt er sich im Kundenkonto des Anbieters abschließen. Zur Prüfung dient die „Prüfliste Auftragsverarbeitung“.',
                    'Gleicher Vertrag mit dem Anbieter des externen Backup-Speichers und mit dem IT-Dienstleister, falls vorhanden.',
                    'Verzeichnis der Verarbeitungstätigkeiten gelesen, an Ihren Betrieb angepasst und abgelegt.',
                    'Technische und organisatorische Maßnahmen geprüft: alle offenen Kästchen erledigt und angekreuzt.',
                    'Löschkonzept gelesen und eine zuständige Person bestimmt.',
                    'Prüfvermerk zu Folgenabschätzung und Datenschutzbeauftragtem unterschrieben.',
                    'Alle Personen mit Zugang haben die Verpflichtung auf Vertraulichkeit unterschrieben und die Datenschutzhinweise für Mitarbeiter erhalten.',
                    'Jede Person hat ein eigenes Konto mit Passkey oder Authenticator-App. In der Verwaltung steht bei niemandem „Zweiter Faktor fehlt“.',
                    'Externes Backup eingerichtet und das Zurückspielen einmal probeweise getestet.',
                    'Testdaten aus dem System gelöscht.',
                    'Datenschutzhinweise für Kunden ausgedruckt am Annahmetisch oder als Datei zum Mitsenden bereit.',
                ]],
                ['h', '2. Bei jedem neuen Kunden'],
                ['check', [
                    'Datenschutzhinweise übergeben oder zusenden, spätestens beim Erfassen der Daten. Eine Unterschrift ist dafür nicht nötig.',
                    'Datum im Kundenformular unter „Datenschutzhinweise erhalten am“ eintragen.',
                    'Nur eintragen, was für Auftrag und Fahrzeug nötig ist. Keine Bemerkungen zu Gesundheit, Zahlungsmoral oder Charakter.',
                    'Einwilligung in Erinnerungen nur anbieten, nie zur Bedingung machen. Datum und Kontaktwege im Kundenformular eintragen.',
                ]],
                ['h', '3. Bereits vorhandene Kunden übernehmen'],
                ['p', 'Wenn Sie Kunden aus Papierkartei oder altem Programm übernehmen, geben Sie die Hinweise beim nächsten Kontakt mit. Übernehmen Sie keine Datensätze, deren Frist nach dem Löschkonzept schon abgelaufen ist.'],
                ['h', '4. Regelmäßig'],
                ['table', ['Wann', 'Was'], [
                    ['Monatlich', 'Updates von Plesk, Ubuntu und PHP prüfen. Prüfen, ob Backups entstehen.'],
                    ['Jährlich im Januar', 'Löschprüfung im System durchführen (Bereich „Rechtliche Dokumente“).'],
                    ['Jährlich', 'Alle Dokumente auf Aktualität prüfen, Mitarbeiter kurz unterweisen, Zurückspielen des Backups testen.'],
                    ['Bei Austritt', 'Zugang der Person am selben Tag unter „Verwaltung“ sperren.'],
                    ['Bei Änderungen', 'Neuer Anbieter, neue Funktion oder neuer Zweck: Dokumente vorher anpassen.'],
                ]],
                ['h', '5. Was diese Unterlagen nicht abdecken'],
                ['ul', [
                    'Rechnungen, Buchhaltung, Lohn, Videoüberwachung, Firmenwebsite, E-Mail-Postfach und Messenger. Dafür brauchen Sie eigene Einträge im Verzeichnis und eigene Hinweise.',
                    'Allgemeine Geschäftsbedingungen, Reparaturbedingungen und Informationspflichten gegenüber Verbrauchern.',
                    'Eine Rechtsberatung für Ihren Einzelfall. Lassen Sie die Unterlagen vor dem Start von einer Datenschutzberatung, Anwaltskanzlei, Innung oder Handwerkskammer gegenlesen.',
                ]],
                ['sign', ['Datum', 'Verantwortliche Person']],
            ];

        case 'kundeninfo':
            return [
                ['p', 'Wir informieren Sie nach Art. 13 und 14 der Datenschutz-Grundverordnung (DSGVO), wie wir Ihre Daten in unserem Werkstattsystem verarbeiten.'],
                ['h', '1. Verantwortlich'],
                ['p', $company],
                ['p', $dsb],
                ['h', '2. Welche Daten wir verarbeiten'],
                ['ul', [
                    'Kontaktdaten: Name, Firma, Anschrift, Telefon, E-Mail',
                    'Fahrzeugdaten: Hersteller, Modell, Kennzeichen, Fahrgestellnummer, Schlüsselnummern, Erstzulassung, Motor, Kilometerstand, Termin der Hauptuntersuchung',
                    'Auftragsdaten: Datum, Art und Umfang der Arbeiten, verbaute Teile, empfohlener nächster Service, Notizen zum Auftrag',
                    'Termine: Datum, Uhrzeit, Anlass und Status, vorgemerkte Arbeiten ohne festen Termin, sowie Vermerke, wann und wie wir Sie an HU oder Service erinnert haben',
                ]],
                ['p', 'Wir erhalten diese Daten in der Regel von Ihnen oder aus Ihrem Fahrzeug und Fahrzeugschein. Bringt jemand anderes das Fahrzeug oder meldet uns ein Dritter den Auftrag, zum Beispiel Arbeitgeber, Leasinggeber oder Versicherung, erhalten wir sie von dort.'],
                ['h', '3. Wofür und auf welcher Grundlage'],
                ['table', ['Zweck', 'Rechtsgrundlage'], [
                    ['Termine planen, Auftrag annehmen, ausführen und Rückfragen klären, Gewährleistung', 'Vertrag mit Ihnen oder dessen Anbahnung (Art. 6 Abs. 1 Buchst. b DSGVO)'],
                    ['Kontakt mit Ansprechpartnern von Firmenkunden und Personen, die das Fahrzeug bringen', 'Berechtigtes Interesse an der Abwicklung des Auftrags (Art. 6 Abs. 1 Buchst. f DSGVO)'],
                    ['Reparaturhistorie nach Abschluss des Auftrags: frühere Arbeiten nachvollziehen, sicher und ohne Doppelarbeit reparieren, Ansprüche klären', 'Berechtigtes Interesse an fachgerechter Arbeit und an der Klärung von Ansprüchen (Art. 6 Abs. 1 Buchst. f DSGVO)'],
                    ['Gesetzliche Aufbewahrung von Belegen und Geschäftsbriefen', 'Rechtliche Verpflichtung (Art. 6 Abs. 1 Buchst. c DSGVO, § 147 AO, § 257 HGB)'],
                    ['Erinnerung an Hauptuntersuchung und Service per E-Mail, Telefon oder Nachricht', 'Nur mit Ihrer Einwilligung (Art. 6 Abs. 1 Buchst. a DSGVO)'],
                    ['Sicherheit des Systems: Zugriffsschutz, Protokolle, Backups', 'Berechtigtes Interesse an der Sicherheit der Daten (Art. 6 Abs. 1 Buchst. f DSGVO)'],
                ]],
                ['h', '4. Wer die Daten erhält'],
                ['p', 'In unserem Betrieb sehen nur Personen die Daten, die sie für ihre Arbeit brauchen. Technische Dienstleister verarbeiten sie in unserem Auftrag und nach unserer Weisung: ' . $processors . '.'],
                ['p', 'Soweit es für Ihren Auftrag nötig ist, geben wir einzelne Daten an Teilelieferanten, Partnerbetriebe, Prüforganisationen, Versicherungen oder Leasinggeber weiter. Steuerberatung und Behörden erhalten Daten, soweit das Gesetz es erlaubt oder verlangt.'],
                ['p', $transfer],
                ['h', '5. Wie lange wir speichern'],
                ['p', "Kunden-, Fahrzeug- und Auftragsdaten im Werkstattsystem löschen wir in der Regel, wenn seit dem Ende des Jahres mit dem letzten Vorgang $years Jahre vergangen sind. Das entspricht der regelmäßigen Verjährungsfrist. Länger speichern wir nur, wenn es im Einzelfall nötig ist, zum Beispiel bei einem offenen Streit. In Backups des Systems verschwinden gelöschte Daten nach höchstens 30 weiteren Tagen" . ($has('backup') ? ', im externen Backup nach dessen Aufbewahrungszeit' : '') . '. Haben Sie nur einen Termin vereinbart und sind nicht als Kunde erfasst, löschen wir ihn nach 12 Monaten.'],
                ['p', 'Buchungsbelege wie Rechnungen bewahren wir 8 Jahre auf, Geschäftsbriefe 6 Jahre, jeweils ab dem Ende des Kalenderjahres.'],
                ['h', '6. Müssen Sie die Daten angeben?'],
                ['p', 'Sie sind nicht gesetzlich dazu verpflichtet. Ohne Name, Kontaktmöglichkeit und Fahrzeugdaten können wir einen Auftrag aber meist nicht ausführen. Die Einwilligung in Erinnerungen ist freiwillig. Es gibt keine automatisierten Entscheidungen und kein Profiling.'],
                ['h', '7. Ihre Rechte'],
                ['p', 'Sie können Auskunft, Berichtigung, Löschung und Einschränkung der Verarbeitung verlangen sowie Ihre Daten in einem gängigen Format erhalten (Art. 15 bis 18 und 20 DSGVO). Eine Einwilligung können Sie jederzeit für die Zukunft widerrufen. Eine formlose Nachricht an uns genügt.'],
                ['box', '**Ihr Widerspruchsrecht (Art. 21 DSGVO):** Sie können der Verarbeitung auf Grundlage berechtigter Interessen jederzeit widersprechen, wenn sich aus Ihrer besonderen Situation Gründe dafür ergeben. Der Nutzung Ihrer Daten für Werbung können Sie jederzeit ohne Angabe von Gründen widersprechen.'],
                ['p', 'Sie können sich außerdem bei einer Datenschutzaufsichtsbehörde beschweren, zum Beispiel bei der für uns zuständigen: ' . $authority . '.'],
            ];

        case 'einwilligung':
            return [
                ['p', 'an ' . $company],
                ['table', ['Angabe', 'Eintrag'], [['Name', ''], ['Kennzeichen', ''], ['E-Mail', ''], ['Telefon / Mobil', '']]],
                ['h', '1. Meine Einwilligung'],
                ['p', 'Ich möchte an fällige Hauptuntersuchungen und an den nächsten Service meines Fahrzeugs erinnert werden. Dabei darf die Werkstatt mir auch passende Termine für diese Arbeiten anbieten. Dafür darf sie meine Kontaktdaten, Fahrzeugdaten und die Fälligkeiten verwenden, und zwar auf diesen Wegen (bitte nur Gewünschtes ankreuzen):'],
                ['check', ['E-Mail', 'Telefonanruf', 'SMS']],
                ['h', '2. Freiwillig und jederzeit widerrufbar'],
                ['p', "Die Einwilligung ist freiwillig. Mein Auftrag wird auch ohne sie ausgeführt. Ich kann sie jederzeit ganz oder für einzelne Wege für die Zukunft widerrufen, zum Beispiel per E-Mail an {$v('email')} oder telefonisch unter {$v('telefon')}. Bis zum Widerruf bleibt die Nutzung rechtmäßig. Weitere Informationen stehen in den Datenschutzhinweisen für Kunden, die ich erhalten habe."],
                ['sign', ['Ort, Datum', 'Unterschrift']],
                ['h', '3. Vermerk der Werkstatt'],
                ['p', 'Datum und gewählte Wege im Kundenformular eintragen und dieses Blatt aufbewahren. Bei einem Widerruf den Eintrag sofort leeren. Messenger wie WhatsApp sind hier bewusst nicht enthalten, weil dafür eine eigene Prüfung nötig ist.'],
            ];

        case 'vvt':
            $tom = 'Siehe Dokument „Technische und organisatorische Maßnahmen“';
            $third = $has('standort') ? ($outside ? '[[Bitte ergänzen: Land und Garantie nach Art. 44 bis 49 DSGVO]]' : 'Keine') : '[[Bitte ergänzen: Standort des Servers]]';
            $act = fn (array $r) => ['table', ['Punkt', 'Angabe'], $r];
            return [
                ['p', 'Verzeichnis des Verantwortlichen nach Art. 30 Abs. 1 DSGVO.'],
                ['h', '1. Verantwortlicher'],
                $act([
                    ['Name und Anschrift', "{$v('firma')}, {$v('strasse')}, {$v('ort')}"],
                    ['Vertreten durch', $v('vertreten')],
                    ['Kontakt', "{$v('telefon')}, {$v('email')}"],
                    ['Datenschutzbeauftragter', $has('dsb') ? $v('dsb') : ($persons >= 20 ? '[[Bitte ergänzen: ab 20 Personen Pflicht]]' : 'Nicht benannt, siehe Prüfvermerk')],
                    ['Aufsichtsbehörde', $authority],
                ]),
                ['h', '2. Kunden- und Auftragsverwaltung'],
                $act([
                    ['Zweck', 'Terminplanung, Annahme und Durchführung von Service und Reparatur, Fahrzeug- und Reparaturhistorie, Gewährleistung, Rückfragen'],
                    ['Rechtsgrundlage', 'Art. 6 Abs. 1 Buchst. b DSGVO; für Historie nach Auftragsende und Ansprechpartner Buchst. f'],
                    ['Interessenabwägung', 'Interesse: fachgerechte, sichere Arbeit und Klärung von Ansprüchen. Betroffene erwarten eine Historie in ihrer Werkstatt, die Daten sind wenig sensibel, die Speicherung ist befristet und ein Widerspruch möglich. Das Interesse überwiegt daher.'],
                    ['Betroffene', 'Kunden, Interessenten mit Termin, Ansprechpartner von Firmenkunden, Halter und Überbringer'],
                    ['Daten', 'Kontaktdaten, Fahrzeugdaten einschließlich Kennzeichen und Fahrgestellnummer, Arbeiten, Teile, Kilometerstände, Fälligkeiten, Termine, vorgemerkte Arbeiten, Notizen, Datum der Datenschutzhinweise; bei Terminen Checkliste sowie Zu- und Absagen mit Name und Zeit des Mitarbeiters'],
                    ['Empfänger', "$processors. Im Einzelfall Teilelieferanten, Partnerbetriebe, Prüforganisationen, Versicherungen, Leasinggeber"],
                    ['Drittland', $third],
                    ['Löschung', "Löschprüfung, wenn seit dem Ende des Jahres mit dem letzten Vorgang $years Jahre vergangen sind; Termine ohne erfassten Kunden nach 12 Monaten; Vormerkungen 12 Monate nach Erledigung; Backups 30 Tage länger. Für die Statistik bleiben Tag, Art der Arbeit, Hersteller und Status ohne Namen und Kennzeichen erhalten"],
                    ['Schutzmaßnahmen', $tom],
                ]),
                ['h', '3. Erinnerungen an Hauptuntersuchung und Service'],
                $act([
                    ['Zweck', 'Kunden an fällige Termine erinnern. Das System zeigt Fälligkeiten an und bereitet den Text vor. Es versendet selbst nichts. Ohne eingetragene Einwilligung bietet es keinen Kontaktweg an.'],
                    ['Rechtsgrundlage', 'Einwilligung, Art. 6 Abs. 1 Buchst. a DSGVO, § 7 UWG'],
                    ['Betroffene', 'Kunden mit Einwilligung'],
                    ['Daten', 'Name, gewählter Kontaktweg, Fahrzeug, Fälligkeit, Datum und Umfang der Einwilligung, Vermerk über erfolgte Erinnerungen (Zeit, Weg, Mitarbeiter)'],
                    ['Empfänger', "$processors. Anbieter des E-Mail-Postfachs, falls genutzt"],
                    ['Drittland', $third],
                    ['Löschung', "Nutzung endet sofort mit Widerruf. Nachweis der Einwilligung bis $years Jahre nach Ende des Jahres der letzten Nutzung"],
                    ['Schutzmaßnahmen', $tom],
                ]),
                ['h', '4. Benutzerkonten, Protokoll und Datensicherung'],
                $act([
                    ['Zweck', 'Zugriffsschutz, Nachvollziehbarkeit von Änderungen, Erkennen von Angriffen, Wiederherstellung'],
                    ['Rechtsgrundlage', 'Art. 6 Abs. 1 Buchst. f DSGVO, bei Beschäftigten auch Buchst. b und § 26 BDSG; Pflicht zur Datensicherheit nach Art. 32 DSGVO'],
                    ['Betroffene', 'Mitarbeiter mit Zugang, Besucher der Anmeldeseite; in Backups alle Kunden'],
                    ['Daten', 'Name, Benutzername, Passwort als Hash, öffentliche Schlüssel und Namen der Passkeys, verschlüsseltes Geheimnis der Authenticator-App, Notfallcodes als Hash, Rolle, letzte Anmeldung, protokollierte Vorgänge, Zu- und Absagen zu Terminen und deren Anzahl je Jahr (sichtbar für Manager und Administratoren), IP-Adresse bei Anmeldeversuchen und im Server-Protokoll'],
                    ['Empfänger', $processors],
                    ['Drittland', $third],
                    ['Löschung', "Protokoll im System 12 Monate, Löschungen und Auskünfte $years Jahre; Anmeldeversuche: Zähler für die Sperre 15 Minuten, danach Entfernung beim nächsten Anmeldeversuch; Server-Protokoll {$v('logtage')} Tage; Backups 30 Tage. Namen in Einträgen bleiben, solange der Eintrag besteht."],
                    ['Schutzmaßnahmen', $tom],
                ]),
                ['h', '5. Weitere Tätigkeiten Ihres Betriebs'],
                ['p', 'Dieses Verzeichnis deckt nur das Werkstattsystem ab. Ergänzen Sie nach demselben Muster, was bei Ihnen zutrifft:'],
                ['check', ['Rechnungen und Buchhaltung', 'Personalverwaltung und Lohn', 'Bewerbungen', 'E-Mail und Telefon', 'Firmenwebsite', 'Videoüberwachung', 'Weitere: ______________________________']],
                ['h', '6. Änderungsverlauf'],
                ['table', ['Version', 'Datum', 'Änderung', 'Bearbeitet von'], [['1.0', date('d.m.Y'), 'Ersterstellung', ''], ['', '', '', '']]],
            ];

        case 'tom':
            return [
                ['p', "Maßnahmen von {$v('firma')} nach Art. 32 DSGVO für das Werkstattsystem."],
                ['box', 'Abschnitt 1 beschreibt, was das System technisch tut. Abschnitt 2 kann das System nicht selbst sicherstellen. Kreuzen Sie dort nur an, was tatsächlich erledigt ist.'],
                ['h', '1. Im System umgesetzt'],
                ['table', ['Schutzziel', 'Maßnahme'], [
                    ['Zugang', 'Persönliche Konten. Passwörter mit mindestens 10 Zeichen, nur als Hash gespeichert. Wechsel des Startpassworts wird erzwungen. Sperre für 15 Minuten nach 5 Fehlversuchen.'],
                    ['Zweiter Faktor', 'Für alle Konten verpflichtend: Passkey (WebAuthn, mit PIN, Fingerabdruck oder Gesicht am Gerät) oder Authenticator-App (TOTP). Ohne zweiten Faktor kein Zugriff auf Daten. Notfallcodes gelten einmal und sind nur als Hash gespeichert. Das Geheimnis der Authenticator-App ist verschlüsselt, der Schlüssel ist nicht in den vom System erstellten Backups enthalten.'],
                    ['Sitzungen', 'Abmeldung nach 2 Stunden ohne Aktivität und spätestens nach 12 Stunden. Passwortwechsel und Sperre beenden bestehende Sitzungen.'],
                    ['Berechtigungen', 'Drei Rollen. Mitarbeiter legen an und bearbeiten. Löschen, Löschprüfung und Datenauskunft nur für Manager und Administratoren. Backup, Protokoll, Firmenangaben und Benutzerverwaltung nur für Administratoren.'],
                    ['Übertragung', 'Nur über HTTPS. Unverschlüsselte Aufrufe werden umgeleitet.'],
                    ['Nachvollziehbarkeit', 'Protokoll über Anmeldungen, Fehlversuche, Anlegen, Ändern, Löschen, Auskunft und Backup-Download mit Zeit und Benutzer.'],
                    ['Richtigkeit', 'Schutz davor, dass gleichzeitige Bearbeitungen sich überschreiben. Prüfung der Eingaben.'],
                    ['Angriffsschutz', 'Schutz gegen SQL-Injection, eingeschleusten Code und gefälschte Anfragen. Datenbank liegt außerhalb des öffentlichen Bereichs.'],
                    ['Verfügbarkeit', 'Automatisches Backup am Tag der ersten Anmeldung, Aufbewahrung 30 Tage auf demselben Server.'],
                    ['Löschung', 'Gelöschte Datensätze werden in der Datenbank überschrieben.'],
                    ['Endgeräte', 'Die Windows-Anwendung legt keine Kundendatenbank auf dem PC ab.'],
                    ['Fernseher in der Werkstatt', 'Eigener Zugang nur zum Anzeigen, jederzeit sperrbar. Kundennamen, Kontaktdaten und Notizen werden nicht übertragen. Nach einstellbarer Zeit erscheint wieder das Ruhebild. Fotos werden beim Ausblenden gelöscht. Ein Hintergrundbild und ein eigener Text für das Ruhebild bleiben gespeichert, bis sie entfernt werden; sie dürfen keine Kundendaten enthalten. Neu starten und ausschalten lässt sich das Gerät nur durch angemeldete Benutzer; es holt den Befehl mit einem eigenen Schlüssel verschlüsselt ab. Seine Software aktualisiert das Gerät selbst, ausschließlich vom eigenen Server und verschlüsselt. Dabei werden nur Versionsstand und Ergebnis gemeldet, keine personenbezogenen Daten.'],
                ]],
                ['box', '**Bekannte Grenze:** Die Datenbankdatei ist nicht zusätzlich verschlüsselt. Wer vollen Zugriff auf den Server oder ein Backup hat, kann die Daten lesen. Deshalb sind Serverzugang und Backups besonders zu schützen.'],
                ['h', '2. Durch die Werkstatt sicherzustellen'],
                ['h', '2.1 Server'],
                ['check', [
                    'Automatische Updates für Ubuntu, Plesk und PHP sind aktiv.',
                    'Plesk und Serverzugang haben starke, eigene Passwörter und Zwei-Faktor-Anmeldung.',
                    'Nur benannte Personen haben Serverzugang. Namen: ______________________________',
                    'Dokumentenstamm zeigt auf den Ordner „public“, SSL-Zertifikat verlängert sich automatisch.',
                    "Server-Protokolle werden nach {$v('logtage')} Tagen gelöscht.",
                ]],
                ['h', '2.2 Backup'],
                ['check', [
                    'Zusätzliches verschlüsseltes Backup außerhalb des Servers' . ($has('backup') ? ': ' . $v('backup') : ' ist eingerichtet. Speicherort: ______________________________'),
                    'Aufbewahrungszeit des externen Backups: ________ Tage.',
                    'Zurückspielen getestet am: ______________________________',
                    'Heruntergeladene Backups liegen nur auf verschlüsselten Datenträgern.',
                ]],
                ['h', '2.3 Geräte und Räume'],
                ['check', [
                    'PCs, Handys und Tablets haben Displaysperre, aktuelle Updates und Virenschutz, soweit üblich.',
                    'Notebooks und Handys sind verschlüsselt.',
                    'Bildschirme in der Annahme sind nicht für andere Kunden einsehbar.',
                    'Falls ein Fernseher genutzt wird: In Termin- und Arbeitstiteln sowie Checklisten stehen keine Namen. Kennzeichen sind möglichst nicht für Kunden sichtbar.',
                    'Büro und Unterlagen sind außerhalb der Arbeitszeit abgeschlossen.',
                    'Ausdrucke mit Kundendaten werden geschreddert.',
                ]],
                ['h', '2.4 Organisation'],
                ['check', [
                    'Verträge zur Auftragsverarbeitung liegen vor.',
                    'Alle Personen mit Zugang sind auf Vertraulichkeit verpflichtet und unterwiesen.',
                    'Zugänge werden bei Austritt sofort gesperrt.',
                    'Notfallplan Datenpanne ist bekannt und hängt aus.',
                    'Diese Maßnahmen werden jährlich geprüft. Nächste Prüfung: ______________________________',
                ]],
                ['sign', ['Datum', 'Verantwortliche Person']],
            ];

        case 'loeschkonzept':
            return [
                ['p', "Regeln von {$v('firma')} zur Speicherbegrenzung nach Art. 5 Abs. 1 Buchst. e und Art. 17 DSGVO."],
                ['h', '1. Fristen'],
                ['table', ['Daten', 'Frist', 'Beginn', 'Begründung'], [
                    ['Kunde, Fahrzeuge, Historie', "$years Jahre", 'Ende des Jahres mit dem letzten Vorgang', 'Regelmäßige Verjährung (§§ 195, 199 BGB), Nachvollziehbarkeit der Arbeiten'],
                    ['Termine ohne erfassten Kunden', '12 Monate, automatisch', 'Tag des Termins', 'Rückfragen, danach kein Zweck mehr'],
                    ['Vormerkungen', '12 Monate, automatisch', 'Tag der Erledigung', 'Rückfragen, danach kein Zweck mehr. Offene Vormerkungen regelmäßig durchsehen'],
                    ['Termine von Kunden und Vermerke über Erinnerungen', 'Mit dem Kunden oder Fahrzeug', 'Löschung des Kunden oder Fahrzeugs', 'Teil des Vorgangs, vermeidet doppelte Erinnerungen'],
                    ['Zahlen für die Statistik: Tag, Art der Arbeit, Hersteller, Status und interne Nummern, ohne Namen und Kennzeichen', 'Unbefristet', '–', 'Nach dem Löschen des Kunden im System keiner Person mehr zuzuordnen'],
                    ['Anzahl der Zu- und Absagen je Mitarbeiter', '3 Jahre, automatisch', 'Tag des Termins', 'Planung der Termine'],
                    ['Fotos für den Fernseher', 'Sofort beim Ausblenden, sonst nach Ablauf der Ruhezeit; Reste nach einem Tag', 'Anzeige', 'Nur zum Anzeigen, keine Ablage'],
                    ['Einwilligung in Erinnerungen', "$years Jahre als Nachweis", 'Ende des Jahres der letzten Nutzung', 'Nachweispflicht (Art. 7 Abs. 1 DSGVO). Nutzung endet sofort mit dem Widerruf'],
                    ['Rechnungen und andere Buchungsbelege (nicht im System)', '8 Jahre', 'Ende des Kalenderjahres', '§ 147 AO, § 257 HGB'],
                    ['Geschäftsbriefe, z. B. Auftragsbestätigungen (nicht im System)', '6 Jahre', 'Ende des Kalenderjahres', '§ 147 AO, § 257 HGB'],
                    ['Protokoll im System', '12 Monate', 'Eintrag', 'Erkennen von Missbrauch und Fehlern'],
                    ['Protokoll zu Löschungen und Auskünften', "$years Jahre", 'Eintrag', 'Nachweis gegenüber Betroffenen und Behörde'],
                    ['Backups auf dem Server', '30 Tage', 'Erstellung', 'Wiederherstellung'],
                    ['Externe Backups', '________ Tage', 'Erstellung', 'Wiederherstellung. Empfehlung: höchstens 90 Tage'],
                    ['Server-Protokolle', "{$v('logtage')} Tage", 'Eintrag', 'Sicherheit und Fehlersuche'],
                    ['Benutzerkonto', 'Sperre am Tag des Austritts', 'Austritt', 'Der Name bleibt an Einträgen, solange diese bestehen'],
                ]],
                ['box', 'Tragen Sie im System keine Angaben ein, die nur als Rechnung oder Geschäftsbrief aufzubewahren sind. Ist die Historie im Einzelfall selbst steuerlich aufbewahrungspflichtig, etwa als einziger Leistungsnachweis zur Rechnung, gilt dafür die längere Frist. Klären Sie das mit Ihrer Steuerberatung.'],
                ['h', '2. Ablauf der jährlichen Löschprüfung'],
                ['ul', [
                    'Im Januar öffnet ein Manager oder Administrator „Rechtliche Dokumente“ und dort „Löschprüfung“. Das System listet Kunden ohne Vorgang innerhalb der Frist.',
                    'Je Kunde prüfen: Gibt es einen offenen Auftrag, Streit, eine laufende Garantie oder eine Aufbewahrungspflicht? Falls ja, Grund in den Notizen festhalten und im Folgejahr erneut prüfen.',
                    'Andernfalls Kunde löschen. Fahrzeuge und Historie werden mit gelöscht. Das System protokolliert den Vorgang ohne Namen.',
                    'Zugehörige Papierunterlagen und Dateien außerhalb des Systems ebenfalls löschen, soweit keine Frist läuft.',
                ]],
                ['p', 'Das System löscht Kunden nicht von selbst, weil diese Prüfung ein Mensch vornehmen muss. Protokolle und Backups auf dem Server entfernt es automatisch bei der ersten Anmeldung des Tages.'],
                ['h', '3. Löschung auf Verlangen'],
                ['p', 'Ablauf und Musterantworten stehen im Dokument „Auskunft, Berichtigung, Löschung“. Antwort spätestens innerhalb eines Monats.'],
                ['h', '4. Zurückspielen eines Backups'],
                ['p', 'Ein Backup kann Kunden enthalten, die inzwischen gelöscht wurden. Notieren Sie vor dem Zurückspielen aus dem Protokoll in der Verwaltung die Nummern der seit dem Backup gelöschten Einträge und löschen Sie diese danach erneut.'],
                ['h', '5. Zuständigkeit'],
                ['p', 'Verantwortlich für die Löschprüfung: ______________________________'],
                ['sign', ['Datum', 'Verantwortliche Person']],
            ];

        case 'dsfa':
            return [
                ['p', "Vermerk von {$v('firma')} zu Art. 35 und 37 DSGVO sowie § 38 BDSG für das Werkstattsystem."],
                ['h', '1. Beschreibung'],
                ['p', 'Das System speichert Kontakt-, Fahrzeug- und Auftragsdaten der eigenen Kunden, um Service und Reparaturen durchzuführen und nachzuvollziehen. Mitarbeiter greifen mit persönlichen Konten zu. Es gibt keine Standortdaten, keine automatisierten Entscheidungen und keinen automatischen Versand.'],
                ['h', '2. Regelbeispiele nach Art. 35 Abs. 3 DSGVO'],
                ['table', ['Prüfpunkt', 'Ergebnis', 'Begründung'], [
                    ['Bewertung von Personen mit rechtlicher Wirkung', 'Nein', 'Keine Bewertung und keine automatisierte Entscheidung'],
                    ['Umfangreiche Verarbeitung besonderer Daten (Art. 9, 10)', 'Nein', 'Nicht vorgesehen. Notizen dürfen solche Angaben nicht enthalten'],
                    ['Überwachung öffentlicher Bereiche', 'Nein', 'Keine Kamera, keine Ortung'],
                ]],
                ['h', '3. Risikokriterien der europäischen Leitlinien (WP 248)'],
                ['table', ['Kriterium', 'Ergebnis', 'Begründung'], [
                    ['Bewertung oder Scoring', 'Nein', 'Nicht vorhanden'],
                    ['Automatisierte Entscheidung', 'Nein', 'Nicht vorhanden'],
                    ['Systematische Überwachung', 'Nein', 'Das Protokoll dient der Sicherheit, nicht der Leistungskontrolle'],
                    ['Sensible Daten', 'Nein', 'Nur Kontakt-, Fahrzeug- und Auftragsdaten'],
                    ['Umfangreiche Verarbeitung', 'Nein', 'Nur eigene Kunden eines einzelnen Betriebs'],
                    ['Zusammenführung von Datensätzen', 'Nein', 'Kein Abgleich mit fremden Quellen'],
                    ['Schutzbedürftige Personen', 'Teilweise', 'Beschäftigte sind betroffen, aber nur mit Konto- und Protokolldaten'],
                    ['Neue Technologien', 'Nein', 'Übliche Datenbankanwendung ohne KI'],
                    ['Hindernis für Rechte oder Leistungen', 'Nein', 'Das System entscheidet nichts'],
                ]],
                ['h', '4. Ergebnis zur Folgenabschätzung'],
                ['p', 'Höchstens ein Kriterium ist teilweise erfüllt. Ein voraussichtlich hohes Risiko besteht nach dieser Prüfung nicht. Eine Datenschutz-Folgenabschätzung ist deshalb nicht erforderlich.'],
                ['check', ["Liste der Aufsichtsbehörde mit Verarbeitungen, die immer eine Folgenabschätzung brauchen, geprüft ($authority), kein Eintrag passt. Geprüft am: ____________________"]],
                ['p', 'Neu prüfen, bevor Sie zum Beispiel Videoüberwachung, Telematik oder Ortung, KI-Auswertung, Bonitätsprüfung oder einen Zusammenschluss mit anderen Betrieben einführen.'],
                ['h', '5. Datenschutzbeauftragter'],
                ['p', "Ein Datenschutzbeauftragter ist Pflicht, wenn in der Regel mindestens 20 Personen ständig mit der automatisierten Verarbeitung personenbezogener Daten beschäftigt sind (§ 38 Abs. 1 BDSG), oder in den Fällen des Art. 37 DSGVO. Angegebene Zahl: {$v('personen')}."],
                ['p', match (true) {
                    !$has('personen') => '[[Ergebnis erscheint, sobald die Personenzahl eingetragen ist]]',
                    $persons >= 20 => '**Ergebnis: Ein Datenschutzbeauftragter ist zu benennen** und der Aufsichtsbehörde zu melden (Art. 37 Abs. 7 DSGVO). ' . ($has('dsb') ? 'Benannt: ' . $v('dsb') : '[[Bitte ergänzen: Datenschutzbeauftragter]]'),
                    default => '**Ergebnis: Keine Pflicht zur Benennung.** Die Schwelle ist nicht erreicht. Umfangreiche Überwachung oder Verarbeitung besonderer Daten ist keine Kerntätigkeit des Betriebs.' . ($has('dsb') ? ' Freiwillig benannt: ' . $v('dsb') : ''),
                }],
                ['p', 'Stand ' . LEGAL_STATE . ': Die Bundesregierung plant, die 20-Personen-Regel zu streichen. Solange keine Änderung in Kraft ist, gilt sie weiter. Alle übrigen Datenschutzpflichten bestehen unabhängig davon.'],
                ['sign', ['Datum', 'Verantwortliche Person']],
            ];

        case 'avv':
            return [
                ['p', 'Wer Ihren Server betreibt oder wartet, kann auf Kundendaten zugreifen. Nach Art. 28 DSGVO brauchen Sie mit jedem solchen Dienstleister einen Vertrag, bevor echte Daten gespeichert werden.'],
                ['h', '1. Betroffene Dienstleister'],
                ['table', ['Dienstleister', 'Aufgabe', 'Vertrag vom'], [
                    [$v('hoster'), 'Betrieb des Servers', $has('avv') ? de_date($d['avv']) : '[[Bitte abschließen und Datum ergänzen]]'],
                    [$has('backup') ? $v('backup') : '', 'Externes Backup', ''],
                    [$has('itservice') ? $v('itservice') : '', 'IT-Betreuung mit Zugriff', ''],
                    ['', 'E-Mail-Postfach', ''],
                ]],
                ['h', '2. So gehen Sie vor'],
                ['ul', [
                    'Im Kundenkonto oder auf der Website des Anbieters nach „Auftragsverarbeitung“, „AVV“ oder „DPA“ suchen. Die meisten Anbieter stellen einen fertigen Vertrag bereit, der sich online abschließen lässt.',
                    'Vertrag anhand der Liste unter 3 prüfen, abschließen und zusammen mit den Anlagen als PDF speichern.',
                    'Datum im System unter „Firmenangaben“ eintragen.',
                    'Bietet ein Dienstleister keinen Vertrag an, können Sie die Standardvertragsklauseln der EU-Kommission für Auftragsverarbeitung verwenden (Durchführungsbeschluss (EU) 2021/915). Lehnt er ab, darf er keinen Zugriff auf Kundendaten erhalten.',
                ]],
                ['h', '3. Das muss im Vertrag stehen'],
                ['check', [
                    'Gegenstand, Dauer, Art und Zweck der Verarbeitung, Arten der Daten und Gruppen betroffener Personen',
                    'Verarbeitung nur auf Ihre dokumentierte Weisung, auch bei Übermittlung in Drittländer',
                    'Vertraulichkeit aller Personen mit Zugriff',
                    'Sicherheitsmaßnahmen nach Art. 32 DSGVO, als Anlage beschrieben',
                    'Weitere Dienstleister nur mit Ihrer Genehmigung oder mit Information und Einspruchsrecht. Liste liegt vor',
                    'Unterstützung bei Anfragen von Betroffenen',
                    'Unterstützung bei Datensicherheit und Datenpannen. Meldung an Sie ohne unangemessene Verzögerung, möglichst mit fester Frist',
                    'Löschung oder Rückgabe aller Daten nach Vertragsende',
                    'Nachweise und Kontrollen, z. B. Prüfberichte oder Zertifikate',
                    'Pflicht, Sie auf rechtswidrige Weisungen hinzuweisen',
                ]],
                ['h', '4. Zusätzlich prüfen'],
                ['check', [
                    'Serverstandort im Vertrag stimmt mit Ihrer Angabe überein: ' . $v('standort'),
                    'Kein Zugriff aus Drittländern, auch nicht durch Unterauftragnehmer oder Support. Andernfalls Garantie nach Art. 44 bis 49 DSGVO vorhanden',
                    'Ansprechpartner für Datenpannen bekannt: ______________________________',
                ]],
                ['p', 'Teilelieferanten, Prüforganisationen, Versicherungen und Steuerberatung handeln in der Regel in eigener Verantwortung. Mit ihnen ist normalerweise kein solcher Vertrag nötig.'],
                ['sign', ['Geprüft am', 'Verantwortliche Person']],
            ];

        case 'mitarbeiterinfo':
            return [
                ['p', 'Wir informieren Sie nach Art. 13 DSGVO, welche Daten über Sie im Werkstattsystem anfallen.'],
                ['h', '1. Verantwortlich'],
                ['p', $company],
                ['p', $dsb],
                ['h', '2. Daten und Zwecke'],
                ['table', ['Daten', 'Zweck'], [
                    ['Name, Benutzername, Rolle, Passwort als Hash', 'Persönlicher Zugang'],
                    ['Öffentlicher Schlüssel, Gerätename und letzte Nutzung Ihrer Passkeys, verschlüsseltes Geheimnis der Authenticator-App, Notfallcodes als Hash', 'Zweiter Faktor bei der Anmeldung'],
                    ['Zeitpunkt der letzten Anmeldung, protokollierte Anmeldungen und Fehlversuche', 'Schutz vor unbefugtem Zugriff'],
                    ['Wer welchen Eintrag angelegt, geändert oder gelöscht hat', 'Nachvollziehbarkeit, Rückfragen, Fehlerkorrektur'],
                    ['Zu- und Absagen zu Terminen. Die einzelnen Antworten sehen alle Benutzer, die Anzahl je Jahr nur Sie selbst sowie Manager und Administratoren', 'Planung der Termine'],
                    ['IP-Adresse bei Anmeldeversuchen und in Server-Protokollen', 'Abwehr von Angriffen, Fehlersuche'],
                ]],
                ['p', 'Fingerabdruck und Gesichtsdaten bleiben auf Ihrem Gerät. Der Betrieb erhält sie nicht. Wenn Sie kein privates Handy verwenden möchten, sprechen Sie uns an: Möglich sind auch ein Passkey am Dienstgerät oder ein Sicherheitsschlüssel.'],
                ['p', 'Die Protokolle dienen nicht dazu, Leistung oder Verhalten zu überwachen. Wir werten sie nur bei konkretem Anlass aus, etwa bei Verdacht auf Missbrauch oder bei Fehlern.'],
                ['h', '3. Rechtsgrundlage'],
                ['p', 'Durchführung des Arbeitsverhältnisses (Art. 6 Abs. 1 Buchst. b DSGVO, § 26 BDSG) und unser berechtigtes Interesse an einem sicheren System (Art. 6 Abs. 1 Buchst. f DSGVO). Der Zugang ist für die Arbeit mit dem System erforderlich.'],
                ['h', '4. Empfänger'],
                ['p', 'Administratoren unseres Betriebs und technische Dienstleister in unserem Auftrag: ' . $processors . '. ' . $transfer],
                ['h', '5. Speicherdauer'],
                ['p', "Protokoll im System 12 Monate, Einträge zu Löschungen und Auskünften $years Jahre, Server-Protokolle {$v('logtage')} Tage, Backups auf dem Server 30 Tage. Nach Ihrem Austritt wird das Konto gesperrt. Ihr Name bleibt an Einträgen in der Reparaturhistorie, solange diese bestehen."],
                ['h', '6. Ihre Rechte'],
                ['p', 'Sie haben das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung und Datenübertragbarkeit (Art. 15 bis 18 und 20 DSGVO). Es gibt keine automatisierten Entscheidungen.'],
                ['box', '**Ihr Widerspruchsrecht (Art. 21 DSGVO):** Der Verarbeitung auf Grundlage berechtigter Interessen können Sie jederzeit aus Gründen widersprechen, die sich aus Ihrer besonderen Situation ergeben.'],
                ['p', 'Beschwerden sind bei jeder Datenschutzaufsichtsbehörde möglich, zum Beispiel: ' . $authority . '.'],
            ];

        case 'verpflichtung':
            return [
                ['table', ['Angabe', 'Eintrag'], [['Name', ''], ['Tätigkeit', '']]],
                ['p', "Ich habe bei {$v('firma')} Zugang zu personenbezogenen Daten von Kunden. Mir ist bekannt, dass ich diese Daten nur nach Weisung des Betriebs verarbeiten darf (Art. 29 und Art. 32 Abs. 4 DSGVO)."],
                ['h', '1. Ich verpflichte mich'],
                ['ul', [
                    'Kundendaten nur anzusehen und zu nutzen, soweit es für meine Arbeit nötig ist, und niemals privat.',
                    'Kundendaten nicht unbefugt weiterzugeben, auch nicht an Familie, Freunde oder andere Kunden.',
                    'Passwort, Authenticator-Codes und Notfallcodes geheim zu halten, nicht zu teilen, keine Passkeys für andere einzurichten und mich an gemeinsam genutzten Geräten abzumelden.',
                    'keine Kundendaten auf private Geräte, in private Messenger oder private E-Mail-Konten zu übernehmen.',
                    'in Notizen nur sachliche Angaben zu Auftrag und Fahrzeug einzutragen.',
                    'keine Kundendaten in KI-Dienste oder andere nicht freigegebene Programme einzugeben.',
                    'verlorene Geräte, falsch versandte Daten oder verdächtige Vorgänge sofort zu melden.',
                ]],
                ['h', '2. Dauer und Folgen'],
                ['p', 'Die Pflicht gilt auch nach dem Ende meiner Tätigkeit. Verstöße können arbeitsrechtliche Folgen haben und in bestimmten Fällen mit Geldbuße oder Strafe geahndet werden, zum Beispiel nach § 42 BDSG. Weitere Pflichten zur Verschwiegenheit aus meinem Vertrag bleiben bestehen.'],
                ['p', 'Ich bin im Umgang mit dem System unterwiesen worden und habe eine Kopie dieser Erklärung sowie die Datenschutzhinweise für Mitarbeiter erhalten.'],
                ['sign', ['Ort, Datum', 'Unterschrift Mitarbeiter/in']],
                ['sign', ['Ort, Datum', 'Unterschrift Betrieb']],
            ];

        case 'datenpanne':
            return [
                ['box', '**Sofort melden an:** ' . $v('vertreten') . ', Telefon ' . $v('telefon') . '. Die Frist von 72 Stunden läuft ab dem Moment, in dem der Betrieb von der Datenpanne erfährt, auch am Wochenende.'],
                ['h', '1. Was eine Datenpanne ist'],
                ['p', 'Personenbezogene Daten gehen verloren, werden verändert oder gelangen an Unbefugte. Beispiele: gestohlenes Handy mit offenem Zugang, erratenes Passwort, falsch versandte Kundendaten, verlorenes Backup, Schadsoftware auf dem Server.'],
                ['h', '2. Ablauf'],
                ['table', ['Wann', 'Was zu tun ist'], [
                    ['Sofort', 'Betroffenes Konto unter „Verwaltung“ sperren. Bei verlorenem Gerät dort Passkeys und Authenticator-App zurücksetzen und ein neues Startpasswort setzen. Bei Serververdacht den Anbieter anrufen, Subdomain in Plesk deaktivieren und Plesk-Passwörter ändern. Protokolle nicht löschen.'],
                    ['Am selben Tag', 'Meldeblatt unter 4 ausfüllen. Protokoll in der Verwaltung ansehen und sichern. Datenschutzberatung hinzuziehen.'],
                    ['Innerhalb von 72 Stunden', "Meldung an die Aufsichtsbehörde, außer es besteht voraussichtlich kein Risiko für die betroffenen Personen (Art. 33 DSGVO). Online-Formular bei: $authority. Fehlende Angaben dürfen nachgereicht werden."],
                    ['Unverzüglich', 'Bei voraussichtlich hohem Risiko auch die betroffenen Kunden verständlich informieren (Art. 34 DSGVO): was passiert ist, mögliche Folgen, was Sie tun, was sie selbst tun können, Ansprechpartner.'],
                    ['Danach', 'Ursache beheben, Maßnahmen anpassen, Meldeblatt ablegen. **Jede** Datenpanne ist zu dokumentieren, auch ohne Meldung (Art. 33 Abs. 5 DSGVO).'],
                ]],
                ['h', '3. Risiko einschätzen'],
                ['table', ['Risiko', 'Beispiel', 'Folge'], [
                    ['Voraussichtlich keines', 'Verschlüsseltes, gesperrtes Notebook verloren, Backup vorhanden', 'Nur dokumentieren'],
                    ['Vorhanden', 'Kundenliste mit Kontakt- und Fahrzeugdaten an falschen Empfänger gesendet', 'Behörde melden'],
                    ['Hoch', 'Unbekannte haben die gesamte Datenbank kopiert', 'Behörde melden, Kunden informieren'],
                ]],
                ['p', 'Im Zweifel melden. Die Beispiele ersetzen nicht die Bewertung des Einzelfalls.'],
                ['br'],
                ['h', '4. Meldeblatt'],
                ['table', ['Angabe', 'Eintrag'], [
                    ['Entdeckt am (Datum, Uhrzeit), durch', ''], ['Passiert am / Zeitraum', ''], ['Was ist passiert?', ''], ['Welche Daten?', ''],
                    ['Ungefähre Zahl der Personen und Datensätze', ''], ['Mögliche Folgen', ''], ['Bereits ergriffene Maßnahmen', ''], ['Geplante Maßnahmen', ''],
                    ['Risiko und Begründung', ''], ['Behörde gemeldet am, Aktenzeichen', ''], ['Falls nicht gemeldet oder später als 72 Stunden: Begründung', ''], ['Kunden informiert am, wie', ''],
                    ['Ansprechpartner für die Behörde', $v('vertreten') . ', ' . $v('telefon') . ', ' . $v('email')],
                ]],
                ['sign', ['Datum', 'Verantwortliche Person']],
            ];

        case 'betroffenenrechte':
            $close = "Mit freundlichen Grüßen\n{$v('firma')}";
            return [
                ['h', '1. Ablauf bei jeder Anfrage'],
                ['ul', [
                    'Eingangsdatum notieren. Antwort unverzüglich, spätestens innerhalb eines Monats (Art. 12 Abs. 3 DSGVO). Eine Verlängerung um bis zu zwei Monate ist nur bei komplexen oder vielen Anfragen möglich und muss im ersten Monat begründet werden.',
                    'Identität prüfen: Passen Absender, Anschrift und Kennzeichen zum Kunden? Nur bei begründeten Zweifeln weitere Angaben verlangen. Keine Ausweiskopie als Standard.',
                    'Anfrage bearbeiten wie unten. Auch Unterlagen außerhalb des Systems einbeziehen: E-Mails, Rechnungen, Papier.',
                    'Antwort kostenlos auf sicherem Weg senden und Kopie ablegen.',
                ]],
                ['h', '2. Auskunft'],
                ['p', 'Kunde öffnen, „Datenauskunft“ anklicken (Manager oder Administrator) und die Datei mitsenden. Zusätzlich die Kundenseite drucken, wenn der Kunde eine lesbare Fassung möchte. Angaben über andere Personen in Notizen vorher prüfen und nötigenfalls schwärzen.'],
                ['box', "Guten Tag,\n\nSie haben am ____________ Auskunft über Ihre Daten verlangt. In der Anlage finden Sie eine Kopie der Daten, die wir über Sie gespeichert haben. Zwecke, Rechtsgrundlagen, Empfänger, Speicherdauer, Herkunft der Daten und Ihre Rechte, einschließlich des Beschwerderechts, entnehmen Sie bitte den beigefügten Datenschutzhinweisen. Konkret haben folgende Empfänger Daten von Ihnen erhalten: ____________. Eine automatisierte Entscheidungsfindung findet nicht statt.\n\n$close"],
                ['p', 'Sind keine Daten vorhanden: „Wir haben keine Daten zu Ihrer Person gespeichert, außer Ihrer Anfrage und dieser Antwort.“'],
                ['h', '3. Berichtigung'],
                ['p', 'Daten im System ändern und die Änderung bestätigen. Empfänger, die falsche Daten erhalten haben, informieren (Art. 19 DSGVO).'],
                ['h', '4. Löschung'],
                ['p', 'Prüfen, ob ein Grund zur Aufbewahrung besteht: offener Auftrag, Ansprüche, gesetzliche Aufbewahrung. Falls nicht, Kunde im System löschen. Falls ja, nur die nicht benötigten Daten löschen und den Grund mitteilen.'],
                ['box', "Guten Tag,\n\nIhrem Löschwunsch vom ____________ sind wir nachgekommen. Ihre Kunden-, Fahrzeug- und Auftragsdaten in unserem Werkstattsystem sind gelöscht. In Sicherungskopien verschwinden sie automatisch nach Ablauf der Aufbewahrungszeit und werden bis dahin nicht genutzt.\n\nFolgende Unterlagen müssen wir aufgrund gesetzlicher Pflichten noch aufbewahren: Rechnungen bis ____________. Wir nutzen sie nur noch dafür.\n\nWenn Sie damit nicht einverstanden sind, können Sie sich bei der Aufsichtsbehörde beschweren ($authority) oder den Rechtsweg beschreiten.\n\n$close"],
                ['h', '5. Widerspruch und Widerruf'],
                ['ul', [
                    'Widerspruch gegen Werbung oder Widerruf der Einwilligung: sofort umsetzen. Einträge zur Einwilligung im Kundenformular leeren, Datum des Widerrufs in den Notizen vermerken, Bestätigung senden.',
                    'Widerspruch gegen die Historie aus besonderen Gründen: Speicherung beenden, wenn nicht zwingende Gründe oder Rechtsansprüche entgegenstehen. Abwägung kurz festhalten.',
                ]],
                ['h', '6. Datenübertragbarkeit'],
                ['p', 'Die Datei aus „Datenauskunft“ ist im Format JSON und damit maschinenlesbar. Vor der Herausgabe auf die vom Kunden bereitgestellten Daten achten.'],
            ];

        case 'webseite':
            return [
                ['h', '1. Impressum (Angaben nach § 5 DDG)'],
                ['p', "{$v('firma')}\n{$v('strasse')}\n{$v('ort')}"],
                ['p', "Vertreten durch: {$v('vertreten')}\nTelefon: {$v('telefon')}\nE-Mail: {$v('email')}"
                    . ($has('register') ? "\nRegister: {$v('register')}" : '') . ($has('ustid') ? "\nUmsatzsteuer-ID: {$v('ustid')}" : '') . ($has('kammer') ? "\nZuständige Kammer: {$v('kammer')}" : '')],
                ['h', '2. Datenschutzhinweise für diese Anmeldeseite'],
                ['p', 'Verantwortlich ist der oben genannte Betrieb. ' . $dsb],
                ['p', "**Aufruf der Seite:** Der Server verarbeitet technisch nötige Daten wie IP-Adresse, Zeitpunkt, aufgerufene Seite und Browser, um die Seite auszuliefern und Angriffe abzuwehren. Rechtsgrundlage ist unser berechtigtes Interesse an einem sicheren Betrieb (Art. 6 Abs. 1 Buchst. f DSGVO). Die Server-Protokolle werden nach {$v('logtage')} Tagen gelöscht."],
                ['p', '**Cookie:** Wir setzen nur ein Sitzungs-Cookie. Es ist für die Anmeldung unbedingt erforderlich und braucht keine Einwilligung (§ 25 Abs. 2 Nr. 2 TDDDG). Es endet mit dem Schließen des Browsers. Es gibt kein Tracking und keine Inhalte von Dritten.'],
                ['p', '**Anmeldung:** Zugang haben nur Mitarbeiter. Bei Anmeldeversuchen verarbeiten wir Benutzername und IP-Adresse, um das Erraten von Passwörtern zu verhindern, sowie Angaben zum zweiten Faktor (Passkey oder Code).'],
                ['p', '**Empfänger:** ' . $processors . '. ' . $transfer],
                ['p', '**Ihre Rechte:** Sie haben das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung und Widerspruch. Beschwerden sind möglich bei: ' . $authority . '. Kunden der Werkstatt erhalten eigene Datenschutzhinweise.'],
            ];
    }
    return fail(404, 'Dieses Dokument gibt es nicht.');
}

/** Zerlegt Text in [Text, Stil]: '' normal, 'b' fett, 'gap' offene Angabe. */
function legal_runs(string $s): array
{
    $out = [];
    foreach (preg_split('/(\*\*.+?\*\*|\[\[.+?\]\])/su', $s, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $part) {
        $out[] = match (true) {
            str_starts_with($part, '**') => [substr($part, 2, -2), 'b'],
            str_starts_with($part, '[[') => ['[' . substr($part, 2, -2) . ']', 'gap'],
            default => [$part, ''],
        };
    }
    return $out;
}

function legal_html(array $blocks): void
{
    $t = function (string $s): string {
        return implode('', array_map(fn ($r) => match ($r[1]) { 'b' => '<b>' . text($r[0]) . '</b>', 'gap' => '<mark>' . text($r[0]) . '</mark>', default => text($r[0]) }, legal_runs($s)));
    };
    foreach ($blocks as $b) {
        switch ($b[0]) {
            case 'h': echo '<h2>' . $t($b[1]) . '</h2>'; break;
            case 'p': echo '<p>' . $t($b[1]) . '</p>'; break;
            case 'box': echo '<p class="box">' . $t($b[1]) . '</p>'; break;
            case 'ul':
            case 'check':
                echo '<ul' . ($b[0] === 'check' ? ' class="check"' : '') . '>';
                foreach ($b[1] as $i) { echo '<li>' . $t($i) . '</li>'; }
                echo '</ul>';
                break;
            case 'table':
                echo '<table><thead><tr>';
                foreach ($b[1] as $c) { echo '<th scope="col">' . $t($c) . '</th>'; }
                echo '</tr></thead><tbody>';
                foreach ($b[2] as $r) {
                    echo '<tr>';
                    foreach ($r as $i => $c) { echo '<td data-label="' . h($b[1][$i]) . '">' . $t($c) . '</td>'; }
                    echo '</tr>';
                }
                echo '</tbody></table>';
                break;
            case 'sign':
                echo '<div class="sign">';
                foreach ($b[1] as $s) { echo '<span>' . h($s) . '</span>'; }
                echo '</div>';
                break;
            case 'br': echo '<div class="pagebreak"></div>'; break;
        }
    }
}

/** Erzeugt eine Word-Datei (.docx) ohne zusätzliche Bibliothek. */
function legal_docx(string $title, array $blocks): string
{
    $x = fn (string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $runs = function (string $s, bool $bold = false) use ($x): string {
        $o = '';
        foreach (legal_runs($s) as [$text, $style]) {
            $pr = ($bold || $style === 'b' ? '<w:b/>' : '') . ($style === 'gap' ? '<w:highlight w:val="yellow"/>' : '');
            $o .= '<w:r>' . ($pr ? "<w:rPr>$pr</w:rPr>" : '') . implode('<w:br/>', array_map(fn ($l) => '<w:t xml:space="preserve">' . $x($l) . '</w:t>', explode("\n", $text))) . '</w:r>';
        }
        return $o;
    };
    $p = fn (string $inner, string $pr = ''): string => '<w:p>' . ($pr ? "<w:pPr>$pr</w:pPr>" : '') . $inner . '</w:p>';
    $body = $p($runs($title), '<w:pStyle w:val="Title"/>');
    foreach ($blocks as $b) {
        switch ($b[0]) {
            case 'h': $body .= $p($runs($b[1]), '<w:pStyle w:val="Heading1"/>'); break;
            case 'p': $body .= $p($runs($b[1])); break;
            case 'box': $body .= $p($runs($b[1]), '<w:pStyle w:val="Box"/>'); break;
            case 'ul':
            case 'check':
                foreach ($b[1] as $i) {
                    $body .= $p('<w:r><w:t>' . ($b[0] === 'check' ? '☐' : '•') . '</w:t></w:r><w:r><w:tab/></w:r>' . $runs($i), '<w:pStyle w:val="ListItem"/>');
                }
                break;
            case 'table':
                $n = count($b[1]);
                $w = $n === 2 ? [2900, 6738] : array_fill(0, $n, intdiv(9638, $n));
                $cell = fn (string $c, int $i, bool $head) => '<w:tc><w:tcPr><w:tcW w:w="' . $w[$i] . '" w:type="dxa"/>' . ($head ? '<w:shd w:val="clear" w:color="auto" w:fill="E3EFF2"/>' : '') . '</w:tcPr>' . $p($runs($c, $head), '<w:pStyle w:val="Cell"/>') . '</w:tc>';
                $body .= '<w:tbl><w:tblPr><w:tblW w:w="9638" w:type="dxa"/><w:tblBorders>';
                foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $s) { $body .= "<w:$s w:val=\"single\" w:sz=\"4\" w:space=\"0\" w:color=\"9AAAB0\"/>"; }
                $body .= '</w:tblBorders><w:tblLayout w:type="fixed"/><w:tblCellMar><w:left w:w="100" w:type="dxa"/><w:right w:w="100" w:type="dxa"/></w:tblCellMar></w:tblPr><w:tblGrid>' . implode('', array_map(fn ($i) => "<w:gridCol w:w=\"$i\"/>", $w)) . '</w:tblGrid>';
                $body .= '<w:tr><w:trPr><w:cantSplit/><w:tblHeader/></w:trPr>' . implode('', array_map(fn ($c, $i) => $cell($c, $i, true), $b[1], array_keys($b[1]))) . '</w:tr>';
                foreach ($b[2] as $r) {
                    $empty = in_array('', array_slice($r, 1), true) ? '<w:trHeight w:val="560" w:hRule="atLeast"/>' : '';
                    $body .= "<w:tr><w:trPr><w:cantSplit/>$empty</w:trPr>" . implode('', array_map(fn ($c, $i) => $cell($c, $i, false), $r, array_keys($r))) . '</w:tr>';
                }
                $body .= '</w:tbl>' . $p('', '<w:spacing w:after="60"/>');
                break;
            case 'sign':
                $body .= $p($runs(str_repeat('_', 26) . "\t" . str_repeat('_', 36)), '<w:keepNext/><w:tabs><w:tab w:val="left" w:pos="4200"/></w:tabs><w:spacing w:before="800" w:after="0"/>');
                $body .= $p('<w:r><w:t>' . $x($b[1][0]) . '</w:t></w:r><w:r><w:tab/></w:r><w:r><w:t>' . $x($b[1][1]) . '</w:t></w:r>', '<w:tabs><w:tab w:val="left" w:pos="4200"/></w:tabs>');
                break;
            case 'br': $body .= $p('<w:r><w:br w:type="page"/></w:r>'); break;
        }
    }
    // Tabulatoren im Unterschriftenfeld als echte Word-Tabulatoren
    $body = str_replace("\t", '</w:t><w:tab/><w:t xml:space="preserve">', $body);
    $ns = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"';
    $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $style = fn (string $id, string $name, string $ppr, string $rpr) => "<w:style w:type=\"paragraph\" w:styleId=\"$id\"><w:name w:val=\"$name\"/><w:basedOn w:val=\"Normal\"/><w:qFormat/><w:pPr>$ppr</w:pPr><w:rPr>$rpr</w:rPr></w:style>";
    $files = [
        '[Content_Types].xml' => "$head<Types xmlns=\"http://schemas.openxmlformats.org/package/2006/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/><Override PartName=\"/word/document.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml\"/><Override PartName=\"/word/styles.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml\"/><Override PartName=\"/word/footer1.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml\"/></Types>",
        '_rels/.rels' => "$head<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument\" Target=\"word/document.xml\"/></Relationships>",
        'word/_rels/document.xml.rels' => "$head<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/><Relationship Id=\"rId2\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer\" Target=\"footer1.xml\"/></Relationships>",
        'word/styles.xml' => "$head<w:styles $ns><w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii=\"Arial\" w:hAnsi=\"Arial\" w:cs=\"Arial\"/><w:sz w:val=\"20\"/><w:lang w:val=\"de-DE\"/></w:rPr></w:rPrDefault><w:pPrDefault><w:pPr><w:spacing w:after=\"110\" w:line=\"264\" w:lineRule=\"auto\"/></w:pPr></w:pPrDefault></w:docDefaults><w:style w:type=\"paragraph\" w:default=\"1\" w:styleId=\"Normal\"><w:name w:val=\"Normal\"/></w:style>"
            . $style('Title', 'Title', '<w:spacing w:after="200"/>', '<w:b/><w:sz w:val="34"/>')
            . $style('Heading1', 'heading 1', '<w:keepNext/><w:spacing w:before="220" w:after="80"/><w:outlineLvl w:val="0"/>', '<w:b/><w:sz w:val="23"/>')
            . $style('ListItem', 'List Item', '<w:tabs><w:tab w:val="left" w:pos="400"/></w:tabs><w:spacing w:after="70"/><w:ind w:left="400" w:hanging="400"/>', '')
            . $style('Box', 'Hinweis', '<w:pBdr><w:top w:val="single" w:sz="4" w:space="6" w:color="0B6478"/><w:left w:val="single" w:sz="4" w:space="6" w:color="0B6478"/><w:bottom w:val="single" w:sz="4" w:space="6" w:color="0B6478"/><w:right w:val="single" w:sz="4" w:space="6" w:color="0B6478"/></w:pBdr><w:spacing w:before="140" w:after="180"/><w:ind w:left="140" w:right="140"/>', '')
            . $style('Cell', 'Tabelle', '<w:spacing w:before="40" w:after="40"/>', '<w:sz w:val="18"/>') . '</w:styles>',
        'word/footer1.xml' => "$head<w:ftr $ns>" . $p('<w:r><w:rPr><w:sz w:val="16"/></w:rPr><w:t xml:space="preserve">' . $x($title . ' · Stand ' . date('d.m.Y') . ' · Seite ') . '</w:t></w:r><w:r><w:rPr><w:sz w:val="16"/></w:rPr><w:fldChar w:fldCharType="begin"/></w:r><w:r><w:rPr><w:sz w:val="16"/></w:rPr><w:instrText xml:space="preserve"> PAGE </w:instrText></w:r><w:r><w:rPr><w:sz w:val="16"/></w:rPr><w:fldChar w:fldCharType="end"/></w:r>') . '</w:ftr>',
        'word/document.xml' => "$head<w:document $ns><w:body>$body<w:sectPr><w:footerReference w:type=\"default\" r:id=\"rId2\"/><w:pgSz w:w=\"11906\" w:h=\"16838\"/><w:pgMar w:top=\"1134\" w:right=\"1134\" w:bottom=\"1134\" w:left=\"1134\" w:header=\"600\" w:footer=\"600\" w:gutter=\"0\"/></w:sectPr></w:body></w:document>",
    ];
    return zip_bytes($files);
}

/** Packt [Name => Inhalt] in eine ZIP-Datei und gibt sie als Text zurück. */
function zip_bytes(array $files): string
{
    if (!class_exists('ZipArchive')) {
        fail(500, 'Die PHP-Erweiterung „zip“ fehlt. Bitte in Plesk aktivieren. Drucken und als PDF speichern geht auch ohne sie.');
    }
    $tmp = tempnam(data_dir(), 'zip');
    try {
        $z = new ZipArchive();
        $z->open($tmp, ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $z->addFromString($name, $content);
        }
        $z->close();
        return (string) file_get_contents($tmp);
    } finally {
        @unlink($tmp);
    }
}

function legal_filename(string $key): string
{
    $nr = array_search($key, array_keys(legal_docs()), true) + 1;
    $name = strtr(legal_docs()[$key][0], ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'Ä' => 'Ae', 'Ö' => 'Oe', 'Ü' => 'Ue', ',' => '', ' ' => '-']);
    return sprintf('%02d-%s.docx', $nr, $name);
}

function send_file(string $name, string $type, string $content): void
{
    header("Content-Type: $type");
    header('Content-Length: ' . strlen($content));
    header("Content-Disposition: attachment; filename=\"$name\"");
    echo $content;
}

/* ---------- Seiten ---------- */

function page_rechtliches(): void
{
    $data = legal_data();
    $err = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_admin();
        [$data, $err] = read_fields(legal_fields());
        if (!$err) {
            set_setting('legal', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            audit('Firmenangaben geändert');
            flash('Gespeichert. Alle Dokumente sind aktualisiert.');
            redirect(url('rechtliches'));
        }
        http_response_code(422);
    }
    $missing = legal_missing();
    render('Rechtliche Dokumente', function () use ($data, $err, $missing) { ?>
        <div class="head"><h1>Rechtliche Dokumente</h1>
            <?php if (can_manage()): ?><a class="btn" href="<?= h(url('loeschpruefung')) ?>">Löschprüfung</a><?php endif ?>
            <a class="btn primary" href="<?= h(url('dokument', ['alle' => 1])) ?>" download>Alle herunterladen</a></div>
        <?php if (is_admin()): ?>
            <?php if ($missing): ?><p class="flash warn">Noch fehlen Firmenangaben. In den Dokumenten sind die Lücken gelb markiert.</p>
            <?php elseif ($data['avv'] === ''): ?><p class="flash warn">Der Vertrag zur Auftragsverarbeitung mit Ihrem Server-Anbieter ist noch nicht eingetragen. Speichern Sie bis dahin keine echten Kundendaten.</p><?php endif ?>
            <?php if (!$missing && (int) $data['personen'] >= 20 && $data['dsb'] === ''): ?><p class="flash bad">Ab 20 Personen ist ein Datenschutzbeauftragter Pflicht. Bitte benennen und eintragen.</p><?php endif ?>
            <?php if (!$missing && $data['standort'] === 'Außerhalb der EU / des EWR'): ?><p class="flash bad">Der Server steht außerhalb der EU. Dafür brauchen Sie eine eigene rechtliche Grundlage, lassen Sie sich beraten.</p><?php endif ?>
            <details class="card"<?= $missing || $err ? ' open' : '' ?>><summary><strong>Firmenangaben</strong></summary>
                <p>Einmal ausfüllen. Die Angaben erscheinen in allen Dokumenten.</p>
                <form class="form" method="post" action="<?= h(url('rechtliches')) ?>" novalidate><?= csrf_field() ?>
                    <?php foreach (legal_fields() as $k => $f) { field($k, $f, (string) $data[$k], $err[$k] ?? null); } ?>
                    <div class="buttons wide"><button class="btn primary">Speichern</button></div>
                </form></details>
        <?php elseif ($missing): ?><p class="flash warn">Die Firmenangaben sind noch nicht vollständig, Lücken sind gelb markiert. Bitte einen Administrator, sie zu ergänzen.</p><?php endif ?>
        <div class="card list">
            <?php foreach (legal_docs() as $k => [$title, $sub]): ?>
                <div class="row doc"><a class="grow" href="<?= h(url('dokument', ['d' => $k])) ?>"><strong><?= h($title) ?></strong><br><small><?= h($sub) ?></small></a>
                    <a class="btn" href="<?= h(url('dokument', ['d' => $k, 'word' => 1])) ?>" download aria-label="<?= h($title) ?> als Word-Datei">Word</a></div>
            <?php endforeach ?>
        </div>
        <p class="hint">Öffnen Sie ein Dokument, um es zu drucken oder als PDF zu speichern. Vorlagen mit Stand <?= h(LEGAL_STATE) ?>. Sie ersetzen keine Rechtsberatung. Lassen Sie sie vor dem Einsatz prüfen.</p>
    <?php }, is_admin() ? 'verwaltung' : '');
}

function page_dokument(): void
{
    $docs = legal_docs();
    if (get('alle') === '1') {
        $files = [];
        foreach ($docs as $k => $doc) {
            $files[legal_filename($k)] = legal_docx($doc[0], legal_content($k));
        }
        send_file('datenschutz-unterlagen.zip', 'application/zip', zip_bytes($files));
        return;
    }
    $key = get('d');
    $doc = $docs[$key] ?? fail(404, 'Dieses Dokument gibt es nicht.');
    $content = legal_content($key);
    if (get('word') === '1') {
        send_file(legal_filename($key), 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', legal_docx($doc[0], $content));
        return;
    }
    render($doc[0], function () use ($key, $doc, $content) {
        crumbs(['Rechtliche Dokumente' => url('rechtliches'), $doc[0] => null]); ?>
        <div class="head noprint"><span class="grow"></span><button class="btn" type="button" data-print>Drucken / PDF</button>
            <a class="btn primary" href="<?= h(url('dokument', ['d' => $key, 'word' => 1])) ?>" download>Word-Datei</a></div>
        <article class="card legal"><h1><?= h($doc[0]) ?></h1><?php legal_html($content) ?><p class="meta">Stand <?= date('d.m.Y') ?></p></article>
    <?php }, is_admin() ? 'verwaltung' : '');
}

/** Öffentlich erreichbar, sobald die Firmenangaben vollständig sind. */
function page_datenschutz(): void
{
    if (legal_missing()) {
        fail(404, 'Diese Seite ist noch nicht eingerichtet.');
    }
    render('Impressum und Datenschutz', function () { ?>
        <article class="card legal"><h1>Impressum und Datenschutz</h1><?php legal_html(legal_content('webseite')) ?>
        <p class="noprint"><a href="<?= h(url('start')) ?>">Zurück</a></p></article>
    <?php });
}

/** Kunden, deren letzter Vorgang so lange zurückliegt, dass die Löschung zu prüfen ist. */
function page_loeschpruefung(): void
{
    require_manager();
    $cut = ((int) date('Y') - RETENTION_YEARS) . '-01-01';
    // Letzter Vorgang: Neuanlage von Kunde oder Fahrzeug, jüngster Eintrag, Termin oder Vormerkung. Reine Korrekturen verlängern nicht.
    $list = rows("SELECT * FROM (SELECT c.*, MAX(substr(c.created_at, 1, 10),
            COALESCE((SELECT MAX(substr(v.created_at, 1, 10)) FROM vehicles v WHERE v.customer_id = c.id), ''),
            COALESCE((SELECT MAX(x.date) FROM history x JOIN vehicles v ON v.id = x.vehicle_id WHERE v.customer_id = c.id), ''),
            COALESCE((SELECT MAX(a.date) FROM appointments a WHERE a.customer_id = c.id AND a.status <> 'Abgesagt'), ''),
            COALESCE((SELECT MAX(substr(t.created_at, 1, 10)) FROM todos t WHERE t.customer_id = c.id), '')) AS last
        FROM customers c) WHERE last < ? ORDER BY last LIMIT 500", [$cut]);
    render('Löschprüfung', function () use ($list, $cut) {
        crumbs(['Rechtliche Dokumente' => url('rechtliches'), 'Löschprüfung' => null]); ?>
        <h1>Löschprüfung</h1>
        <p>Diese Kunden hatten ihren letzten Vorgang vor dem <?= h(de_date($cut)) ?>. Prüfen Sie, ob noch ein Grund zur Aufbewahrung besteht. Falls nicht, löschen Sie den Kunden.</p>
        <?php if (!$list): ?><p class="empty">Derzeit ist nichts zu löschen.</p>
        <?php else: ?><p class="meta"><?= count($list) ?> zu prüfen</p><div class="card list">
            <?php foreach ($list as $c): ?>
                <a class="row" href="<?= h(url('kunde', ['id' => $c['id']])) ?>"><span class="grow"><strong><?= h(customer_name($c)) ?></strong><br><small><?= h($c['notes'] !== '' ? mb_strimwidth($c['notes'], 0, 90, ' …') : trim("{$c['zip']} {$c['city']}")) ?></small></span><span class="tag late">zuletzt <?= h(de_date($c['last'])) ?></span></a>
            <?php endforeach ?></div>
        <?php endif;
    }, 'verwaltung');
}
