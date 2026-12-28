# LoxBerry-Plugin: GARDENA smart system

## Neu in 1.2.41

- **Ansagen und SignalBot:** Steht dieselbe Meldung mehrfach in der Warteliste, geht sie nur einmal hinaus. Was während einer laufenden Ansage dazukommt, geht gleich danach hinaus und bleibt nicht liegen. Tritt dieselbe Störung nach einer Entwarnung bald wieder ein und hält an, kommt die zweite Meldung, sobald die eingestellte Sperre („Dieselbe Meldung frühestens wieder nach“) vorbei ist; bisher blieb sie aus. Wer die Ansage ausschaltet, während eine Meldung noch auf das Ende der Sperre wartet, bekommt sie über SignalBot, sofern das eingeschaltet ist.
- **Behoben – schwache Batterie verschwiegen:** Eine schwache Batterie wird je Gerät höchstens einmal in 24 Stunden gemeldet. Wurde sie innerhalb dieser Zeit noch einmal schwach, blieb die Meldung bisher ganz aus. Jetzt kommt sie nach Ablauf der 24 Stunden, wenn die Batterie dann noch schwach ist.
- **Behoben – Störung nach dem Wiedereinschalten verschwiegen:** Waren Ansage und Meldung, ein einzelner Anlass oder das ganze Plugin eine Zeit lang ausgeschaltet, kam eine Störung, die beim Einschalten bestand, bisher nicht, wenn vor dem Ausschalten schon eine gemeldet war. Jetzt kommt sie einmal.
- **Behoben – dieselbe Störung jede Stunde gemeldet:** Ließ sich der Datenordner nicht beschreiben, etwa weil die Speicherkarte voll war, kam dieselbe Ventilstörung nach jeder Sperre von vorn. Jetzt kommt sie einmal.
- **Behoben – Störung zweimal gemeldet:** Lieferte Gardena für ein gestörtes Ventil zwischendurch keinen Zustand (`UNAVAILABLE`), galt die Störung als vorbei und wurde danach noch einmal gemeldet. Jetzt bleibt sie gemerkt, bis wieder ein gültiger Zustand kommt.
- **Zurückgestellte Uhr:** War ein größerer Abstand als fünf Minuten eingestellt und wurde die Uhr des LoxBerry zurückgestellt, ruhte der Abruf, bis die alte Uhrzeit wieder erreicht war. Jetzt läuft er weiter.
- **Volle oder gesperrte Speicherkarte:** Ließ sich der Konfigurationsordner nicht beschreiben, fragte das Plugin die Gardena-Cloud bei jedem Lauf ab statt im eingestellten Abstand, und der Healthcheck meldete einen veralteten Abruf. Jetzt bleibt der Abstand erhalten, und der Healthcheck nennt den Ordner als Grund.
- **SignalBot ohne Broker:** Ist der MQTT-Broker gerade nicht erreichbar, holt das Plugin die Meldung nach, sobald er wieder da ist. Bisher ging sie verloren.

## Neu in 1.2.40

- **Neu – Zustand im Healthcheck des LoxBerry:** Das Plugin meldet dem LoxBerry selbst, ob es arbeitet. Geprüft wird: ob die Einstellungen lesbar und vollständig sind, wie lange der letzte gelungene Abruf bei Husqvarna her ist, ob das Konto Geräte enthält, welche Geräte keine Verbindung zur Cloud haben und welche Batterie fast leer ist. Zu sehen ist das in LoxBerry unter *Healthcheck*.
- Fehlt in der `general.json` die Angabe, ob das MQTT-Gateway von selbst startet (LoxBerry 3.0), gilt es jetzt wie bei LoxBerry selbst als eingeschaltet. Bisher meldete das Plugin dort zu Unrecht, das Gateway sei aus.
- Fehlt die Einstellungsdatei oder ist sie leer oder beschädigt, etwa nach einem Stromausfall, holt das Öffnen der Plugin-Seite die Einstellungen aus der Zweitschrift zurück und sagt es. Bis dahin sendet der Abruf nichts und räumt auch nichts im Broker ab. Bisher ersetzte die Seite das Zugriffstoken durch ein neues, wenn die Datei fehlte. Auch eine Aktualisierung überschreibt die Zweitschrift nicht mehr mit einer abgeschnittenen Datei.
- Bricht eine Aktualisierung ab, liegen danach die mitgelieferten Werkseinstellungen im Konfigurationsordner. Das Plugin erkennt das jetzt und holt die eigenen Einstellungen aus der Zweitschrift zurück. Bisher galten dann die Werkseinstellungen.
- Ist der gewählte Miniserver im LoxBerry nicht mehr eingetragen, sagt der Healthcheck genau das.
- Wird eine abgebrochene Aktualisierung wiederholt, etwa nach einem Stromausfall, kommen Einstellungen und Daten auf den Stand davor zurück.
- Springt die Uhr des LoxBerry während einer Aktualisierung zurück, ruht der Hintergrundlauf trotzdem bis zu ihrem Ende. Bisher konnte er mitten in der Aktualisierung anlaufen.

## Neu in 1.2.39

- **Reiter Schaubild:** Mäher, Ventile, Steckdosen und Sensoren als Karten mit Zustand, Batterie und Restlaufzeit, dazu die Bodenfeuchte als Ringe. Geschaltet werden kann daraus erst, wenn der Haken dafür gesetzt ist; ab Werk ist er aus.
- Beschriftungen sind mit ihrem Eingabefeld verbunden: Ein Klick auf den Text setzt den Cursor in das Feld, und ein Vorleseprogramm nennt es.
- Kommt ein Eingabewert als Liste statt als Text, antwortet das Plugin mit „400“ und einer Erklärung statt mit einer PHP-Meldung.
- Reiter *Test*: Ist ein Eintrag der Sprachausgabe ungültig, nennt die Prüfzeile ihn samt Grund. Bisher stand dort nur, dass die Ansage aus ist.

## Neu in 1.2.38

- Gemeinsames Sprachmodul 1.5.1 (Beitrag von Liver64, AWM-Abfuhr PR #4): Ist das Plugin Sonos4Lox auf demselben LoxBerry installiert und sind dort Zonen eingerichtet, wird die Sonos-Zone (Sprachausgabe und weitere Ausgabeziele) aus einer Liste gewählt statt von Hand eingetippt. Ohne Sonos4Lox bleibt das Eingabefeld. Ein gespeicherter Zonenname, den Sonos4Lox nicht mehr kennt, bleibt erhalten und wählbar.
- Interne Verweise in Kommentaren vereinheitlicht; am Verhalten ändert sich nichts.

## Neu in 1.2.37

- **Themen-Präfix auf einem gemeinsamen Bereich (Entscheidung des Hausherrn 23.11.2026 „Nur gemeinsame Bereiche“):** Ein MQTT-Präfix, das einer der gemeinsamen Bereiche unter `haus/` ist oder darin beginnt (`haus/<bereich>` bzw. `haus/<bereich>/…` für abfahrt, abfuhr, alarm, ansage, anwesenheit, energie, fahrzeug, kalender, klima, pv, raumklima, sonne, speicher, strompreis, szene, tag, tuer, usv, wetter), weisen Speichern im Reiter *MQTT* und das Zurückspielen einer Sicherung jetzt mit Namen ab: Dort liefern die Plugins einander Zustände ohne eigenes Präfix. `haus` allein und andere Präfixe unter `haus/` (etwa `haus/fenster`) bleiben erlaubt; Groß und Klein zählen wie bei MQTT. Ist ein solches Präfix schon gespeichert, ändert sich am Betrieb nichts – das Plugin sendet weiter darunter, nennt es einmal im Protokoll, und der Reiter *Test* zeigt die Zeile „Liegt das Themen-Präfix außerhalb der gemeinsamen Bereiche unter haus/?“ rot. Liste und Texte kommen aus dem gemeinsamen Modul `haus_bereiche.php`.
- **Statusmeldungen an SignalBot (Auftrag des Hausherrn 23.11.2026):** Im Reiter *Einstellungen* steht unter den Sprachansagen der neue Block „Meldungen an SignalBot“, ab Werk aus. Eingeschaltet schickt das Plugin dieselben Anlässe, die es ansagen kann – je Anlass eigener Haken, auch ohne eingerichtete Ansage – als Nachricht über MQTT an das Plugin SignalBot (Thema `haus/meldung/<ordner>`, nie retained; SignalBot ab 0.9.44 mit „Meldungen unter haus/meldung annehmen“ und diesem Ordner unter „Meldungen anderer Plugins annehmen von“). Dieselbe Meldung frühestens wieder nach der eingestellten Sperre (Vorgabe 60 Minuten), „wieder da“ nur nach einer gemeldeten Störung, höchstens 10 Nachrichten je Stunde, darüber eine Sammelzeile; die Nachtruhe stellt SignalBot. Ein Text, der wie ein Zugangsdatum aussieht, geht nicht hinaus. Der Knopf „Testmeldung senden“ prüft den Weg mit Quittung, die Zeile darunter nennt die letzte. Gemeinsames Modul `meldung.php`, Texte im Abschnitt `[SIGNALMELDUNG]`.
- Gemeinsames Sicherungsmodul auf 1.3.0 nachgezogen (Einheitlichkeit, wie in der Welle Lade-Beanstandungen); am Verhalten von „Einstellungen sichern“ und „Einstellungen zurückspielen“ ändert sich nichts.

## Neu in 1.2.36

- Gemeinsames Sprachmodul 1.5.0 (Entscheidung des Hausherrn 22.11.2026): Die Nachtruhe der Ansagen kann an Nicht-Schultagen (Samstag, Sonntag, Feiertage, Ferien) später enden. Neues Feld „Nachtruhe an Nicht-Schultagen bis“ bei „Wann gesprochen wird“, ab Werk leer: Dann gilt die Zeit, die im Plugin Ferien und Feiertage eingestellt ist (MQTT-Thema `haus/ansage/nachtruhe_frei_bis`); ohne sie endet die Nachtruhe wie an Schultagen. Ob heute ein Schultag ist, sagt `haus/kalender/heute/frei` (nur bei `haus/kalender/datum` = heute); ohne diese Aussage zählen nur Samstag und Sonntag. Dringende Ansagen übergehen die Nachtruhe wie bisher. Ohne Vorgabe und ohne eigene Zeit ändert sich nichts.
- Reiter Test: neue Zeile zum Ende der Nachtruhe an Nicht-Schultagen (Quelle der Zeit, Art des heutigen Tages).

## Neu in 1.2.35

- Die Kopfzeile zeigt jetzt die installierte Fassung, einheitlich in allen Plugins.

## Neu in 1.2.34

- **Neu – Prüfzeile „Ist die Systemuhr synchron?“ (gemeinsames Uhrmodul):** Der Reiter „Test“ vergleicht die Systemuhr des LoxBerry mit der Kopfzeile Date der Antworten von der Gardena-Cloud (Husqvarna) und meldet nur: Haken bis 30 s Abweichung, gelber Punkt darüber, ohne Messung „nicht feststellbar“. `timedatectl` steht nur als Hinweis dabei. Die letzte Abweichung liegt in `data/plugins/gardenasmartsystem/uhr.json`; dafür liest das Plugin bei den Abrufe über curl die Kopfzeile Date mit, am Abruf selbst ändert sich nichts. Ob eine falsche Uhr die Anmeldung bricht, ist nicht gemessen. Gemessen auf dem Arbeitsrechner: Selbsttest des Moduls unter PHP 7.4, 8.4 und 8.5 und mit Python, Kreuzprobe PHP/Python, Syntax aller geänderten Dateien; die Messung gegen die echte Cloud und am Gerät ist nicht gemessen.

## Neu in 1.2.33

- **Behoben – Takte liefen während des Updates:** Während einer Aktualisierung ruhen jetzt beide Takte (Minutentakt mit dem Wächter der Befehlsbrücke, Abruf alle fünf Minuten). Bis 1.2.32 lief der Minutentakt in der Lücke zwischen dem Löschen der alten Fassung und `postinstall.sh` und legte `befehle/waechter.json` und die Sperrdatei im Datenordner neu an. Ist die Marke eine Stunde oder älter, liegt sie in der Zukunft oder enthält sie keine Unixzeit, gilt sie nicht, damit eine abgebrochene Aktualisierung den Takt nicht dauerhaft stilllegt. Alle Plugins dieser Reihe fragen die Marke mit demselben Block ab. Es wirkt schon beim Update auf diese Fassung, denn der Installer legt die Takte der neuen Fassung vor der Lücke an, und das `preupgrade.sh` der neuen Fassung legt die Marke an. Gemessen in einer Nachstellung des Update-Ablaufs auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Geändert – Befehlsbrücke 1.0.3:** Während einer Aktualisierung legen Wächter und Start der Befehlsbrücke nichts mehr an. Bis 1.0.2 entstanden in der Lücke `befehle/`, die Optionsdateien und die Sperrdatei, bevor die Marke den Start abwies. Gemessen in einer Nachstellung auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Gemeinsames Sprachmodul 1.4.4:** Das Modul bringt einen gemeinsamen Weg mit, die Einstellungen der Sprachausgabe in der Konfiguration zu prüfen: unbekannte Einträge verwerfen, jeden ungültigen Eintrag einzeln nennen und alles mit denselben Sätzen melden. Dieses Plugin ruft diesen Weg nicht auf; an seinem Verhalten ändert sich dadurch nichts. Gemessen auf dem Arbeitsrechner: Abschrift byte-gleich mit der Stammfassung 1.4.4, Abschnitt [ANSAGE] der Sprachdateien um die drei Sätze dieses Wegs ergänzt und gleich der Textdatei 1.4.4 (317 Schlüssel), Syntax unter PHP 7.4 und 8.4; am Gerät nicht gemessen.

## Neu in 1.2.32

- **Einstellungen sichern und zurückspielen mit dem gemeinsamen Sicherungsmodul 1.2.11 statt 1.2.9:** Neu in 1.2.10 ist, dass ein leerer Wert auch in einem Teil der Sicherung, der nur aus einem einzelnen Wert besteht (etwa einem Zugangsschlüssel in einer eigenen Datei), einen gesetzten Wert nicht mehr überschreibt; er bleibt stehen und wird in der Meldung genannt. Dieses Plugin führt keinen solchen Teil; an seinem Verhalten ändert sich dadurch nichts. Gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4 (4 Vorfassungen zurückgespielt). Am Gerät nicht gemessen.
- **Sicherungsmodul 1.2.11:** Wandelt ein Plugin beim Zurückspielen eine Sicherung aus einer Textdatei um, sagt die Meldung das jetzt mit einem gemeinsamen Satz, und Mängel darin werden in allen Plugins mit denselben Bezeichnungen genannt. Dieses Plugin wandelt keine Textdateien um; an seinem Verhalten ändert sich dadurch nichts. Gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4. Am Gerät nicht gemessen.

## Neu in 1.2.31

- **Einstellungen sichern und zurückspielen mit dem gemeinsamen Sicherungsmodul 1.2.9 statt 1.2.6:** Die übrigen Neuerungen der Modulfassungen bis 1.2.9 betreffen Fähigkeiten, die dieses Plugin nicht nutzt; an ihm ändert sich dadurch nichts.
- **Knopf „Dokumentation“:** `plugin.cfg` nennt jetzt `WEBSITE=` mit diesem Repository; LoxBerry übernimmt die Adresse bei der Installation und zeigt sie in der Plugin-Verwaltung als Knopf.
- Sicherungen der früheren Fassungen werden weiter angenommen wie bisher; gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4, der über einen Webserver die echten Knöpfe drückt und 4 Vorfassungen zurückspielt. Am Gerät nicht gemessen.

## Neu in 1.2.30

- **Verhalten geändert – „Einstellungen zurückspielen“ speichert genau den Stand der Sicherung:** Gemeinsames Sicherungsmodul 1.2.6 (bisher 1.2.3).
  - Eine Einstellung, die in der `gardena.cfg` steht, dieser Fassung aber unbekannt ist (etwa der Rest einer älteren Fassung oder eine Bearbeitung von Hand), fällt beim Zurückspielen weg – oben in der Datei wie im Block der Sprachausgabe (`tts`). Meldung und Protokollzeile nennen sie mit Namen, nie mit Wert. Bis 1.2.29 blieb sie stehen.
  - Jede unbekannte Einstellung wird genau einmal genannt: als verworfen, wenn sie in der Sicherungsdatei steht, sonst als aus den geltenden Einstellungen entfernt.
  - Unberührt bleiben wie bisher: das Zugriffstoken, wenn die Sicherung keines trägt; die Zeilen der Sprachausgabe, wenn die Sicherung aus einer Fassung stammt, die sie noch nicht kannte; der Vermerk, welches Sprechtoken aus Alexa-NG oder Chromecast4lox übernommen wurde.
- **Vermerk der übernommenen Sprechtoken in den Vorgaben:** `ansage_token_herkunft` steht jetzt in den Vorgaben der Sicherungsbeschreibung, wie bei den übrigen Plugins mit Sprachausgabe. In einer Sicherung steht er weiterhin nicht, beim Zurückspielen behält er seinen geltenden Wert. Für den Anwender ändert sich nichts.
- **Vervollständigen nennt unbekannte Einstellungen:** Fehlende Einstellungen werden wie bisher beim Laden der Oberfläche und beim Start des Abrufdienstes nachgetragen; unbekannte bleiben stehen. Die Protokollzeile dazu nennt sie jetzt mit Namen, nie mit Werten. Einen eigenen Knopf dafür hat dieses Plugin nicht.
  - Reiter *Test*: Eine neue Zeile nennt unbekannte Einstellungen in der `gardena.cfg` als Hinweis. Eine weitere Zeile misst das Vervollständigen an einer Probedatei in einem eigenen Ordner im temporären Verzeichnis (Name genannt, Wert nicht genannt, Einstellung geblieben, fehlender Schlüssel ergänzt); die echte Konfiguration bleibt dabei unberührt, die Probedatei wird wieder entfernt.
- **Berichtigt – leerer Vermerk in der `gardena.cfg`:** Bis 1.2.29 stand nach dem Speichern der Sprachausgabe ohne übernommenes Sprechtoken `ANSAGE_HERKUNFT=]` in der Datei – kein gültiges JSON; das Plugin las es als leeren Vermerk. Jetzt steht dort `{}`. Am Verhalten ändert sich nichts.
- **Verhalten geändert – die Befehlsbrücke ist nicht mehr Teil der Update-Sicherung:** `preupgrade.sh` nimmt den Ordner `befehle/` im Datenordner nicht mehr mit (gemeinsamer Baustein `upgrade_daten.sh` 1.1.0, Angabe `UPGD_OHNE="befehle"`; einheitlich in allen Plugins mit Befehlsbrücke). Darin liegen die Optionsdateien für Mosquitto mit dem Kennwort des MQTT-Brokers; sie stehen damit in keiner Update-Sicherung mehr.
  - Die Befehlsbrücke legt den Ordner beim Start nach dem Update selbst neu an, mit Benutzer und Kennwort aus den MQTT-Einstellungen des LoxBerry. Nachgestellt unter Linux (WSL) mit den Installationsskripten dieser Fassung in der Reihenfolge des Installers und der echten Befehlsbrücke, ohne Broker: Ordner 0700, Optionsdateien 0600 mit dem geltenden Kennwort. Auf einem LoxBerry ist das nicht gemessen.
  - Neu beginnt dabei der Zustand des Wächters (`waechter.json`, die Bremse gegen zu häufige Neustarts).

## Neu in 1.2.29

- **Verhalten geändert – Einstellungen sichern und zurückspielen über das gemeinsame Sicherungsmodul 1.2.3:** Die Knöpfe im Reiter *Einstellungen* arbeiten jetzt mit dem gemeinsamen Sicherungsmodul.
  - Die Sicherungsdatei trägt im Kopf das Kennzeichen `_plugin` = `LoxBerry-Plugin-GardenaSmartSystem`, die Fassung (`_fassung`), einen Hinweis (`_hinweis`) und den Zeitpunkt (`_stand`). Eine Datei mit dem Kennzeichen eines anderen Plugins wird als Ganzes abgewiesen.
  - Sicherungen von 1.2.3 bis 1.2.28 tragen kein Kennzeichen. Sie werden weiter angenommen, wenn sie die dreizehn Einstellungen tragen, die jede dieser Fassungen schrieb (`ENABLED`, `CLIENT_ID`, `CLIENT_SECRET`, `TOKEN`, `MINISERVER`, `UDP_ENABLED`, `UDPPORT`, `MQTT_ENABLED`, `MQTT_TOPIC`, `INTERVALL`, `AUSGENOMMEN`, `MESSER_INTERVALL`, `MESSER_BASIS`), und im Kopf höchstens `_warnung`; die Meldung sagt dann, dass eine ältere Sicherung erkannt wurde. Eine Datei ohne Kennzeichen, der eine dieser Einstellungen fehlt, wird als Ganzes abgewiesen.
  - Eine Einstellung, die diese Fassung nicht kennt, wird nicht übernommen und mit ihrem Namen gemeldet, nie mit ihrem Wert – oben in der Datei und in den Blöcken der Sprachausgabe (`tts`, `ansage_regeln`). Die übrigen Einstellungen werden zurückgespielt. Bis 1.2.28 wies ein unbekannter Name die ganze Datei ab. Das gilt auch für die Zeile `TTS` der `gardena.cfg`; trägt sie ein Sprechtoken, wird die Datei wie bisher abgewiesen.
  - Ein leerer Wert in der Sicherung überschreibt keinen bestehenden; der bisherige Wert bleibt, und die Meldung nennt den Namen. Bis 1.2.28 galt das nur für das Zugriffs- und das Ventil-Token: ein leeres `AUSGENOMMEN` oder `CLIENT_SECRET` überschrieb den gespeicherten Wert, ein leeres `MQTT_TOPIC` wies die Datei ab.
  - Zwischen dem Feld für die Sicherungsdatei und dem Knopf „Einstellungen zurückspielen“ steht ein Haken „Ja, die geltenden Einstellungen durch die Sicherung ersetzen“, ab Werk aus. Ohne ihn wird die Datei nicht gelesen und nichts geändert, und die Meldung sagt es.
  - Nach dem Zurückspielen prüft das Modul, ob die Zweitschrift neben dem Konfigurationsordner mitgezogen wurde, und meldet es, wenn nicht. Eine unbekannte Miniserver-Nummer wird zusammen mit allen anderen Beanstandungen gemeldet, nicht erst danach.
- Unverändert: Jeder Wert wird mit derselben Positivliste geprüft wie im Formular, die Sprachausgabe wie bisher; eine Datei mit einem unzulässigen Wert ändert gar nichts, und alle Beanstandungen werden genannt. Zugriffstoken, Application Key, Application Secret und Ventil-Token gehören in die Datei, die Sprechtoken nicht; eine Datei mit Sprechtoken wird abgewiesen. Einstellungen, die eine ältere Fassung noch nicht kannte (Ventil-Schnittstelle, Anlässe der Ansagen, Befehle über MQTT, Sprachausgabe und ihre Regeln, weitere Ausgabeziele), behalten ihren geltenden Wert, und die Meldung nennt sie. Die Datei darf höchstens 256 KB groß sein. Eine unlesbare `gardena.cfg` wird vor dem Zurückspielen beiseitegelegt. Ändern sich Application Key oder Secret, wird die zwischengespeicherte Anmeldung bei Husqvarna verworfen, und die Meldung sagt, wann der Abrufdienst die Einstellungen liest.
- **Der Datenordner übersteht ein Update:** Bei jedem Update löscht LoxBerry den Datenordner des Plugins (`data/plugins/gardenasmartsystem/`, darin unter anderem die Warteliste der Sprachansagen, das Merkmal für das Zurückspielen bei unlesbarer Konfiguration und unter `befehle/` der Zustand der Befehlsbrücke).
  - `preupgrade.sh` sichert jetzt über den gemeinsamen Baustein `upgrade_daten.sh` (Fassung 1.1.0; ohne die wahlweisen Angaben `UPGD_OHNE` und `upgd_bei_fehler`, die diese Linie nicht setzt, verhält er sich wie 1.0.0) den ganzen Datenordner mit Unterordnern, Rechten und Zeitstempeln neben den Ordner (`data/plugins/gardenasmartsystem.upgrade_daten/`, Ordner 0700), ohne Sperr- und PID-Dateien und Sockets, und zählt die Kopie Datei für Datei gegen. Die bisherige Sicherung der Konfiguration bleibt daneben unverändert.
  - `postinstall.sh` spielt als Erstes jede Datei zurück, die nach dem Update fehlt; bei einer Neuinstallation geschieht dort nichts. Was die neue Fassung schon angelegt hat, wird nicht überschrieben; was davon nicht aus dem Archiv stammt, nennt das Installationsprotokoll mit Namen. Danach wird die Sicherung entfernt.
  - Eine Sicherung, die älter als eine Stunde ist, wird nicht eingespielt und bleibt liegen; das Protokoll sagt es. Die Deinstallation räumt eine liegengebliebene Sicherung mit ab.
- **Verhalten geändert – lieber kein Update als ein leerer Datenordner:** Lässt sich der Datenordner nicht vollständig sichern (zu wenig Platz, fehlende Rechte, eine unlesbare Datei), meldet `preupgrade.sh` das mit `<FAIL>` und bricht die Aktualisierung ab; die bisherige Fassung bleibt mit ihrem Datenordner installiert.
- **Berichtigt – Aussagen über das MQTT-Gateway:** Zwei Hilfetexte im Reiter *Einbindung in Loxone* sagten, das MQTT-Gateway lege die Virtuellen Eingänge an (unter dem Thema mit `_` statt `/`, unter Gateway V1 auch für die Befehlsthemen). Das ist nicht gemessen; das Gateway ordnet die Werte nur über den Namen zu. Die Texte sagen jetzt, dass jeder Eingang in Loxone Config mit genau diesem Titel angelegt wird.
## Neu in 1.2.28

- Gemeinsames Sprachmodul 1.4.3: Als LoxBerry-Wurzel aus `LBHOMEDIR` gilt für die Sprachausgabe nur noch ein Ordner mit `config/plugins`, `data/plugins` und `config/system/general.json`; bis 1.4.2 genügte `config/system`, und ein Prüfstand oder Rest mit diesem Ordner wurde wie ein LoxBerry gelesen. Auf einem LoxBerry ändert sich nichts.

## Neu in 1.2.27

- Gemeinsames Sprachmodul 1.4.2: Wird eine Ansage bewusst nicht gesprochen (gerade eben schon gesagt, gesperrt oder Ruhezeit), steht das im Protokoll jetzt so – und nicht mehr als Fehler.

## Neu in 1.2.26

- **Update:** Scheitert die Sicherung oder die Marke, bricht das Update ab und die bisherige Fassung bleibt.
- **Sprechtoken:** Ein von Hand eingetragenes Alexa- oder Google-Token wird nicht mehr vom Token des Nachbar-Plugins überschrieben.
- **Formular:** Tafel- und HomePod-Felder gehören jetzt zu den Feldern, die eine Beanstandung im Formular mitführt und markiert. Ein beanstandeter Tafel- oder HomePod-Name bleibt zur Korrektur im Feld stehen.
- **Abschalten:** Ventil und Steckdose aus sowie Mäher parken gehen auch während der Sperre nach einem 429 und über der Grenze von 30 Befehlen je Stunde hinaus. Nur das Öffnen und Starten bleibt gebremst.

## Neu in 1.2.25

- Vor einem Download wird jeder offene Ausgabepuffer geleert: PHP-Warnungen oder Reste landen nicht mehr in der heruntergeladenen Datei.

## Neu in 1.2.24

* **Ansagen auch auf den offenen Dashboard-Tafeln, ab Werk an.** Mit Dashboard ab 0.9.40 und einer offenen Tafel kommt jede Ansage dieses Plugins auch dort an: Gong, Sprache und der Text groß. Ohne Dashboard oder ohne offene Tafel wird das Ziel ohne Fehler übergangen. Ausschalten: Reiter *Einstellungen*, Haken „Auch auf offenen Dashboard-Tafeln ansagen“; ein gespeichertes Aus bleibt. Es gelten dieselben Regeln wie für die Lautsprecher.
* **Gemeinsame Sprachausgabe 1.4.0.** Einstellungen und ein gespeichertes Aus bleiben, wie sie sind; am Gerät ist nichts einzurichten.

## Neu in 1.2.23

**Ab dieser Fassung sind die Sprachansagen ab Werk an, auch nach einem Update, wenn Sie die Ausgabeart nie gespeichert haben.** Eine gespeicherte Einstellung bleibt, wie sie ist, auch „aus“. **Ausschalten:** Reiter *Einstellungen*, Abschnitt Sprachausgabe, Ausgabeart **„aus“** wählen und speichern; das bleibt auch nach jedem weiteren Update aus.

* **Was angesagt wird:** Bewässerung beendet, Ventil gestört, Batterie schwach, jeder Anlass mit eigenem Haken; nachts schweigt alles davon.
* **Wohin:** ab Werk zugleich Loxone Music Server (braucht seine Adresse), Google-Lautsprecher über Chromecast4lox (braucht dort ein Standardgerät oder hier den Namen) und Amazon Echo über Alexa-NG. Ein Ziel, das nicht bereitsteht, wird ohne Fehler übergangen; der Reiter *Test* sagt, was ihm fehlt. Das Sprechtoken der beiden Plugins müssen Sie nicht abschreiben: Es wird übernommen, in der Konfiguration gespeichert und nachgezogen; ein von Hand eingetragenes bleibt.
* **Wann nicht:** Nachtruhe 22 bis 7 Uhr (einstellbar, wird nicht nachgeholt; dieses Plugin hat nichts Dringendes), dieselbe Ansage höchstens einmal in 30 Minuten (einstellbar) und solange Loxone das retained MQTT-Thema `haus/ansage/ruhe` auf 1 setzt. Die Testansage im Reiter *Test* spricht immer.
* **Der Minutenlauf wartet nicht auf Lautsprecher:** Gesprochen wird in einem eigenen Vorgang.
* **Berichtigt:** Der Leser der Haus-Themen hat jetzt auch beim Lesen eines Pakets eine feste Frist.


## Neu in 1.2.22

Pflegefassung der Nachtwelle (29.10.2026): die gemeinsamen Module auf dem Hausstand. Werte, Themen und Befehle bleiben,
wie sie sind; neu sind mehrere Lautsprecher gleichzeitig für die Ansagen.

* **Befehlsbrücke 1.0.2** (bisher 1.0.0): die Vorlage der MQTT-Befehle hat Windows-Zeilenenden wie die Ausfuhren der
  Loxone Config; `stop` legt als root nichts mehr an, `befehle_start.log` wird gekappt, eine leere Uhr startet den
  Dienst nicht, der Befehlsordner ist nur für das Plugin lesbar (0700).
* **Gemeinsame Sprachausgabe 1.2.1** (bisher 1.1.2) und als Ausgabeart neu **Sonos4Lox** und **SonoX** (ab Werk nicht
  gewählt, ungemessen – kein Sonos im Haus). Das Formular zeigt Zone bzw. Raum, Lautstärke und (SonoX) Sprache; der
  Reiter Test prüft, ob das Plugin installiert ist und die Zone bzw. den Raum kennt. **SonoX schickt den Ansagetext an
  Google** (Sprachausgabe dort) und antwortet erst nach der Wiedergabe (bis 30 s).
* **Mehrere Lautsprecher gleichzeitig (Sprachmodul 1.2.1):** Unter der Ausgabeart (jetzt „Ziel 1“) nimmt die Tabelle
  *Weitere Ausgabeziele (gleichzeitig)* bis zu fünf weitere Ziele auf – etwa Google-Lautsprecher (Chromecast 4 Lox NG)
  in einem Raum und Amazon Echo (Alexa-NG) in einem anderen neben dem Loxone Music Server. Die Ansage geht an alle
  eingeschalteten Ziele zugleich (eine Ansage dauert so lange wie das langsamste Ziel, höchstens 10 s, mit Sonos 30 s);
  scheitert eines, sprechen die anderen. Protokoll und Reiter Test nennen jedes Ziel, im Reiter Test gibt es je Ziel
  eine Testansage. Die bestehende Einstellung ist unverändert Ziel 1; ohne weitere Ziele verhält sich alles wie in
  1.2.21. Antwort an Loxone, MQTT-Themen und Brückenbefehl `ansage` bleiben, wie sie sind.
* **Vor einem Zurückgehen** auf 1.2.21 oder älter die weiteren Ziele entfernen: ältere Fassungen kennen die Liste nicht
  und fielen beim Laden auf die Werkseinstellung der Sprachausgabe zurück.
* **Reiter Test:** *Testansage* spricht wie bisher an alle Ziele; die Knöpfe *Testansage an Ziel n* daneben sprechen
  den Testsatz nur an diesem Ziel.
* **Reiter Test, neue Zeile „Gateway V2: sind alle Datenpunkte der Hakenliste angehakt?“** Unter MQTT-Gateway V2
  liest das Plugin `config/system/subscriptions.json` und nennt jeden Datenpunkt der Hakenliste, der dort nicht
  angehakt ist, und jeden, bei dem „Noncached“ nicht stimmt. Unter Gateway V1 und bei ausgeschalteter
  MQTT-Veröffentlichung heißt die Zeile „trifft nicht zu“.
* **Hakenliste mit Spalte „Noncached“:** `Plugin/STATUS/ok` (Lebenszeichen) und `status/befehle` brauchen „Noncached“ – sonst reicht Gateway V2 einen gleichbleibenden
  Wert nach einem Neustart des Miniservers nicht neu weiter. Wer schon angehakt hat, setzt dort den Haken nach.
* Die Vorlage „Gardena MQTT-Befehle“ (`VQ_gardena_mqtt.xml`) kommt jetzt wie die Ausfuhren der Loxone Config mit
  Windows-Zeilenenden (CRLF). Titel, Adresse und Befehle sind unverändert, ein Neuimport ist nicht nötig.

## Neu in 1.2.21

Werte und Befehle über MQTT – der Weg des [LoxBerry-Plugins Musterprojekts](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt).
Der UDP-Weg an den Miniserver und die HTTP-Befehle mit Token wirken weiter.

* **Befehle über MQTT (Befehlsbrücke):** je Gerät `gardena/befehl/<gerät>/<aktion>` – `maehen` (Minuten 1–1440),
  `betrieb` (`zeitplan`, `parken`, `parken_dauerhaft`), `bewaessern` (Minuten 1–180), `stoppen` (1), `zeitplan`
  (`aussetzen`, `fortsetzen`), `einschalten` (Minuten 1–1440), `schalten` (`dauerhaft`, `aus`), dazu `abruf` (1).
  `<gerät>` ist der Gerätename klein, „_“ statt Sonderzeichen (`maehroboter`, `ventil_beet`); der Reiter
  „Einbindung in Loxone“ zeigt ihn je Gerät. Sie wirken nur mit zwei Haken im Reiter **MQTT**: „Befehle über MQTT
  annehmen“ und „Geräte über MQTT schalten“ – beide ab Werk aus. Geprüft und ausgeführt wird wie über den Endpunkt
  (dieselbe Funktion): Grenzen je Gerät, Gleichwert-Unterdrückung bei Ventil und Steckdose, 30 Befehle je Stunde,
  Abrufsperre, „Plugin aktiv: Nein“ sperrt. Sperrzeit der Brücke: Mähroboter 10 s, Ventil und Steckdose 0 s.
  Quittung auf `…/befehl/<gerät>/<aktion>/quittung`, Lebenszeichen `gardena/status/befehle`, Wächter jede Minute
  (`cron/cron.01min`). Neuer Knopf „Vorlage MQTT-Befehle“.
* **−1 bzw. −999 statt „-“ – auch über UDP:** Zahlenwerte, die die Wolke ohne Wert liefert, senden −1 (Batterie,
  Funk, Bodenfeuchte, Helligkeit, Betriebsstunden) bzw. −999 (Boden- und Lufttemperatur), über MQTT und über den
  UDP-Weg (dort ging bisher gar nichts hinaus). Die Zahlenfelder online, maeht, station, offen, an und stoerung
  senden ohne Wert 0. Texte behalten „-“. **Wer in einer bestehenden Anlage auf „= 0“ prüft, sieht künftig −1
  bzw. −999.** Die UDP-Vorlage nimmt die Fehlwerte an (MinVal −1 bzw. −999).
* **Abo für Gateway V1 kommt mit:** `config/mqtt_subscriptions.cfg` trägt `gardena/#` und folgt dem Basisthema
  (beim Speichern des Reiters MQTT und in jedem Cron-Lauf) – unter Gateway V1 ist nichts mehr von Hand einzutragen.
* **Reiter Einbindung in Loxone:** MQTT zuerst – Gateway V1/V2 mit Hakenliste (mit den vier Beispielgeräten 32
  Datenpunkte), Namenstabelle mit Kopierknopf statt Werte-Vorlage, Befehle je Gerät, Ausfallerkennung am
  Lebenszeichen `Plugin/STATUS/zaehler` (Tmc 1500 s statt 900 s). Die vier Musterseiten nehmen Virtuelle Eingänge
  und die Befehle am Ausgang „LoxBerry MQTT-Gateway“; „Frostgefahr“ zählt eine nicht gelieferte Lufttemperatur
  (−999) nicht. UDP-Weg und HTTP-Befehle stehen zugeklappt darunter. Der Knopf „Vorlage für Loxone Config erzeugen“
  (Virtueller HTTP-Eingang mit http://localhost) entfällt; wer ihn eingelesen hat, behält seine Eingänge.
* Reiter Geräte: Warnung bei einem Gerät namens „befehl“ oder „status“. Reiter Test: Namenstabelle, Abo-Datei und
  Befehlsbrücke.
* Deinstallation: tut nichts, wenn LoxBerry sie für ein anderes Plugin aufruft (dessen Name ein Anfang von
  „gardenasmartsystem“ ist); sie hält zuerst die Befehlsbrücke an und entfernt deren Optionsdateien.
* Geprüft unter PHP 7.4, 8.4 und 8.5 mit Attrappen, nicht am Gerät und nicht an einer GARDENA-Anlage.

## Neu in 1.2.20

Pflege: Die Selbstprüfung im Reiter Test zählt die Zahlenfelder mit. Kein Neuimport nötig.

* **Reiter Test, Zeile „Bauen Vorlage und Sender die UDP-Zeile gleich?“:** Sie prüft jetzt auch die Zahlenfelder aus
  1.2.19 (`online`, `maeht`, `station`, `offen`, `an`, `stoerung`). Wie bei allen Werten wird die Zeile gebildet, die
  der Dienst senden würde, und mit dem Suchtext der UDP-Vorlage verglichen. Die Zahl „alle n Werte“ wird deshalb
  größer. Ein Feld ohne Wert (etwa `online`, wenn GARDENA keinen Funkstatus meldet) zählt nicht mit, weil es über UDP
  nicht hinausgeht.
* Vorlagen, Themen, Dienst, Endpunkt, Befehle und Texte unverändert.

## Neu in 1.2.19

Einbindung in Loxone in Vollausstattung: vier Seiten aus dem gemeinsamen Musterprojekt mit Bildern und
Schritt-für-Schritt-Anleitung; neue Zahlenfelder für Zustände; Steuervorlage mit festen deutschen Titeln.

* **Reiter „Einbindung in Loxone“, die Bausteine:** Statt der bisherigen Liste mit 15 Zeilen stehen dort die vier
  Seiten des [LoxBerry-Plugins Musterprojekts](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt), je mit
  Kasten „So übernehmen Sie diese Seite“, Tabelle, Hinweisen und Bild: „GARDENA smart system“ (29 Zeilen:
  Ausfallerkennung am Lebenszeichen `zaehler` mit einer Analogwertvalidierung, Meldung nach 10 Minuten, Funk und
  Batterie aller Geräte), „GARDENA smart system Mähroboter“ (26: mäht/Station/Störung, vier Befehle,
  Regensperre), „GARDENA smart system Ventil“ (16: gießt/Störung, 30 Minuten gießen, stoppen, Zeitplan aussetzen
  von Hand oder bei Regen) und „GARDENA smart system Sensor und Steckdose“ (23: Boden trocken, Frostgefahr,
  Steckdose dauerhaft und für eine Stunde). Die Namen der Eingänge und Befehle werden aus dem Basisthema und den
  eigenen Geräten gerechnet (je Art das erste Gerät im Abbild; ohne Abbild die Beispielnamen des Musterprojekts).
* **Wer die alte Liste gebaut hat:** Sie rechnete das Alter mit einer Formel aus einem „Zeit-Baustein“, den es im
  Muster nicht gibt (je nach Zeitbasis um 1,23 Milliarden falsch), und meldete über zwei Vergleicher ohne
  Verzögerung. Die neue Seite „GARDENA smart system“ prüft das Lebenszeichen mit einer Analogwertvalidierung
  (Haken bei ‚En‘ im Eigenschaftsfenster entfernen) und meldet erst nach 10 Minuten.
* **Neue Zahlenfelder je Gerät, je 1 oder 0** – auf beiden Wegen (MQTT wie die Zustände zurückbehalten, UDP) und in
  beiden Eingangsvorlagen: `COMMON/online` (rfLinkState ONLINE), `MOWER/maeht` (activity OK_CUTTING oder
  OK_CUTTING_TIMER_OVERRIDDEN), `MOWER/station` (activity PARKED_… oder OK_CHARGING), `VALVE/offen`
  (MANUAL_WATERING oder SCHEDULED_WATERING), `POWER_SOCKET/an` (FOREVER_ON, TIME_LIMITED_ON oder SCHEDULED_ON)
  und `stoerung` an Mähroboter, Ventil und Steckdose (state ERROR). Jeder andere Text ergibt 0 – eine unbekannte
  Meldung sagt nie fälschlich „mäht“ oder „an“. Die Wertelisten stammen aus der Schnittstellenbeschreibung von
  Husqvarna, gemessen sind sie nicht. **Bestehende Themen, Suchtexte und Eingänge bleiben unverändert.** Wer schon
  importiert hat, holt die Vorlage neu und übernimmt nur die neuen Eingänge (zweimal eingelesen ergibt doppelte
  Eingänge).
* **Steuervorlage fest deutsch:** Behälter und Befehle heißen auch bei englischer Oberfläche
  „Gardena steuern (LoxBerry-Plugin)“ und „<Gerät> mähen (1 h)“ …, wie Liste, Bild und Musterprojekt; der Kommentar
  jedes Befehls trägt seinen Text in der Sprache der Oberfläche. Betrifft nur neu eingelesene Vorlagen – Config
  benennt Importiertes nicht um.
* **Eingangsvorlagen (MQTT und UDP):** Grenzen und Einheiten für Bodenfeuchte (0–100, `<v.0> %`), Boden- und
  Lufttemperatur (−50…80, `<v.1> °C`), Helligkeit (0–200000, `<v.0> lx`), Betriebsstunden (0–1000000, `<v.0> h`)
  und die neuen Felder (0–1); der Kommentar trägt kein Erzeugungsdatum mehr. Nur neu eingelesene Vorlagen.
* **Intern:** die Vorlagenfunktionen stehen jetzt in `bin/functions.inc.php` (Verhalten gleich).
* **Texte berichtigt:** die Erläuterung zur Formel mit dem Zeit-Baustein entfällt, die Ausfallerkennung nennt
  `zaehler` als Lebenszeichen der Analogwertvalidierung, die Vorlagenhinweise die neuen Felder; unter den Befehlen
  steht ein Satz zur Schnittstelle für die Bewässerung.
* Dienst-Takt, Endpunkt, Befehle, Bremsen, Ventil-Schnittstelle und Sprachausgabe unverändert. Gerendert unter
  PHP 7.4, 8.4 und 8.5, Vorlagen und Zahlenfelder mit Selbsttests belegt; nicht am Gerät angesehen (kein
  GARDENA-Gerät im Haus).

## Neu in 1.2.18

Konto ohne Geräte als Hinweis, Baustein-Liste in der Schreibweise des Leitungswerkzeugs, gemeinsame
Sprachausgabe 1.1.2.

* **Konto ohne GARDENA-Geräte ist ein Hinweis, kein Fehler.** Gelingt die Anmeldung, meldet die Wolke aber
  keinen Standort, sagt der Verbindungstest beim Speichern jetzt in einem blauen Hinweiskasten „Das Konto hat
  keine GARDENA-Geräte“ statt „WARNUNG: … keine Location gefunden“ in Rot. Das Protokoll führt den Fall als
  INF statt ERR/CRIT. Die Benutzerkennung aus der Antwort der Wolke erscheint weiter nirgends.
* **Baustein-Liste (Reiter Einbindung in Loxone):** Die virtuellen Eingänge #1–#5 und #15 tragen in der Spalte
  „Eingänge verbinden mit“ die Bemerkungsform „– (legt das MQTT-Gateway beim ersten Empfang an)“, wie die
  anderen Plugins „– (MQTT-Gateway)“. Gleiche Bausteine, gleiche Verbindungen.
* **Sprachausgabe 1.1.2:** gemeinsames Modul und Abschnitt [ANSAGE] mit 157 Sätzen. Den Satz zu einem
  unbekannten Eintrag im Block der Sprachausgabe bringt jetzt das Modul mit; die eigene Umlenkung ist
  gestrichen (gleicher Wortlaut). Dazu aus dem Modul: Zeichenzahl bei kaputtem UTF-8 in Zeichen, die
  Meldung „Port abgewiesen“ nennt das Feld nicht mehr doppelt.
* Gerendert unter PHP 7.4, 8.4 und 8.5, den Hinweis gegen eine Attrappe der GARDENA-Wolke gemessen; nicht am
  Gerät angesehen.

## Neu in 1.2.17

Kopf wie alle Hausplugins: Statusübersicht über den Reitern, Zusammenfassung oben im ersten Reiter.

* **Statusübersicht über den Reitern** als Tabelle: Dienst (ohne – der Abruf läuft per Cron), Abruf ein/aus
  mit Abstand, Zugang eingetragen, letzter Abruf, Zahl der Geräte im Abbild. Nur Werte, die die Seite schon
  liest; keine Abfrage der GARDENA-Wolke beim Seitenaufbau.
* **Zusammenfassung** des Plugins in einem grünen Kasten oben im Reiter Einstellungen.
* Nur Oberfläche; gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 1.2.16

Eigene Sprachausgabe bei drei GARDENA-Ereignissen, ab Werk aus (Entscheidung 36/40), dazu ein eigener Satz
für ein Konto ohne Geräte.
Gemessen unter
PHP 7.4 und 8.5 gegen Attrappen (Music Server, Alexa-NG, Chromecast 4 Lox NG, GARDENA-Wolke); nicht an einer echten
GARDENA-Anlage, nicht an einem echten Lautsprecher. 1.2.15 wurde nie veröffentlicht.

* **Neu: das Plugin sagt selbst an (ab Werk aus).** Reiter Einstellungen, Abschnitt „Sprachausgabe“: Loxone
  Music Server, MusicServer4Home, eine eigene Adressvorlage, Alexa-NG oder Google-Lautsprecher (Chromecast 4 Lox
  NG). Drei Anlässe, jeder mit eigenem Haken: Bewässerung beendet, Ventilstörung, Batterie schwach oder leer
  (höchstens einmal am Tag je Gerät, nicht am Mäher). Die Haken sind ab Werk gesetzt; gesprochen wird erst, wenn
  eine Ausgabeart gewählt ist.
* Jedes Ereignis spricht einmal, wenn es eintritt – eine anhaltende Störung nicht bei jedem Abruf. Erkannt wird
  beim Abruf, also bis zu einem Abrufabstand später.
* Läufe, die das Plugin Bewässerung über die Ventil-Schnittstelle öffnet oder schließt, sagt dieses Plugin nicht
  als „Bewässerung beendet“ an – das tut die Bewässerung selbst. Störung und Batterie sagt es weiter an.
* Adresse des Music Servers und Adressvorlage müssen im Heimnetz liegen.
* Testansage per Knopf im Reiter Test; zwei neue Prüfzeilen.
* Die Sprechtoken stehen nie in der Seite, im Protokoll oder in einer Sicherung; eine Sicherungsdatei, die eines
  trägt, wird abgewiesen, das gespeicherte bleibt. Sicherungen aus 1.2.14 lassen sich weiter zurückspielen.
* **Konto ohne GARDENA-Geräte:** Meldet die Wolke nach erfolgreicher Anmeldung keinen Standort, steht jetzt
  „Das Konto hat keine GARDENA-Geräte“ in Protokoll, Reiter Test und Verbindungstest – statt der Rohantwort mit
  der Benutzerkennung des Kontos.
* Baustein-Liste: die Spalte „Eingänge verbinden mit“ nennt die Verbindungen jetzt in fester Form („Ausgang von
  #1“, „I1 = #6, I2 = #8“).

**In Loxone:** nichts zu tun; wer die Ansage will, schaltet sie im Reiter Einstellungen ein.

## Neu in 1.2.14

Nachzug aus der Verbesserungsliste (`Pruefung-Durchgang-2026-09-29/VERBESSERUNGEN_OFFEN.md`, Entscheidung 19).
Gemessen an einer Gardena-Attrappe unter PHP 7.4, 8.3 und 8.5; nicht an der echten Wolke.

* **Befehlsbremse auch für die Steckdose:** Derselbe Steckdosenbefehl mit
  derselben Dauer innerhalb von 60 s geht nur einmal hinaus (200
  `UNVERAENDERT=1`), wie schon beim Ventil. „Aus“ nach „Ein“ geht sofort hinaus.
  Unterdrückte Befehle zählen nicht gegen die 30 je Stunde. Mäherbefehle gehen
  weiter jedes Mal hinaus.
* Ist der Merker der Bremse nicht nutzbar, werden Ventil- und Steckdosenbefehle
  mit 503 abgewiesen.

## Neu in 1.2.13

Welle 4 und Abschnitt D der Verbesserungsliste (`Pruefung-Durchgang-2026-09-29/VERBESSERUNGEN_OFFEN.md`, Entscheidungen 10, 16, 19 und 25).
Gemessen an einer Gardena-Attrappe unter PHP 7.4, 8.3 und 8.5; nicht an der echten Wolke.

* **Schnittstelle für die Bewässerung** (ab Werk aus): `POST action=ventil` mit
  `befehl=oeffnen` (Pflichtfeld `minuten`, höchstens die eingestellte
  Höchstdauer, nie über 3 h), `schliessen` oder `zustand`. Nur lokal
  (127.0.0.1), nur per POST, mit eigenem Ventil-Token. `GESENDET=1` heißt „von
  der Wolke angenommen“, nicht „ausgeführt“. Mehrventil-Geräte bleiben gesperrt.
* **Befehlsbremse:** Derselbe Ventilbefehl mit derselben Dauer innerhalb von 60 s
  geht nur einmal hinaus (`UNVERAENDERT=1`); gilt gemeinsam für Loxone und die
  Schnittstelle. Unterdrückte Befehle zählen nicht gegen die 30 je Stunde.
* **Geräteliste roh anzeigen** im Reiter Test (Kennungen durch Platzhalter
  ersetzt, höchstens einmal je Minute) – zum Messen von Mehrventil-Geräten.
* **Abrufabstand als Auswahl** 5/10/15/30/60 Minuten; ein gespeicherter Altwert
  bleibt wählbar.
* **Nach einer Beanstandung wird nichts gespeichert;** „Einstellungen sichern“
  liefert die Datei immer, bei auffälligen Werten mit gelber Warnung.

## Neu in 1.2.12

Sammelnachzug vom 30.09.2026, sonst keine Änderung: `curl_close()` wird nur
noch unter PHP 7 aufgerufen. Ab PHP 8.0 wirkt der Aufruf nicht mehr, und
PHP 8.5 meldet ihn zur Laufzeit als veraltet. Bei eingeschalteter
Fehleranzeige konnte diese Meldung vor einer Antwort an Loxone landen. Am
LoxBerry mit PHP 7.4 ändert sich nichts.

## Neu in 1.2.11

Durchgang vom 30.09.2026 mit vier Prüfern (Code, Oberfläche, Installer, MQTT).
Gemessen an einer Wolken-Attrappe unter PHP 7.4, 8.3 und 8.5; nicht am Gerät
und nicht an der echten Husqvarna-Wolke. Befunde mit Datei:Zeile:
`Pruefung-Durchgang-2026-09-29/GardenaSmartSystem_BEFUNDE_UND_VERBESSERUNGEN.md`.
Die Abschnitte zu älteren Fassungen weiter unten beschreiben den damaligen
Stand (etwa die Rechte 0640 oder die Grenze bei Mehrventil-Geräten).

**Befehle aus Loxone**

* **Ein Ventil läuft höchstens 3 Stunden je Befehl.** Bisher ging jede Dauer
  durch — 9 999 960 s (115 Tage) kamen bei der Wolke an. Mäher und Steckdose
  haben eigene Grenzen (24 h). Längeres wird mit 400 abgewiesen.
* **„Plugin aktiv: Nein“ sperrt auch die Befehle** (409). Bisher ruhte nur der
  Abruf.
* **Geräte mit mehreren Ventilen** (etwa eine *smart Irrigation Control*):
  Befehle werden mit 409 abgewiesen, bis an einem echten Gerät gemessen ist,
  wie die Wolke die Ventile liefert. Bisher schaltete ein Befehl das zuletzt
  gelieferte Ventil.
* Die Befehlsbremse lässt nichts mehr durch, wenn ihr Merker nicht lesbar ist
  (503 statt aller Befehle).
* Der Sofortabruf ruft jetzt wirklich ab; bisher meldete er „gestartet“ und tat
  bei gestrecktem Takt nichts.
* Eine Drosselung der Wolke (429) bleibt stehen; bisher löschte der laufende
  Abruf sie wieder, und das Plugin fragte sofort erneut.
* Die Steckdose hat in Tabelle und Vorlage jetzt auch einen Ausschaltbefehl.

**MQTT**

* Ein Gerät, das die Wolke nicht mehr führt, und ein Wert ohne Aussage gehen
  einmal als `-` hinaus, nie mehr als leere Nachricht.
* Nach einem Präfixwechsel und nach dem Einschalten von MQTT gehen sofort alle
  Werte hinaus (bisher bis zu 30 Minuten nichts).
* Abschalten und Deinstallation räumen alle zurückbehaltenen Themen ab, auch
  unter früheren Präfixen.
* 5 ms Pause zwischen den Datagrammen.

**Oberfläche, Sicherung, Dateien**

* Nach jedem Absenden leitet die Seite um; F5 wiederholt nichts mehr.
* Eingaben werden abgewiesen und benannt statt still zurechtgebogen. **Wer
  `INTERVALL=7` stehen hat, trägt einmal 5 oder 10 ein** — nur Vielfache von 5
  wirken.
* Ein leeres Token in einer Sicherung heißt „keins gesichert“: das geltende
  bleibt. Ein Tokenwechsel wird gemeldet.
* Konfiguration, Zweitschrift und Status haben die Rechte **0600** (bisher
  0640); dort stehen Secret und Token.
* Die Titel der Steuerbefehle tragen jetzt Umlaute bzw. unter Englisch
  englische Titel. **Ein erneuter Import legt neue Bausteine an** und
  überschreibt nichts.

**Installation**

* Eine Neuinstallation spielt Zugangsdaten und Token einer früheren
  Installation nicht mehr ein (neu: `preinstall.sh`, Reste nach `.alt`).
* Eine beschädigte Konfiguration überschreibt vor dem Update nicht mehr die
  heile Zweitschrift.
* Ein Lauf als root hinterlässt keine Sperre mehr, die den Abruf bis zum
  nächsten Neustart stilllegt; Fehler stehen in `cron.err`.

## Neu in 1.2.10

Diese Fassung behebt Befunde einer Durchsicht vom 25.09.2026. Gemessen in WSL
(Ubuntu, PHP 8.3.6) mit Attrappen für Wolke, LoxBerry-SDK, MQTT-Gateway und
Broker, **nicht am Gerät** (55 Fälle, vorher 31 rot, nachher 0).

**Behoben:**

- **Alte zurückbehaltene MQTT-Werte gelten erst als abgeräumt, wenn der Broker
  es bestätigt.** 1.2.8 und 1.2.9 räumten die Altwerte aus 1.2.7 und früher
  einmal ab und merkten sich das, sobald die Datagramme den LoxBerry verlassen
  hatten. Der UDP-Eingang des MQTT-Gateways verwirft unter Last Datagramme, ohne
  dass der Absender es merkt – der Altwert konnte stehen bleiben, während das
  Plugin ihn für erledigt hielt. Jetzt fragt das Plugin den Broker (kurze eigene
  MQTT-Anmeldung mit den Zugangsdaten aus der LoxBerry-Konfiguration), räumt nur
  ab, was dort noch steht, und vermerkt nur, was der Broker leer meldet. Die
  leere Nachricht geht unmittelbar vor dem gültigen Wert desselben Themas
  hinaus. **Grenze:** ist der Broker nicht zu fragen (keine Verbindung,
  Anmeldung oder Abonnement abgewiesen), wird bei jeder vollständigen Meldung
  erneut abgeräumt, bis er wieder antwortet.
- **Weggefallene Themen** (Gerät umbenannt, entfernt oder ausgenommen) werden
  gelöscht, bis der Broker es bestätigt; bisher ging die Löschung genau einmal
  hinaus. Ist der Broker nicht zu fragen, geht sie in drei Läufen hinaus, danach
  wird das Thema nicht weiter verfolgt.
- **Die Deinstallation räumt den Broker auf.** Bisher blieben die
  zurückbehaltenen Themen des Plugins nach dem Entfernen stehen, und Loxone
  bekam sie nach jedem Neustart von Broker oder Gateway wieder. Jetzt fragt die
  Deinstallation den Broker, leert höchstens dreimal, was dort noch steht, und
  sagt im Installationsprotokoll, was geschah. Einen Abruf, der beim
  Deinstallieren noch läuft, wartet sie bis 30 s ab, damit er die geleerten
  Werte nicht wieder hineinschreibt (den Cron-Eintrag entfernt LoxBerry schon
  vorher). Nach 90 s (hart nach 95 s) bricht dieser Schritt ab und meldet es;
  die übrigen Aufräumschritte laufen trotzdem. **Grenze:** ein Sofortabruf über
  `?action=refresh`, den Loxone genau in den Sekunden zwischen diesem Schritt
  und dem Entfernen der Plugin-Dateien auslöst, schreibt wieder zurück.
- **Nach einem Update wird nur die Sicherung aus diesem Update eingespielt.**
  Scheiterte das Sichern in `preupgrade.sh`, blieb die Sicherung eines
  früheren Updates liegen, und `postupgrade.sh` spielte sie über die jetzige
  Konfiguration. Die Sicherung trägt jetzt ihren Zeitpunkt; eine ältere als
  eine Stunde, eine ohne Zeitpunkt oder eine bei nicht lesbarer Uhr wird nicht
  eingespielt, bleibt liegen und wird mit Ablageort gemeldet.
- **Ein ausgepacktes Archiv wirkt nicht mehr auf die Anlage.** Aus einem
  entpackten Archiv heraus aufgerufen, schrieb `bin/gardenaMain.php` mit den
  Pfaden der Anlage: den Zustand nach `config/plugins/`, Protokoll und
  Sperrdatei nach `log/plugins/`, jeweils ohne Ordnernamen. Jetzt läuft der
  Abruf nur installiert (oder wenn `LBHOMEDIR` und `LBPPLUGINDIR` ausdrücklich
  gesetzt sind) und sagt sonst, warum nicht. Oberfläche und Loxone-Endpunkt
  suchen ihre Bibliothek am eigenen Ablageort und schreiben aus einem Archiv
  heraus nichts.
- **Keine Pfade mehr ab der Laufwerkswurzel.** Ohne gefundene LoxBerry-Wurzel
  las das Plugin Sprachtexte aus einem festen Installationspfad oder aus
  `/templates/…` und den UDP-Port des Gateways aus `/config/system/general.json`.
  Als Wurzel gilt jetzt nur ein Verzeichnis mit `config/plugins`, `data/plugins`
  und `config/system/general.json`.
- **`postinstall.sh` entscheidet nach Inhalt.** Eine nicht leere, aber
  unlesbare `gardena_status.json`, `devices_cache.json` oder
  `gardena_token.json` wird aus der Zweitschrift ersetzt (der alte Stand bleibt
  als `.kaputt` daneben); eine unlesbare Zweitschrift wird nicht mehr über eine
  fehlende Datei gelegt.

**Unverändert:** alle MQTT-Themen, UDP-Zeilen und die Retain-Einstellung je
Thema – Zustände wie `activity`, `state`, `rfLinkState` retained, Messwerte und
`Plugin/STATUS/*` flüchtig.

## Neu in 1.2.9

Diese Fassung behebt Befunde einer Nachstellung des Updates in WSL (Ubuntu,
17.09.2026), nicht am Gerät. Sie betreffen die knappe Minute, in der LoxBerry
bei einem Update die neuen Dateien schon kopiert, `postinstall.sh` aber noch
nicht aufgerufen hat. Läuft in dieser Zeit der Fünf-Minuten-Takt oder öffnet
jemand die Plugin-Seite, arbeitet das Plugin mit der mitgelieferten Vorgabe.

**Behoben:**

- **Die Zweitschrift der Einstellungen wurde durch die Vorgabe ersetzt.** Nach
  einem Update mit Takt in dieser Minute stand
  `config/plugins/<Ordner>.backup.gardena.cfg` ohne Application Key, Secret und
  Aktionstoken da, bis zum nächsten Speichern. Die Einstellungen selbst holte
  `postupgrade.sh` zurück; der Rettungsweg über die Zweitschrift war aber
  wertlos. Ursache: die Prüfung „steht ein Token darin?“ zählte ein leeres
  `TOKEN=` als gesetzt, sobald die nächste Zeile einen Wert trug. Das Token wird
  jetzt so gelesen wie beim Laden der Konfiguration, und nur im Abschnitt
  `[GARDENA]`. Zusätzlich ersetzt ein Stand ohne Zugangsdaten mit einem
  anderen Token keine Zweitschrift mit Zugangsdaten mehr — so sah es aus, wenn
  die Seite während des Updates geöffnet wurde. Wer die Zugangsdaten bewusst
  löscht, behält sein Token; dann zieht die Zweitschrift wie bisher mit.
- **`postinstall.sh` spielte die Zweitschrift nicht zurück**, wenn die Vorgabe
  in dieser Minute schon vervollständigt oder mit einem neuen Token versehen
  worden war: erkannt wurde nur die unveränderte Vorgabe an ihrer Prüfsumme.
  Fiel `postupgrade.sh` dann aus, fehlten die Einstellungen. Als verloren gilt
  jetzt auch eine Datei ohne Token, wenn die Zweitschrift eines trägt, und eine
  Datei ohne Zugangsdaten mit einem anderen Token als die Zweitschrift mit
  Zugangsdaten.
- **Protokollzeilen aus dem Update gingen verloren.** `preupgrade.sh` sicherte
  `log/`, `postupgrade.sh` kopierte die Sicherung zurück und überschrieb damit
  alles, was dazwischen geschrieben worden war. LoxBerry löscht `log/` beim
  Update nicht; gesichert und zurückkopiert wird es nicht mehr.
- **Die Sicherung wurde ungeprüft gelöscht.** `postupgrade.sh` meldete
  „Konfiguration zurueckgestellt.“ und löschte
  `data/plugins/<Ordner>.upgrade_sicherung` auch dann, wenn das Kopieren
  scheiterte. Jetzt wird nachgesehen: Rückgabewert des Kopierens und jede Datei
  der Sicherung byteweise am Ziel. Fehlt etwas, bleibt die Sicherung liegen,
  und das Installationsprotokoll nennt sie mit `<WARNING>`. Die Deinstallation
  räumt sie wie bisher ab.

**Ebenfalls in 1.2.9 behoben — zweiter Durchgang am 17.09.2026.** Beim
Durchsehen der Hakenskripte fiel eine gemeinsame Bauart auf: an sechs Stellen
entschied die *Form* einer Datei („ist sie leer?“, „steht die Zeichenfolge
irgendwo?“) über etwas, das vom *Inhalt* abhängt. Eine `gardena.cfg`, die nur
die mitgelieferten Vorgaben trägt, ist nicht leer — und genau so sieht sie
während eines Updates aus.

- **Ein Leerzeichen galt als eingetragenes Zugangsdatum.** Am Ende der
  Installation entschied `grep "^CLIENT_ID=..*"` darüber, ob
  „Zugangsdaten sind eingetragen - es ist nichts weiter zu tun.“ erscheint
  oder der Hinweis auf die Ersteinrichtung. `CLIENT_ID=` mit einem Leerzeichen
  dahinter erfüllte das Muster; `parse_ini_file`, mit dem das Plugin liest,
  wirft diesen Leerraum weg und sieht einen leeren Wert. Umgekehrt fand das
  Muster einen Wert nicht, wenn vor dem Namen ein Leerzeichen stand, und es
  zählte auch einen `CLIENT_ID` aus einem anderen Abschnitt mit. Gelesen wird
  jetzt mit demselben Zerleger wie an den übrigen Stellen, und verlangt werden
  **beide** Werte: ohne Application Secret kommt keine Anmeldung zustande.
- **Die Zweitschrift entstand nach `[ -s ]`.** `preupgrade.sh` legte
  `config/plugins/<Ordner>.backup.gardena.cfg` an, sobald die Konfiguration
  nicht leer war — auch aus einer Datei ohne Zugangsdaten und ohne Token.
  Damit konnte dieselbe Minute, gegen die diese Fassung sonst schützt, die
  gute Zweitschrift über den Umweg des Hakenskripts doch noch überschreiben.
  Jetzt gilt dieselbe Regel wie beim Speichern aus der Oberfläche: geschrieben
  wird nur ein Stand mit Zugangsdaten oder Token, und ein Stand ohne
  Zugangsdaten mit einem anderen Token ersetzt keine Zweitschrift mit
  Zugangsdaten.
- **Dasselbe für die drei JSON-Zweitschriften** (`gardena_token.json`,
  `devices_cache.json`, `gardena_status.json`): eine halb geschriebene Datei
  ist nicht leer und hätte die heile Kopie ersetzt. Eine vorhandene
  Zweitschrift wird jetzt nur von einer Datei abgelöst, die sich als JSON
  lesen lässt; gibt es noch keine, wird auch eine beschädigte Datei gesichert
  — etwas ist besser als nichts.
- **Die Meldung am Ende des Updates war zu freundlich.** `postupgrade.sh`
  meldete „Die Einstellungen sind vorhanden“, sobald eine `gardena.cfg`
  dalag — auch wenn darin nur die Vorgaben standen und Application Key und
  Secret fehlten. Gefragt wird jetzt nach denselben zwei Werten wie am Ende
  der Installation; fehlt einer, steht die Aufforderung da, sie neu
  einzutragen.
- **Die vorhandene Sicherung wurde weggeworfen, bevor die neue stand.**
  `preupgrade.sh` begann mit `rm -rf` auf
  `data/plugins/<Ordner>.upgrade_sicherung` und meldete danach unbedingt
  „Konfiguration gesichert.“ Ging das Kopieren schief oder gab es gar keine
  Konfiguration, war beides weg. Jetzt wird die neue Sicherung daneben
  aufgebaut, Rückgabewert und Inhalt werden geprüft, und erst dann tritt sie
  an die Stelle der alten. Schlägt etwas fehl, bleibt die alte unangetastet,
  und das Installationsprotokoll sagt es mit `<WARNING>`.
- **Die Deinstallation ließ die Upgrade-Sicherung liegen**, wenn LoxBerry sie
  ohne fünftes Argument und ohne `LBHOMEDIR` aufrief: für die Zweitschriften
  neben dem Konfigordner war der Rückfall über den eigenen Ablageort
  eingebaut, für die Sicherung nicht. In ihr stehen Application Key, Secret
  und ein gültiges OAuth2-Token. Außerdem stand der Satz „Zugangsdaten und
  Zugriffstoken des Plugins sind geloescht“ **vor** dem Abräumen der
  Sicherung und sah sie gar nicht an. Beides berichtigt: es wird mit derselben
  Wurzel gerechnet, die Nachschau steht hinter allem, was das Skript entfernt,
  und nennt jede Stelle einzeln, die liegen geblieben ist.

**Nicht gemessen:** am Gerät; als Benutzer `loxberry` (die Nachstellung lief
als abgebildeter root eines Namensraums); mit der wirklichen Lücke von rund
50 Sekunden (nachgestellt mit einem einzelnen Takt oder Seitenaufruf); an einer
GARDENA-Anlage weiterhin nichts. Die Stände des zweiten Durchgangs liefen in
WSL unter PHP 8.3.6, die Oberfläche zusätzlich unter PHP 7.4.33 und 8.4.24.

## Neu in 1.2.8

Diese Fassung behebt Befunde einer Messung am installierten Plugin auf einem
LoxBerry 4.0.0.15 (17.09.2026) und einer Durchsicht gegen die Hausregeln. An
einer GARDENA-Anlage ist weiterhin **nichts** gemessen.

**Umstieg — was Sie bemerken können:**

- **Messwerte gehen nicht mehr retained hinaus.** Zustände (`activity`,
  `state`, `lastErrorCode`, `batteryState`, `rfLinkState`, `operatingHours`,
  `name`, `serial`, `modelType`) bleiben retained; Messwerte (`batteryLevel`,
  `rfLinkLevel`, Bodenfeuchte, Boden- und Lufttemperatur, Helligkeit) nicht,
  damit nach einem Ausfall kein alter Wert als frisch erscheint. Der volle
  Satz geht wie bisher spätestens alle 30 Minuten hinaus. Beim ersten
  vollständigen Lauf nach dem Update räumt das Plugin die früher
  zurückbehaltenen Werte einmal im Broker ab und schickt die aktuellen
  unmittelbar hinterher. Die Spalte *retained* im Reiter MQTT zeigt, was was ist.
- **Zwei neue Themen im Lebenszeichen**, neben den vier bisherigen:
  `…/Plugin/STATUS/ts` (Unix-Zeit des Durchgangs) und `…/Plugin/STATUS/zaehler`
  (0 bis 999). Beide wandern bei **jedem** Cron-Lauf — auch während einer
  Abrufsperre nach HTTP 429 und bei gestrecktem Abstand, wo bis 1.2.7 gar
  nichts hinausging. Kein bestehendes Thema ändert Namen oder Bedeutung.
- **Bremsen am Endpunkt:** `?action=refresh` frühestens 60 Sekunden nach dem
  letzten Lauf, `?action=command` höchstens 30-mal je Stunde (sonst HTTP 429);
  während einer Abrufsperre weisen beide mit HTTP 503 ab. `?action=list` ohne
  Daten antwortet mit 503 statt 200.
- **Das Protokoll ist eine Datei:** `log/plugins/<Ordner>/gardena.log`.

**Behoben:**

- **Jeder Cron-Lauf legte eine neue Protokolldatei an** — zwölf je Stunde, auch
  bei ausgeschaltetem Plugin. `log/plugins` liegt auf der RAM-Scheibe, und die
  Logwartung von LoxBerry kürzt dort stündlich über **alle** Plugins hinweg auf
  die 24 jüngsten Dateien; Gardena half damit, die Protokolle anderer Plugins
  wegzuräumen. Zugleich stand in keiner dieser Dateien eine Meldung: die
  Plugin-Datenbank führt für dieses Plugin die Protokollstufe −1, und das SDK
  schrieb nur Kopf- und Schlusszeile. Ein Fehler des Dienstes war nirgends zu
  lesen. Gemessen am Gerät. Dienst, Endpunkt und Oberfläche schreiben jetzt in
  `gardena.log` (gekappt auf 256 kB); Zeilen, die sich bei jedem Lauf
  wiederholen, höchstens einmal je Stunde.
- **Der MQTT-Speicherknopf speicherte trotz Beanstandung.** Ein leeres oder
  ungültiges Thema wurde mit „Der Eintrag wurde nicht gespeichert.“ beanstandet
  — und im selben Aufruf gespeichert. Dasselbe beim Formular der Einstellungen:
  ein Gerätename mit Komma in der Ausnahmeliste wurde beanstandet, der Rest
  trotzdem geschrieben, und ein abgewiesenes Speichern legte schon ein Token an.
  Jetzt wird bei einer Beanstandung nichts geschrieben.
- **Nach dem Zurückspielen einer Sicherung** blieb die zwischengespeicherte
  Anmeldung bei Husqvarna liegen, auch wenn die Datei andere Zugangsdaten trug.
  Sie wird jetzt verworfen, und die Meldung sagt, was mit dem Dienst geschieht.
- **„Alle retained“ stand über der Thementabelle**, obwohl das Lebenszeichen
  seit 1.2.6 ohne Retain hinausgeht. Die Tabelle zeigte außerdem Themen
  ausgenommener Geräte, die nie gesendet werden.
- **Die Baustein-Liste im Reiter „Einbindung in Loxone“** schlug Namen wie
  `Gardena_Akku` für die virtuellen Eingänge vor. Das Gateway legt Eingänge aber
  unter dem Thema an; wer dem Vorschlag folgte, bekam Eingänge, die nie einen
  Wert erhielten. Die Liste nennt jetzt die Gateway-Namen. Die
  Ausfallerkennung darin (ein Treppenlichtschalter am Zeitstempel) konnte nicht
  ansprechen: ein Analogwert, der von einer großen Zahl zur nächsten wechselt,
  erzeugt an einem Digitaleingang keine Flanke, und der Ausgang war im
  Normalbetrieb EIN. Ersetzt durch eine Altersformel auf `ts`.
- **Zwei Prüfzeilen im Reiter Test** setzten ein Häkchen über eine leere Menge
  („jedes Attribut der letzten Antwort trug einen Wert“ — ohne je eine Antwort).
  Sie sagen jetzt „nicht feststellbar“.
- **Die UDP-Vorlage** enthielt die Eingänge des Lebenszeichens nicht.
- **Eine Zweitschrift der Konfiguration** entstand nur in `preupgrade.sh`. Sie
  wird jetzt bei jedem Speichern mitgezogen, mit denselben Rechten wie das
  Original.
- Kleineres: doppelt maskierte Beanstandungen; „Protokoll leeren“ meldete
  „Konfiguration gespeichert.“; der MQTT-Knopf hieß „Speichern & Verbindung
  testen“ und testete nichts; Speicherknöpfe standen grün unter der Legende
  „Ansehen“; `postinstall.sh` riet auch nach einem Update zur Ersteinrichtung
  und meldete Rechte, ohne nachzusehen; `uninstall` rechnete eine Ebene zu weit
  hinauf; ein fester Systempfad als Rückfall; der Ersatzweg ohne cURL folgte
  Umleitungen; „zugestellt“ statt „abgeschickt“ — UDP meldet keine Zustellung.

**Nicht gemessen:** nichts davon an einer GARDENA-Anlage; ob der Miniserver aus
einer leeren Nutzlast 0 macht; die Altersformel an einem Miniserver.

## Neu in 1.2.7

- **Das Auswahlfeld zeichnet seinen Pfeil selbst.** Bis 1.2.6 kam er von der
  Oberfläche des LoxBerry. Am 05.09.2026 am Gerät gemessen (LoxBerry 4.0.0.15,
  `system/css/components.css`): deren Regel `.lb-content select`
  gibt es erst seit der neuen Oberfläche, und jede eigene Feldregel mit der
  Kurzform `background:` löscht sie wieder. Darauf soll sich eine
  Plugin-Oberfläche nicht verlassen (`Regeln/04`). Sonst ist an dieser
  Fassung nichts geändert.

## Neu in 1.2.6

Diese Fassung behebt Befunde einer vollständigen Durchsicht vom 05.09.2026.
Gemessen wurde gegen PHP **7.4.33 und 8.4.24**; an einer GARDENA-Anlage ist
nach wie vor **nichts** gemessen — es steht keine zur Verfügung.

**Was Sie merken werden**

- **Die Sicherungsdatei prüft jetzt auch die Werte, nicht nur die Namen.**
  Bis 1.2.5 wurde jeder Wert zu einem bekannten Schlüssel ungeprüft
  übernommen und roh in die `gardena.cfg` geschrieben. Ein Zeilenumbruch
  darin erzeugte eine zweite Zeile — eine untergeschobene Sicherung konnte
  auf diesem Weg **das Aktionstoken setzen**, also genau das Geheimnis, das
  Mäher und Ventile vor fremdem Zugriff schützt.
- **Ihre eigene Sicherung lässt sich wieder zurückspielen.** Trug Ihre
  `gardena.cfg` einen Rest aus einer alten Fassung (`LOCALTIME`), erzeugte
  das Plugin eine Sicherungsdatei, die es beim Zurückspielen selbst als
  „Unbekannte Einstellung" ablehnte.
- **Unsinnige Angaben am Endpunkt werden abgewiesen statt geraten.**
  `&seconds=abc`, `&seconds=-60` und `&seconds=1800.0` ließen den Mäher bis
  1.2.5 wortlos eine Stunde laufen; ein fehlendes `&type=` startete den
  **Mäher**, auch wenn ein Ventil gemeint war. Beides wird jetzt gemeldet.
- **Ein Netzfehler löscht nicht mehr die Geräteliste.** Scheiterte der Abruf,
  überschrieb 1.2.5 den Geräte-Zwischenspeicher mit einer leeren Liste —
  danach fand `?action=command` keine Dienstkennung mehr, der Reiter *Geräte*
  war leer und die Vorlagenknöpfe verschwanden.
- **Der Endpunkt schreibt ein Protokoll.** `log/plugins/<Ordner>/gardena_endpunkt.log`
  hält jede Abweisung und jeden Schaltbefehl fest, mit der Adresse des
  Anrufers. Geglückte Abfragen werden gebremst (höchstens eine Zeile je
  Stunde), sonst wären es 1440 am Tag. Ohne diese Zeile ließ sich „der
  Miniserver ruft nicht an" nicht von „er ruft an und wird abgewiesen"
  unterscheiden.
- **Die Warnung an der Sicherungsdatei hat wieder einen Rahmen.** Sie stand
  seit jeher als nackter Fließtext da — die CSS-Klasse `sm-warnung` ist in
  diesem Plugin nirgends definiert.
- **Das Application Secret steht nicht mehr im Seitenquelltext.** Ein leeres
  Feld heißt jetzt „unverändert lassen"; gelöscht wird über den Haken darunter.
- **Das Lebenszeichen geht nicht mehr `retained` hinaus** und die drei
  Zahlenwerte stehen jetzt **in der Importvorlage** — bisher mussten Sie
  ausgerechnet die Eingänge der Ausfallerkennung von Hand anlegen.
- **Ausgenommene Geräte stehen nicht mehr in den Eingangsvorlagen.** Sie
  erzeugten virtuelle Eingänge, die nie einen Wert bekamen und in Loxone auf
  `0` stehenblieben.
- **Eine beschädigte Konfiguration wird nicht mehr stillschweigend ersetzt.**
  War die `gardena.cfg` leer oder unlesbar, erzeugte das Plugin beim Öffnen
  der Oberfläche ein **neues Zugriffstoken** und schrieb es weg — jede im
  Miniserver eingetragene Adresse war danach ungültig, ohne ein Wort. Jetzt
  wird nichts geschrieben, der Zustand steht im Reiter *Test* und die
  Meldung nennt die Datei und die Zweitschrift daneben. (Gemessen am
  05.09.2026 an 1.2.5 und 1.2.6 nebeneinander.)
- **Beim Deinstallieren werden auch die Zweitschriften entfernt.** Bis 1.2.5
  blieben `…​.backup.gardena.cfg`, `….backup.gardena_token.json` und
  `….backup.devices_cache.json` liegen — mit Application Secret,
  Endpunkt-Token und einem gültigen OAuth2-Token der Husqvarna-Wolke. Die
  Deinstallation meldete trotzdem, die Zugangsdaten seien gelöscht.

**Kleiner, aber gemeldet statt still**

Ein ungültiges MQTT-Basisthema und ein Gerätename mit Komma in der
Ausnahmeliste werden jetzt beanstandet statt wortlos zurechtgebogen; eine
Miniserver-Nummer wird gegen die wirklich eingerichteten gehalten; der
Cron-Lauf sucht seinen PHP-Interpreter und meldet einen Fehlschlag, statt
lautlos nichts zu tun; `type` und `cmd` werden gegeneinander geprüft, statt
einen Abruf des Husqvarna-Kontingents an einen Befehl zu verschwenden, den es
für dieses Gerät nicht gibt; die Konfiguration wird beim Öffnen und beim
Dienststart **vervollständigt**; und `SELFTEST` liefert `TOKEN=1` statt
`TOKEN=OK`, damit die Zeile durchgehend aus Zahlen besteht.

**Umstiegshinweis.** Es ändert sich kein MQTT-Thema und keine Adresse. Zwei
Dinge sind neu: `&type=` ist am Endpunkt jetzt **Pflicht** (bisher galt
stillschweigend `MOWER_CONTROL`) — steht es in einem Ihrer Virtuellen
Ausgänge nicht, tragen Sie es nach. Und der Suchtext `;TOKEN=` am
`?selftest=1` liest jetzt eine 1 statt des Textes `OK`.

## Was das Plugin tut

Holt zyklisch (alle 5 Minuten) die Daten aller GARDENA-smart-system-Geräte
(Mähroboter, Bewässerungscomputer/Ventile, Sensoren, Steckdosen, Gateway) und
sendet sie an den Loxone Miniserver – per **UDP** und/oder **MQTT**
(LoxBerry MQTT Gateway; Zustände retained, Messwerte und Lebenszeichen nicht). Kommandos (Mähen starten, Parken,
Bewässerung starten/stoppen …) können über einen Virtuellen Ausgang gesendet werden.

- Sprachausgabe (seit 1.2.15, ab Werk aus): das Plugin sagt selbst an, wenn ein Ventil nach einer
  Bewässerung schließt, wenn ein Ventil eine Störung meldet und wenn die Batterie eines Geräts schwach
  oder leer ist (höchstens einmal am Tag je Gerät) – über die gemeinsame Sprachausgabe der Plugins
  dieses Hauses an den Loxone Music Server, MusicServer4Home, eine eigene Adressvorlage, Alexa-NG oder
  Google-Lautsprecher (Chromecast 4 Lox NG). Jedes Ereignis spricht einmal, wenn es eintritt; jedes
  lässt sich einzeln abwählen. Adresse und Vorlage müssen im Heimnetz liegen; die Sprechtoken stehen
  in keiner Sicherung. Testansage und Prüfzeilen im Reiter Test. Läufe, die das Plugin Bewässerung
  über die Ventil-Schnittstelle schaltet, sagt dieses Plugin nicht als „beendet“ an – das tut die
  Bewässerung selbst.

## Neu in 1.2.0

Vier Befunde behoben, alle vier still — sie meldeten sich nicht, sondern
sahen im Betrieb aus wie „geht halt nicht".

**Die Loxone-Vorlage passte nicht zu den Themen, die das Plugin sendet.**
Der Titel der virtuellen Eingänge entstand aus dem **rohen** Gerätenamen,
gesendet wurde aber ein Thema, in dem jedes Zeichen außerhalb
`A-Za-z0-9_/-` durch `_` ersetzt ist. Gemessen unter PHP 7.4.33 und 8.4.24:
nur ein Name aus reinen ASCII-Buchstaben, Ziffern und Bindestrich traf. Bei
jedem anderen — „Mähroboter Vorgarten" ist der Normalfall — legte die
Vorlage Eingänge an, die **nie einen Wert bekamen** und auf `DefVal="0"`
stehenblieben; in Loxone sieht das aus wie „Akku 0 %". Vorlage und Sender
bauen jetzt über dieselben Funktionen `gardena_wert_thema()` und
`gardena_wert_eingang()`.

Die Umschreibung selbst wurde **bewusst nicht** angefasst: ein Umlaut ergibt
weiterhin zwei Unterstriche. Jede Änderung daran benennt auf einer
bestehenden Anlage sämtliche Themen um — die vorhandenen virtuellen Eingänge
und die retained-Werte im Broker hängen daran. Das wäre ein bewusster
Schnitt mit Umstiegshinweis, keine Fehlerbehebung.

Neu im Reiter *Geräte*: eine Spalte **MQTT-Thema**, damit sichtbar ist, unter
welchem Namen ein Gerät beim Miniserver ankommt.

**Nach einem Update war MQTT aus, während die Oberfläche „Aktiv
(empfohlen)" anzeigte.** Die Vorgabewerte standen zweimal da und
widersprachen sich: die Oberfläche ergänzte `MQTT_ENABLED` mit `1`, der
Dienst las die Datei ohne Vorgaben und wertete einen fehlenden Schlüssel als
*aus* (bei `UDP_ENABLED` war es umgekehrt gebaut). Betroffen war jede
Anlage, deren `gardena.cfg` aus einer Fassung ohne diesen Schlüssel stammt.
Die Vorgaben stehen jetzt in `gardena_vorgaben()`, und der Dienst liest über
dieselbe Funktion wie die Oberfläche.

**Fehlte `php-sockets`, starb der Abruf beim ersten Wert.** In `sendUDP()`
stand nur ein `@` vor `socket_create()`; eine „Call to undefined function"
lässt sich damit nicht unterdrücken. Der Geräte-Zwischenspeicher wurde nie
geschrieben, der Reiter *Geräte* blieb dauerhaft leer, die Vorlagenknöpfe
ausgeblendet, `?action=command` fand nie eine Dienstkennung, und das
Protokoll brach ohne `LOGEND` mitten ab. Der Fall ist vorgesehen —
`dpkg/apt` installiert die Erweiterung nicht, `postinstall.sh` warnt vor
ihrem Fehlen — und wird jetzt getragen: Der Dienst stellt es vor dem ersten
Wert fest, sagt es und bricht geordnet ab. Betroffen sind **beide** Wege,
denn das MQTT-Gateway wird ebenfalls über UDP beschickt.

**„240 Werte versendet" stand auch dann im Protokoll, wenn kein einziger
ankam.** Die Rückgaben von `sendUDP()` und `mqttPublish()` wurden verworfen
und der Zähler unbedingt hochgezählt. War das MQTT-Gateway nicht
eingerichtet, stieg `mqttPublish()` bei jedem Wert sofort aus — und der Lauf
meldete Erfolg. Gezählt werden jetzt Zustellungen; die Schlussmeldung nennt
Zugestelltes und Gescheitertes getrennt.

### Neu: Ausfallerkennung

Bis 1.1.9 veröffentlichte das Plugin ausschließlich Gerätewerte. Scheiterte
die Anmeldung oder antwortete die Wolke nicht, endete der Lauf und schickte
**gar nichts**; die virtuellen Eingänge behielten ihren letzten Wert, und in
der App sah alles normal aus. Jetzt geht am Ende **jedes** Laufs ein
Lebenszeichen hinaus, auch nach einem Abbruch:

| UDP | MQTT | Bedeutung |
|---|---|---|
| `STATUS.Plugin.ok` | `<Basis>/Plugin/STATUS/ok` | 1 = Lauf vollständig und alle Werte zugestellt |
| `STATUS.Plugin.zeitstempel` | `…/zeitstempel` | Loxone-Zeit des letzten **erfolgreichen** Laufs, 0 = noch nie |
| `STATUS.Plugin.werte` | `…/werte` | Zahl der zugestellten Werte des letzten Laufs |
| `STATUS.Plugin.fehler` | `…/fehler` | Klartext der letzten Fehlermeldung, `-` = kein Fehler |

In Loxone genügen ein Status-Baustein auf `ok` und ein Vergleich auf das
Alter des Zeitstempels. Die Schwelle deutlich über den Abholtakt legen, damit
ein einzelner verpasster Durchlauf keine Meldung auslöst.

### Neu: Selbstprüfung und `?selftest=1`

Der Reiter *Test* beantwortet jetzt ohne Loxone, ob die Einrichtung trägt —
dreizehn Zeilen mit Häkchen, Hinweis oder Kreuz: Zugangsdaten, Token,
Erweiterungen, eingeschaltete Wege, Zustand des MQTT-Gateways, Alter des
letzten erfolgreichen Abrufs, Zustellungen des letzten Laufs, erkannte
Geräte, umgeschriebene Gerätenamen, und ob die erzeugten Loxone-Vorlagen
wohlgeformt sind. Die Prüfung **liest nur**: kein Abruf bei Husqvarna, kein
Versand, keine Änderung.

Dazu beantwortet der Endpunkt `?selftest=1&token=…`, **ohne etwas
auszulösen**. Ohne ihn ließ sich nicht feststellen, ob das in Loxone
eingetragene Token noch stimmt, ohne wirklich zu schalten — also den Mäher
loszuschicken oder ein Ventil aufzudrehen.

### Vier weitere Befunde

**Ein fehlender Wert sah in Loxone aus wie 0.** Liefert die Wolke ein
Attribut mit `null`, ging es als leere Zeichenkette hinaus:

```
MOWER.Rasen.batteryLevel:
```

Die Zeile endet auf den Doppelpunkt, und ein virtueller Eingang mit
Befehlserkennung liest daraus 0 — ein fehlender Ladestand war von einem
gemessenen von 0 % nicht zu unterscheiden. Über MQTT ging zusätzlich eine
leere retained-Nutzlast hinaus. Ein Wert, den es nicht gibt, wird jetzt
**nicht gesendet**; der Eingang behält seinen letzten Wert, und dass er alt
ist, beantwortet das Lebenszeichen. Gezählt werden solche Attribute
trotzdem — die Zahl steht in der Selbstprüfung, damit ein dauerhaft leeres
Attribut auffällt.

`0` und die leere Zeichenkette sind **keine** fehlenden Werte: die hat die
Wolke so geschickt. Eine leere Zeichenkette erzeugt deshalb weiterhin eine
Zeile, die auf den Doppelpunkt endet. Das ist Absicht — würde sie
unterdrückt, bliebe ein einmal gemeldeter Fehlertext in Loxone für immer
stehen.

**Der Reiter *Logdateien* konnte strukturell nichts anzeigen.** Er las
ausschließlich `gardena_ui.log` — und die wurde nie beschrieben: die
Oberfläche bindet `loxberry_log.php` ein, also nimmt `gardena_log()` immer
den Weg über das SDK und erreicht seinen Ersatzschreiber nie; ein
Protokollobjekt hat die Oberfläche aber nie angelegt. Der Reiter meldete
dauerhaft „Noch keine Einträge vorhanden", während die Hilfe versprach, dort
stehe die Antwort der Wolke im Wortlaut. Die Oberfläche legt jetzt ihr
eigenes Protokollobjekt an, und der Reiter zeigt über
`LBWeb::loglist_html()` die Protokolle des Plugins — die des Abrufdienstes
und die der Oberfläche.

**`?…&device[]=x` beendete den Endpunkt unter PHP 8 mit HTTP 500 und leerem
Rumpf.** `trim()` auf ein Feld ist dort ein `TypeError`; der Miniserver bekam
statt einer Fehlermeldung gar nichts. Unter 7.4 lief dieselbe Anfrage mit
einer Warnung weiter. Die Parameter werden jetzt einmal zentral eingesammelt
und abgewiesen, wenn sie kein Skalar sind oder 200 Zeichen überschreiten.
Ein enges Zeichenmuster für `device` wäre falsch — Gerätenamen vergibt der
Anwender in der Gardena-App frei, mit Leerzeichen und Umlauten. Bei dieser
Gelegenheit ist `ctype_digit()` durch `preg_match()` ersetzt: `ctype` ist
nicht in jeder PHP-Zusammenstellung geladen und steht nicht in `dpkg/apt`.

**Die Formulare trugen kein Merkmal gegen fremde Absender.** Der angemeldete
Bereich ist durch die Anmeldung des LoxBerry geschützt — gegen eine fremde
Seite schützt das nicht, der Browser schickt die hinterlegten Zugangsdaten
mit. Ein untergeschobenes Formular hätte „Neues Token erzeugen" auslösen
können; danach beantwortet der Endpunkt jeden Virtuellen Ausgang in Loxone
mit 403, und ein Virtueller Ausgang wertet die Antwort nicht aus — der
Ausfall wäre still. Jedes Formular trägt jetzt ein aus dem Zugriffstoken
abgeleitetes Merkmal, geprüft **einmal zentral**, bevor irgendein Handler
läuft. Muster übernommen aus dem Abfahrts-Assistenten 1.6.1.

### Drei Aufräumarbeiten

**Der Ordnername des Plugins kam aus zwei Quellen.** Die angezeigten
Adressen benutzten `$lbpplugindir`, die Vorlage der Steuerbefehle dagegen
`getenv('LBPPLUGINDIR') ?: 'gardena'` — und dieser Rückfallwert konnte nie
stimmen, denn `plugin.cfg` legt `FOLDER=gardenasmartsystem` fest. Hätte er
gegriffen, wären alle Befehle der heruntergeladenen Vorlage auf
`/plugins/gardena/…` gelaufen und mit 404 geendet, ohne dass es jemandem
aufgefallen wäre: ein Virtueller Ausgang wertet die Antwort nicht aus. Jetzt
gibt es genau eine Quelle, und wo sie fehlt, wird der Name aus dem
Konfigurationspfad abgeleitet statt geraten — LoxBerry hängt bei einer
Namenskollision eine Nummer an.

**Die Reiter-Bereiche heißen jetzt `sm-seite`, nicht `sm-pane`.** Rein
äußerlich ändert das nichts; die Prüfkette des Hauses sucht am gerenderten
HTML aber wörtlich nach `sm-seite sm-active" id="tab-` und lief bis dahin ins
Leere. Gegengeprüft: das Muster findet in 1.2.0 den aktiven Reiter, in 1.1.9
nichts.

**Leere Textwerte sind jetzt erklärt.** Im Reiter *Einbindung in Loxone*
steht, dass ein Attribut *ohne* Wert gar nicht gesendet wird, eine *leere
Zeichenkette* dagegen schon — und dass ein Virtueller Eingang mit
Befehlserkennung daraus 0 liest. Wer ein Attribut auswertet, das leer werden
kann, nimmt dafür einen Texteingang oder MQTT.

### Neue Funktionen

**Abrufabstand einstellbar.** Der Cron läuft weiter alle fünf Minuten; ein
größerer Abstand wird eingehalten, indem Durchläufe übersprungen werden. Ein
Durchlauf verbraucht zwei Abrufe des Husqvarna-Kontingents.

**HTTP 429 wird abgewartet statt ignoriert.** Antwortet die Wolke mit 429,
hält das Plugin die Rücknahme fest und ruft bis dahin nicht mehr ab —
`Retry-After` wird gelesen, wenn die Gegenstelle sie mitschickt, sonst wird
eine Stunde gewartet. Bis 1.1.9 wurde 429 wie jeder andere Fehler behandelt
und fünf Minuten später wieder angeklopft, was die Sperre verlängert.

**Die Standortliste wird einen Tag lang wiederverwendet.** Sie ändert sich
praktisch nie und kostete bisher die Hälfte aller Abrufe.

**Es wird nur noch bei Änderung gesendet**, sonst höchstens alle 30 Minuten
als Lebenszeichen. Eine Signatur über den gesamten Bestand entscheidet.
Bisher ging bei jedem Lauf jeder Wert hinaus, mit 100 ms Pause je UDP-Wert.

**Weggefallene MQTT-Themen werden geleert.** Wird ein Gerät umbenannt oder
entfernt, bliebe sein retained-Wert sonst für immer im Broker stehen.

**Geräte lassen sich vom Versand ausnehmen.** Sie bleiben im Abbild
sichtbar; es geht nur nichts von ihnen an den Miniserver.

**Wartungszähler für den Messerwechsel**, gerechnet aus `operatingHours`,
mit Quittierknopf. Ab Werk aus. Steht im Abbild keine Stundenzahl, wird
nichts gerechnet und nichts quittiert — statt auf 0 zu raten.

**Der MQTT-Reiter zeigt jetzt das einzutragende Abo** (aus dem eingestellten
Basis-Thema gebildet, nicht mehr fest `gardena/#`) **und eine Tabelle aller
veröffentlichten Themen** mit Bedeutung und letztem Wert.

**Der Reiter „Einbindung in Loxone" hat eine Baustein-Liste**: vierzehn
Zeilen mit Typ, Namensvorschlag, Parametern und Eingängen, dazu die
Erläuterungen zu Ausfallerkennung und Benachrichtigung.

**Vorlage auch für den UDP-Weg.** Aufbau und Attributreihenfolge sind gegen
die maßgebliche Ausfuhr aus Loxone Config vom 12.08.2026 gemessen
(`VirtualInUdp`, `templateType="1"`).

**Der Reiter Geräte zeigt den Zeitstempel der Wolke** je Gerät — also wie
alt die Angabe des Gerätes selbst ist, nicht wann zuletzt abgerufen wurde.

### Was bewusst NICHT umgesetzt ist

Drei Vorschläge stehen weiter offen, weil ihre **Voraussetzung nicht
gemessen** ist. Sie umzusetzen hieße, auf eine Vermutung zu bauen:

* **Mehrventil-Geräte.** Dienste eines Gerätes werden nach Diensttyp
  abgelegt; melden sich mehrere gleichartige (eine *smart Irrigation
  Control* mit sechs Ventilen), überschreiben sie einander. Belegt ist das
  im Code — **ungeprüft ist, ob die Wolke das wirklich so liefert**.
  Aufgelöst wird es durch ein `?action=list` an einer Anlage mit einem
  solchen Gerät.
* **Zustände als Zahl.** `activity`, `state` und `rfLinkState` kommen als
  Text; eine Zuordnung Text→Zahl bräuchte die vollständige Werteliste.
  Sie ist hier nicht gemessen, und eine erfundene Tabelle wäre schlimmer als
  keine.
* **Echtzeit über WebSocket** (`POST /v2/websocket`). Das ist der richtige
  Weg, wenn das Abrufkontingent wirklich so eng ist, wie Fremdquellen
  berichten — aber es braucht einen Dauerläufer statt eines Cron-Skripts.
  Solange die Grenze nicht belegt ist, wäre der Umbau eine Wette.

### Was geprüft wurde — und was nicht

Geprüft: Syntax gegen PHP 7.4.33 **und** 8.4.24; die Oberfläche gerendert bei
Neuinstallation, im Aktualisierungsfall (Konfiguration ohne die neuen
Schlüssel), im gesunden und im gestörten Zustand; die Vorlagen durch
`simplexml_load_string()`; das Lebenszeichen mit einem UDP-Horcher auf
127.0.0.1 **auf dem Draht** gemessen, mit und ohne die Erweiterung `sockets`;
die Titel der Vorlage gegen die wirklich gesendeten Themen, mit einem
Kontrollgerät ohne Sonderzeichen und einem mit Umlaut; `?device[]=x` gegen
beide PHP-Fassungen, mit gültigem Gerätenamen als Kontrollfall; ein Attribut
mit `null` gegen eines mit `0` und eines mit leerer Zeichenkette, auf dem
Draht mitgelesen; der Formularschutz ohne, mit falschem und mit richtigem
Merkmal; das Muster, mit dem die hauseigene Prüfkette den aktiven Reiter am
gerenderten HTML sucht, mit 1.1.9 als Kontrollfall; der Ordnername in den
erzeugten Steuerbefehlen; Sprachdateien deckungsgleich (167 Schlüssel je
Seite). Das Archiv ist gepackt und byteweise gegen den Ordner geprüft.

**Nicht geprüft:** der Betrieb an einer echten GARDENA-Anlage. Alle Aussagen
über die Antwort der Husqvarna-Wolke stützen sich auf den vorhandenen Code
und die Schnittstellenbeschreibung, nicht auf eine Messung am Gerät.

## Neu in 1.1.8

**Das Plugin konnte seine eigene Konfiguration nicht lesen.** Die
`gardena.cfg` kommentiert mit `#`. PHPs INI-Zerleger kennt als
Kommentarzeichen seit PHP 7 aber nur noch `;` — er liest die Kommentarzeilen
als Zuweisungen und bricht an der ersten mit einem Sonderzeichen ab.
`parse_ini_file()` gab daraufhin `false` zurück, gemessen gegen die
mitgelieferte `config/gardena.cfg` unter PHP 7.4.33 und 8.4.24, beide gleich.

Die Folge war an zwei Stellen unterschiedlich schwer:

* **Der Dienst startete nicht.** `gardenaMain.php` bricht bei nicht lesbarer
  Konfiguration mit `LOGCRIT` und `exit(1)` ab — genau das trat ein.
* **Die Oberfläche las nur die Vorgaben.** `gardena_cfg_read()` lieferte
  `ENABLED=0`, leere Zugangsdaten und kein Token, egal was eingetragen war.

Betroffen ist jede Installation, deren `gardena.cfg` diese Kommentarzeilen
enthält — also jede **Neuinstallation**. Bei einer aktualisierten Anlage
hängt es davon ab, ob die Zeilen jemals hineingekommen sind:
`gardena_cfg_write()` arbeitet zeilenweise und lässt vorhandene Kommentare
stehen, fügt aber keine hinzu.

Behoben mit einer gemeinsamen Funktion `gardena_ini_lesen()`, die beide
Stellen benutzen — damit sie nicht wieder auseinanderlaufen. Sie entfernt vor
dem Zerlegen nur ganze Zeilen, deren erstes sichtbares Zeichen `#` ist; ein
`#` **innerhalb** eines Wertes bleibt erhalten.

## Version 1.0.0 – was ist neu

- **Neue API**: Husqvarna/GARDENA **smart system API v2** mit OAuth2
  (Application Key + Secret). Die alte sg-1-API mit Benutzername/Passwort wurde
  von Gardena abgeschaltet – deshalb funktionierten ältere Versionen nicht mehr.
- **Neue Admin-Oberfläche** für LoxBerry 3/4 (die alte Perl-Oberfläche nutzte das
  LoxBerry-1.x-Templatesystem und war auf aktuellen Systemen kaputt).
- **MQTT-Unterstützung** über das LoxBerry MQTT Gateway (keine Zusatzsoftware nötig).
- PHP 7.4 und PHP 8.x kompatibel; SVG-Icon (PNG als Fallback).

## Einrichtung

1. Auf https://developer.husqvarnagroup.cloud mit dem GARDENA-Konto anmelden.
2. **Create application** → Name egal, Redirect-URL z. B. `http://localhost`.
3. In der Application unter **Connect an API** die **GARDENA smart system API** verbinden.
4. **Application Key** und **Application Secret** in der Plugin-Oberfläche eintragen,
   Plugin aktivieren, speichern – der Verbindungstest zeigt sofort, ob es klappt.

## Loxone

- **Werte**: Virtueller UDP-Eingang (Standard-Port 5005), Format
  `SERVICE.Gerätename.attribut:wert` – oder via MQTT Gateway
  (Topics `gardena/<Gerät>/<SERVICE>/<attribut>`).
- **Kommandos** (Virtueller Ausgang, Befehl bei EIN), Beispiele:
  - `/plugins/gardenasmartsystem/index.php?action=command&token=TOKEN&device=NAME&type=MOWER_CONTROL&cmd=START_SECONDS_TO_OVERRIDE&seconds=3600`
  - `...&type=MOWER_CONTROL&cmd=PARK_UNTIL_NEXT_TASK`
  - `...&type=VALVE_CONTROL&cmd=START_SECONDS_TO_OVERRIDE&seconds=1800`
- **Musterprojekt:** Der Reiter *Einbindung in Loxone* zeigt seit 1.2.19 vier Baustein-Seiten zum Nachbauen
  (Anleitung, Tabelle, Hinweise, Bild). Fertig verbunden stehen sie auf den Seiten „GARDENA smart system“,
  „… Mähroboter“, „… Ventil“ und „… Sensor und Steckdose“ im
  [LoxBerry-Plugins Musterprojekt](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt) – die ganze
  Projektdatei mit allen Plugin-Seiten und Vorlagen.
- **Zustände als Zahl** (seit 1.2.19): je Gerät `COMMON/online`, `MOWER/maeht`, `MOWER/station`, `VALVE/offen`,
  `POWER_SOCKET/an` und `…/stoerung` mit 1 oder 0, abgeleitet aus den Texten der Wolke („1 bei bekanntem Wert,
  sonst 0“), zusätzlich zu allen bisherigen Themen.
- Geräteliste/Diagnose: `/plugins/gardenasmartsystem/index.php?action=list&token=…`
  (rein lesend, aber **mit** Token — seit 1.1.0 verlangen es alle Endpunkte)
- **Gleicher Ventil- oder Steckdosenbefehl nur einmal:** Derselbe Befehl mit derselben
  Dauer an dasselbe Ventil (`type=VALVE_CONTROL`) oder dieselbe Steckdose
  (`type=POWER_SOCKET_CONTROL`) innerhalb von 60 Sekunden geht nicht erneut an die Wolke.
  Der Endpunkt antwortet dann mit HTTP 200 und `UNVERAENDERT=1`, und der Befehl zählt
  nicht gegen die 30 Befehle je Stunde. Ein anderer Befehl geht sofort hinaus (etwa „aus“
  nach „ein“). Mäherbefehle gehen jedes Mal hinaus: der Mäher wechselt seinen Zustand
  selbst (Laden, Regen, Zeitplan), ein zweites Start ist dort ein neuer Auftrag. Lässt
  sich der Merker im Protokollordner nicht führen, werden Ventil- und Steckdosenbefehle
  mit HTTP 503 abgewiesen; Mäherbefehle laufen weiter.
- **Geräteliste roh** (Reiter *Test*): fragt die Wolke einmal (höchstens einmal je Minute,
  nie während einer Abrufsperre) und zeigt ihre Antwort, wie sie kommt — gekürzt auf
  20 000 Zeichen, jede Kennung durch einen Platzhalter ersetzt (der Teil hinter dem
  Doppelpunkt bleibt), Seriennummern geschwärzt, ohne Key, Secret und Tokens. Damit lässt
  sich an einer echten Anlage messen, wie die Wolke ein Gerät mit mehreren Ventilen liefert.

### Zugriffstoken

Alles, was etwas auslöst (`action=command`, `action=refresh`), verlangt ein Token.
Ohne diese Prüfung könnte jedes Gerät im Netz – und über eine unbedacht weitergeleitete
Portfreigabe auch jemand von außen – den Mäher losschicken oder die Bewässerung aufdrehen.

Das Token wird beim ersten Öffnen der Plugin-Oberfläche automatisch erzeugt und dort
angezeigt; die fertigen Loxone-Adressen enthalten es bereits. Ist noch keins hinterlegt,
werden Schaltbefehle abgewiesen (fail closed). Über „Neues Token erzeugen“ lässt es sich
jederzeit wechseln – die Virtuellen Ausgänge in Loxone müssen dann angepasst werden.

## Schnittstelle für die Bewässerung (Ventile direkt, ab Werk aus)

Das Plugin *Bewässerung* kann die GARDENA-Ventile direkt öffnen, schließen und ihren
Zustand lesen, ohne den Umweg über Loxone. Die Schnittstelle ist **ab Werk aus**; eine
eingerichtete Anlage ändert sich durch das Update nicht. Eingeschaltet wird sie im Reiter
*Einstellungen*, Abschnitt „Schnittstelle für die Bewässerung“. Dort steht auch die
Höchstdauer je Öffnen (1–180 Minuten, ab Werk 60), und dort entsteht das Ventil-Token.

**Aufruf** — nur per POST und nur vom LoxBerry selbst (`127.0.0.1`/`::1`):

```
POST http://127.0.0.1/plugins/gardenasmartsystem/index.php
     action=ventil&token=<Ventil-Token>&ventil=<Gerätename>&befehl=oeffnen&minuten=10
     action=ventil&token=<Ventil-Token>&ventil=<Gerätename>&befehl=schliessen
     action=ventil&token=<Ventil-Token>&ventil=<Gerätename>&befehl=zustand
```

- `ventil` ist der Gerätename aus der GARDENA-App (Groß-/Kleinschreibung egal) oder die
  Gerätekennung, wie bei `?action=command`.
- `minuten` gehört nur zu `oeffnen` und ist dort Pflicht: 1 bis zur eingestellten
  Höchstdauer. Ein längerer Wert wird mit HTTP 400 abgewiesen, nicht gekürzt.
- `quelle` (freiwillig, `A-Z a-z 0-9 _ -`, höchstens 40 Zeichen) erscheint nur im Protokoll.
- Andere Felder werden mit HTTP 400 abgewiesen.

**Antwort:** eine Zeile `GARDENA_VENTIL;OK=1;…` bzw. `GARDENA_VENTIL;OK=0;GRUND=…` und ein
passender HTTP-Code.

| Fall | HTTP | Antwort |
|---|---|---|
| geöffnet | 200 | `OK=1;BEFEHL=oeffnen;MINUTEN=10;GESENDET=1;BIS=<Unix-Zeit>` |
| geschlossen | 200 | `OK=1;BEFEHL=schliessen;GESENDET=1` |
| derselbe Befehl binnen 60 s | 200 | `OK=1;BEFEHL=…;UNVERAENDERT=1;SEIT_S=<s>` (nichts gesendet) |
| Zustand | 200 | `OK=1;BEFEHL=zustand;OFFEN=0/1/-;AKTIVITAET=…;ALTER=<s>;LETZTER_BEFEHL=oeffnen/schliessen/laeuft/-;LETZTE_MINUTEN=…;LETZTER_BEFEHL_VOR_S=<s>` |
| Zustand veraltet (älter als 3× Takt) | 200 | wie oben, aber `OK=0;GRUND=VERALTET` |
| `?action=ventil` in der Adresse | 405 | `GRUND=NUR_POST` |
| nicht vom LoxBerry selbst | 403 | `GRUND=NUR_LOKAL` |
| Schnittstelle aus | 409 | `GRUND=SCHNITTSTELLE_AUS` |
| kein / falsches Ventil-Token | 403 | `GRUND=KEIN_TOKEN` / `GRUND=TOKEN` |
| „Plugin aktiv: Nein“ / keine Zugangsdaten (nur oeffnen/schliessen) | 409 | `GRUND=PLUGIN_AUS` / `GRUND=KEINE_ZUGANGSDATEN` |
| Befehl, Feld, Länge, `minuten` falsch | 400 | `GRUND=BEFEHL`, `FELD`, `ZU_LANG`, `UNBEKANNTES_FELD`, `VENTIL_FEHLT`, `MINUTEN;ERLAUBT=1..<n>`, `MINUTEN_UNNOETIG`, `QUELLE` |
| noch kein Geräte-Abbild | 503 | `GRUND=KEIN_ABBILD` |
| Gerät unbekannt / ohne Ventil | 404 | `GRUND=VENTIL_UNBEKANNT` / `GRUND=KEIN_VENTIL` |
| Gerät mit mehreren Ventilen | 409 | `GRUND=MEHRVENTIL;ANZAHL=<n>` |
| Abrufsperre nach HTTP 429 | 503 | `GRUND=ABRUFSPERRE;BIS=<hh:mm>` |
| mehr als 30 Befehle je Stunde | 429 | `GRUND=BREMSE;GRENZE=30` |
| Merker der Bremse nicht nutzbar | 503 | `GRUND=BREMSE_MERKER` |
| Wolke lehnt ab | 502 | `GRUND=ANMELDUNG`, `WOLKE` oder `KONTINGENT;HTTP=<Code>` |

`GESENDET=1` heißt: die Wolke hat den Befehl **angenommen** (HTTP 202), nicht ausgeführt.
Den Zustand liefert `zustand` aus dem letzten Abruf (Takt), nicht live. Ein Befehl, den
die Bewässerung schickt, und derselbe Befehl aus Loxone binnen 60 Sekunden gehen nur
einmal hinaus (gemeinsamer Merker).

**Ventil-Token:** ein eigenes Geheimnis, getrennt vom Token der Loxone-Adressen, und wie ein
Kennwort zu behandeln: es steht im Rumpf des POST, nie in einer Adresse, und nie im
Protokoll. Es entsteht beim ersten Einschalten der Schnittstelle (oder per Knopf „Neues
Ventil-Token erzeugen“) und wird in die Einstellungen der Bewässerung eingetragen. Es
steht in „Einstellungen sichern“; eine Sicherung ohne Ventil-Token behält das geltende.

**Reiter Test:** Die Zeile „Schnittstelle für die Bewässerung“ sagt, ob sie an ist, wie
viele Ventile im Abbild stehen und wann sie zuletzt angemeldet gerufen wurde.

## Hinweise

- Husqvarna begrenzt die API-Nutzung (Rate Limit); wie hoch die Grenze liegt,
  ist in diesem Plugin nicht gemessen. Nach HTTP 429 wartet das Plugin die
  Sperre ab.
- Der Abrufabstand ist eine Auswahl: 5, 10, 15, 30 oder 60 Minuten. Ein früher
  gespeicherter anderer Wert (etwa 20 aus einer Sicherung) bleibt wählbar und ist als
  solcher gekennzeichnet.
- Eine ungültige Eingabe in einem Formular wird beanstandet, und es wird **nichts**
  gespeichert — auch nicht die übrigen Felder. Die eingetippten Werte stehen danach
  wieder im Formular, das beanstandete Feld ist rot umrandet. Still bleiben nur
  Leerzeichen am Rand.
- „Einstellungen sichern“ liefert die Datei immer vollständig. Würde ein gespeicherter
  Wert das Zurückspielen nicht bestehen, steht am Knopf eine gelbe Warnung und in der
  Datei die Kopfzeile `_warnung` (nur die Namen, nie die Werte). Eine Sicherung aus einer
  älteren Fassung ohne die Schlüssel der Bewässerungs-Schnittstelle wird angenommen; die
  laufenden Werte bleiben.
- Protokoll: Reiter *Logdateien*, Datei `log/plugins/gardenasmartsystem/gardena.log`
  (RAM-Scheibe — ein Neustart löscht sie).

## Herkunft, Lizenz und Änderungen

Dieses Plugin ist eine **abgeleitete Arbeit** des ursprünglichen Plugins von
**Michael Jani** (Repository: https://github.com/DiabloVmax1200/LoxBerry-Plugin-GardenaSmartSystem),
veröffentlicht unter der **Apache-Lizenz 2.0**. Lizenztext (`LICENSE`) und
Copyright-Hinweise bleiben unverändert erhalten; die Plugin-Kennung
(`NAME`/`EMAIL` in `plugin.cfg`) wurde bewusst **nicht** geändert.

Gemäß Apache-2.0 (Abschnitt 4b) hier die Liste der geänderten Bestandteile:

- `bin/gardena.class.inc.php` (bis 1.0.2 unter `webfrontend/html/`, seit
  1.1.0 ausserhalb des Apache-Wurzelverzeichnisses) — vollständig neu: GARDENA smart
  system **API v2** (OAuth2, Application Key/Secret) statt der abgeschalteten
  sg-1-API; ab v1.0.1 HTTP wahlweise über cURL oder PHP-Streams
- `webfrontend/htmlauth/index.php`, `webfrontend/html/*` — neue Oberfläche für
  LoxBerry 3/4 anstelle des LoxBerry-1.x-Templatesystems (Perl entfallen)
- `cron/cron.05min` — neuer Abrufzyklus, UDP- und MQTT-Ausgabe
- `dpkg/apt` — `libstring-escape-perl` entfernt (Perl-Teile entfallen),
  `php-curl` nur noch als Empfehlung
- `plugin.cfg` — Fassungsstand, Abhängigkeiten und Selbstaktualisierung
  (die Nummer steht dort, nicht hier: eine zweite Stelle läuft weg)

Forum-Thread des ursprünglichen Plugins:
https://www.loxforum.com/forum/projektforen/loxberry/plugins/160685-plugin-gardena-smart-system

## Fehlerbehebung: „404 Not Found" bei php7.4-curl während der Installation

Meldung im Installationsprotokoll (Beispiel):

```
Err:2 https://packages.sury.org/php bookworm/main amd64 php7.4-curl ... 404 Not Found
E: Unable to fetch some archives, maybe run apt-get update ...
CRITICAL: Error installing php7.4-curl libstring-escape-perl - Error 100
```

**Ursache:** Das Paket `php-curl` ist ein Sammelpaket, das auf die PHP-Version des
Systems zeigt. Auf LoxBerrys mit dem Fremd-Repository *packages.sury.org* landet man
damit bei `php7.4-curl`. Sury hält von jeder PHP-Version aber immer nur den neuesten
Build vor — ist der lokale Paketindex ein paar Wochen alt, zeigt er auf ein Paket,
das dort nicht mehr liegt: 404. Mit dem Plugin selbst hat das nichts zu tun.

**Lösung am LoxBerry (SSH):**

```
sudo apt-get update
sudo apt-get install -y php-curl
```

**Ab v1.0.1 ist das kein Beinbruch mehr:** Das Plugin nutzt cURL nur noch, wenn die
Erweiterung vorhanden ist, und weicht sonst automatisch auf PHP-Streams aus. Es
läuft also auch dann, wenn die Paketinstallation fehlgeschlagen ist; die Oberfläche
weist dann auf die fehlende Erweiterung hin.

**`libstring-escape-perl`** aus der Meldung wird seit v1.0.0 nicht mehr benötigt —
die Perl-Bestandteile der abgeschalteten sg-1-API sind entfallen. Wer die Meldung
sieht, installiert noch die ältere Fassung (v0.0.7) des Plugins.

## Änderungen

Die Freigabenotiz zu jeder Fassung steht bei den Releases:
<https://github.com/timanders22/LoxBerry-Plugin-GardenaSmartSystem/releases>

Der folgende Abschnitt hieß bis 1.2.4 „Änderungen in 1.1.0“ — eine Fassungsnummer
in einer Überschrift wird mit jedem Release falscher. Der Inhalt bleibt, weil
er beschreibt, *warum* das Plugin so gebaut ist; er betrifft die Fassung 1.1.0.

**Zwei offene Türen geschlossen.**

- `gardenaMain.php` lag unter `webfrontend/html/` und war damit von jedem Gerät
  im Netz **ohne Anmeldung** aufrufbar. Jeder Aufruf löste einen vollständigen
  API-Durchlauf aus — die Husqvarna-API hat ein Abrufkontingent — und schickte
  anschließend den gesamten Datenbestand als UDP-Schwall an den Miniserver.
  Die Datei liegt jetzt in `bin/`, der Cron ruft sie über `REPLACELBPBINDIR` auf.
- `?action=list` lieferte die Geräteliste ohne Token: Klarnamen, Ladezustände,
  Verbindungsgüte und vor allem die Service-Kennungen, die ein Schaltbefehl
  braucht. Alle Endpunkte verlangen jetzt das Token.

**Datenverlust bei Updates.**

- `preinstall.sh`, `preupgrade.sh` und `postupgrade.sh` benutzten den festen
  Pfad `/tmp/uploads/…`. Den gibt es nur beim Hochladen über die Oberfläche;
  beim Auto-Update lief das Sichern ins Leere, und `gardena.cfg` mit Application
  Key, Secret und Zugriffstoken war nach dem Update weg. Gesichert wird jetzt
  nach `data/plugins/<Ordner>.upgrade_sicherung` — mit **Punkt**, also als
  Nachbar des Plugin-Ordners und nicht darin: `rm -rf …/<Ordner>/` trifft den
  Nachbarn nicht, und genau deshalb übersteht die Sicherung das Update. Sie
  liegt auf der Karte, nicht in der Ramdisk. Der alte Ort wird beim Update von 1.0.2 noch mitgelesen.
- Das `cp` in `postupgrade.sh` lief ohne Existenzprüfung. Schlug es fehl, legte
  die Zeile darunter per `>>` eine `gardena.cfg` an, in der **nur**
  `LOCALTIME=0` stand — eine Datei ohne Abschnitt `[GARDENA]`, mit der danach
  nichts mehr funktionierte. `LOCALTIME` ist ersatzlos entfallen: der Wert wurde
  im ganzen Plugin nirgends gelesen, er stammt aus der alten sg-1-Fassung.
- Verkettung jetzt als `${ARGV1}_upgrade` statt `$ARGV1\_upgrade`.

**Konfiguration.**

- Die Oberfläche baute die Datei aus ihren acht bekannten Feldern neu zusammen
  und schrieb sie stumpf zurück. Jeder Schlüssel, den sie nicht kannte, war
  danach weg — samt aller erklärenden Kommentare. Jetzt wird
  zusammengeführt: nur die übergebenen Schlüssel werden ersetzt.
- Der neue Schreiber ist abschnittsbewusst, arbeitet unter `flock` und schreibt
  unteilbar (Zwischendatei, dann `rename`). Die Rechte 0640 werden **vor** dem
  Umbenennen gesetzt — in der Datei stehen Secret und Token. Windows-Zeilenenden
  werden dabei entfernt, denn `dos2unix` lief beim Auto-Update nie.

**Weiteres.**

- Sperre gegen gleichzeitige Abrufe. Cron und `?action=refresh` konnten sich
  überholen, die API-Abrufe verdoppeln und dem Miniserver alles doppelt schicken.
- `random_bytes()` kann eine Ausnahme werfen; abgefangen wurde sie nicht, und
  weil `function_exists('random_bytes')` auf jedem PHP 7 wahr ist, war der
  openssl-Weg dahinter unerreichbar. Der letzte Rückfall auf
  `md5(uniqid(mt_rand()))` ist entfallen — das ist kein Zufall für
  Sicherheitszwecke, und dieses Token schützt den einzigen schaltenden Endpunkt.
- MQTT-Themen werden vollständig gesäubert. Bisher wurden nur Leerzeichen
  ersetzt; ein `#` oder `+` im Gerätenamen wäre als MQTT-Platzhalter gelesen
  worden. Der UDP-Port des Gateways wird ersatzweise aus der `general.json`
  gelesen, wenn `mqtt_connectiondetails()` nicht verfügbar ist — in der
  Oberfläche war das immer der Fall.
- Meldungen aus der Oberfläche landen jetzt wirklich im Protokoll. `gardena_log()`
  prüfte korrekt mit `function_exists()` — es gab also **keine** „Call to
  undefined function"-Fehler —, aber weil die Oberfläche `loxberry_log.php` gar
  nicht einband, verschwand jede Meldung wortlos.
- Der `[AUTOUPDATE]`-Block fehlte ganz; `release.cfg` und `prerelease.cfg` gab es
  nicht. Beides ist ergänzt und auf dieses Repository gerichtet. Die
  `RELEASECFG` liest aus dem **Zweig**, das `ARCHIVEURL` zieht aus dem **Tag** —
  bei jedem Release müssen beide mitwandern, sonst bekommen Neuinstallationen
  weiter den alten Stand.

**Oberfläche.** Fünf Reiter nach Hausstandard (Einstellungen, Geräte, Einbindung
in Loxone, Test, Protokoll), als echte Verweise mit serverseitig gesetztem
`sm-active` — die Seite funktioniert damit auch ohne JavaScript. Zweisprachig
Deutsch/Englisch mit Englisch als Rückfallebene (damals 91 Schlüssel je Datei,
inzwischen 222); bis
1.0.2 gab es überhaupt keine Sprachdateien.

### Nicht bestätigt

- **`Content-Length` im Stream-Rückfall.** Der HTTP-Datenstrom von PHP ergänzt
  die Kopfzeile selbst, sobald `content` gesetzt und die Kopfzeile nicht schon
  vorhanden ist (`ext/standard/http_fopen_wrapper.c`). Sie zusätzlich von Hand
  einzutragen wäre im günstigen Fall wirkungslos und im ungünstigen schädlich.
  Ein „411 Length Required" tritt hier nicht auf.
- **Sections in `gardena_cfg_set`.** Solange es nur den einen Abschnitt
  `[GARDENA]` gibt, landete ein angehängter Wert sehr wohl darin. Fragil war es
  trotzdem — bei einem zweiten Abschnitt wäre der neue Wert dort gelandet.
  Deshalb ist die Funktion jetzt abschnittsbewusst, aber nicht wegen eines
  gegenwärtigen Fehlers.

### Zur Frage einer Abspaltung

`NAME`, `FOLDER` und die Angaben unter `[AUTHOR]` sind **bewusst unverändert**
geblieben. LoxBerry erkennt ein Plugin genau an diesen drei Angaben. Wer sie für
eine Veröffentlichung unter neuem Namen ändert, bekommt bei allen bestehenden
Installationen eine zweite, parallel installierte Fassung statt eines Updates —
und beide würden dann alle fünf Minuten dieselben Daten abrufen und an denselben
UDP-Port des Miniservers senden. Eine Abspaltung ist deshalb ein bewusster
Schnitt, kein Nebeneffekt einer Umbenennung.

## Aufgeräumt

Wenig — die Struktur wurde beim Umbau auf 1.1.0 schon geradegezogen (Ordner
`…-master` umbenannt, `gardenaMain.php` und die Bibliotheken nach `bin/`
verlegt). Übrig waren:

- **Zwei Lizenzdateien.** `LICENSE` und `LICENSE.md` trugen denselben
  Apache-2.0-Text; der Unterschied bestand ausschließlich aus Leerzeichen am
  Zeilenanfang und einem fehlenden Zeilenumbruch am Dateiende. Die README
  verweist auf `LICENSE` — `LICENSE.md` ist entfallen, der fehlende
  Zeilenumbruch ergänzt.
- **`icons/README.txt`** — wortwörtlicher Vorlagentext von LoxBerry („Please
  copy your plugin icons here", mit der Aufzählung der benötigten Größen).
  Alle fünf Icons liegen längst daneben.
- **Drei tote Argumentzuweisungen** (`ARGV3`, `ARGV5` in `preinstall.sh`,
  `ARGV1` in `preupgrade.sh`) — zugewiesen und nie gelesen.
- **`.gitignore`** ergänzt. Sie schließt ausdrücklich
  `config/gardena_token.json` und `config/devices_cache.json` aus: beide legt
  das Plugin zur Laufzeit an, und in der ersten steht ein gültiges
  Zugriffstoken der Husqvarna-Wolke.

### Geprüft und in Ordnung

Sprachdateien deckungsgleich (damals 91 Schlüssel je Seite, keiner fehlt, kein
deutscher Text mehr fest in der Oberfläche), keine `__pycache__`-Reste, keine
leeren Ordner, keine doppelten Icons.

### Nachgetragen: `uninstall/uninstall`

Am System gibt es nichts rückgängig zu machen — das Plugin legt weder einen
Systemdienst noch eine sudo-Regel oder einen Benutzer an. Was es hinterlässt,
sind Dateien mit Zugangsdaten: `gardena.cfg` mit Application Key und Secret im
**Klartext** samt Zugriffstoken, `gardena_token.json` mit einem gültigen
OAuth2-Token der Husqvarna-Wolke und `devices_cache.json` mit den Klarnamen und
Service-Kennungen der Geräte.

LoxBerry räumt `config/` und `data/` beim Entfernen normalerweise selbst auf.
Darauf verlässt sich das Skript nicht: der Aufwand ist ein `rm`, der Schaden im
Fehlerfall ein Anmeldegeheimnis, das auf der Karte liegenbleibt. Die Anwendung
im Husqvarna Developer Portal bleibt bestehen — darauf weist die Deinstallation
hin, entfernen muss man sie dort von Hand.


## Fassung 1.2.4 — der Stat-Zwischenspeicher
Die Protokollkappung (262 144 Byte) stand in `bin/functions.inc.php:72`. PHP
merkt sich aber die Antworten von `stat()`: innerhalb **eines** Prozesses
sieht `filesize()` die erste Größe und danach nie wieder eine neue —
`file_put_contents(…, FILE_APPEND)` macht den Eintrag nicht ungültig. Die
Kappung fällt dann still aus.

Gemessen am 29.08.2026, 20 000 Zeilen im selben Prozess:

| | ohne `clearstatcache` | mit |
|---|---|---|
| PHP 7.4.33 | 1 220 000 Byte, **nicht gekappt** | 220 332 Byte, gekappt |
| PHP 8.4.24 | 220 332 Byte, gekappt | 220 332 Byte, gekappt |

Die beiden PHP-Fassungen verhalten sich also verschieden — und LoxBerry 3.x
fährt 7.4. Wer nur unter 8.4 misst, sieht den Fehler nie. Folgen hatte das
hier nicht: die Aufrufer sind kurzlebig, und ein **frischer** Prozess kappt
richtig. Eine Funktion darf aber nicht davon abhängen, wer sie wie oft ruft.

Abhilfe: `clearstatcache(true, …)` **vor** dem Tor; der zweite Parameter
beschränkt das Leeren auf diese eine Datei. Dasselbe Muster tragen Robonect,
Saugroboter, SignalBot, Octopus, Sprachsteuerung und WärmepumpeCloud schon
länger — es ist am 29.08.2026 im ganzen Bestand nachgezogen worden.

