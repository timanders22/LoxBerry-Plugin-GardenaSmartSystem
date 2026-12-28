<?php
require_once __DIR__ . '/haus_bereiche.php';     // gemeinsame Bereiche unter haus/ (seit 1.2.37, Regeln/07)
require_once __DIR__ . '/schaubild.php';
require_once __DIR__ . '/gesund.php';
/**
 * Gardena Smart System - gemeinsame Hilfsfunktionen
 *
 * Liegt seit 1.1.0 in bin/, also ausserhalb des Apache-Wurzelverzeichnisses.
 */

/* ==================================================================
 * Protokoll
 * ================================================================== */

/**
 * Eine Meldung ins Protokoll.
 *
 * Bis 1.0.2 stand hier nur der Weg ueber das LoxBerry-SDK, abgesichert mit
 * function_exists(). Ein toedlicher Fehler drohte dadurch NICHT - die
 * Behauptung, hier gaebe es "Call to undefined function", trifft nicht zu,
 * die Pruefung faengt genau das ab.
 *
 * Der wirkliche Schaden war ein anderer und stiller: die Admin-Oberflaeche
 * bindet loxberry_log.php gar nicht ein. Dort gab es also weder LOGERR noch
 * LOGINF, jede Pruefung schlug fehl - und die Funktion kehrte wortlos
 * zurueck. Wer sich fragte, warum das Speichern des Tokens nicht klappte,
 * fand im Protokoll nichts, weil nie etwas hineingeschrieben wurde.
 *
 * Bis 1.2.7 deshalb zweistufig: bevorzugt das SDK, ersatzweise eine eigene
 * Datei. Seit 1.2.8 nur noch die eigene Datei - siehe gardena_log().
 */

/* Den LoxBerry-Wurzelordner ohne festen Systempfad bestimmen.
 *
 * Vom eigenen Ablageort aufwaerts, bis ein Verzeichnis gefunden ist, das
 * config/plugins, data/plugins UND config/system/general.json traegt
 * (Regeln/06). Das trifft die uebliche Installation genauso wie eine an einem
 * anderen Ort. Findet sich keines - ein entpacktes Archiv, ein fremder Baum -,
 * ist die Antwort ein Leerstring, und kein Aufrufer baut daraus einen Pfad.
 *
 * Bis 1.2.9 genuegten config/plugins und webfrontend: ein ausgepacktes Archiv
 * in einem fremden Baum, der beides traegt (ein Pruefstandsrest), hielt
 * diesen Baum fuer die Wurzel (in WSL gemessen,
 * Pruefung-GardenaSmartSystem-1.2.10, Fall T3). Ein LoxBerry hat die
 * general.json immer, ein solcher Rest nie.
 *
 * Der Name traegt kein Plugin-Kuerzel und ist deshalb abgesichert: zwei
 * Bibliotheken landen nie im selben Prozess, aber die Pruefung kostet nichts.
 */
if (!function_exists('lb_wurzel_ermitteln')) {
    function lb_wurzel_ermitteln()
    {
        $d = __DIR__;
        for ($i = 0; $i < 8; $i++) {
            if (is_dir($d . '/config/plugins') && is_dir($d . '/data/plugins')
                && is_file($d . '/config/system/general.json')) {
                return $d;
            }
            $eltern = dirname($d);
            if ($eltern === $d) { break; }
            $d = $eltern;
        }
        return '';
    }
}

/**
 * Die LoxBerry-Wurzel fuer Dateien des SYSTEMS (general.json, Sprachdateien).
 *
 * Der Reihe nach $lbhomedir und die Konstante LBHOMEDIR des SDK, $LBHOMEDIR,
 * zuletzt die Suche vom eigenen Ablageort aus. Es gilt nur ein Verzeichnis,
 * das config/system/general.json traegt. Sonst: Leerstring - und kein
 * Aufrufer setzt daraus einen Pfad ab der Laufwerkswurzel zusammen.
 */
function gardena_lbhome()
{
    $kandidaten = array(
        isset($GLOBALS['lbhomedir']) ? (string) $GLOBALS['lbhomedir'] : '',
        defined('LBHOMEDIR') ? (string) LBHOMEDIR : '',
        (string) getenv('LBHOMEDIR'),
    );
    foreach ($kandidaten as $k) {
        $k = rtrim($k, '/');
        if ($k !== '' && is_file($k . '/config/system/general.json')) { return $k; }
    }
    return (string) lb_wurzel_ermitteln();
}

/**
 * Wo laeuft dieses Plugin - und darf es auf die Anlage wirken?
 *
 *   'installiert'    diese Bibliothek liegt unter <Wurzel>/bin/plugins/<ordner>
 *                    (physisch verglichen), und die Wurzel traegt general.json
 *   'ausdruecklich'  der Aufrufer nennt Wurzel UND Ordner: $LBHOMEDIR und
 *                    $LBPPLUGINDIR sind gesetzt (so arbeiten die
 *                    Pruefwerkzeuge mit ihrer Attrappe)
 *   ''               ein ausgepacktes Archiv oder ein fremder Baum - dann wird
 *                    nichts geschrieben, nichts gesendet, nichts geschaltet
 *
 * Die Pfade kommen aus dem LoxBerry-SDK, und das erkennt den Pluginordner am
 * Pfad des aufgerufenen Skripts (Regeln/03, "LBPPLUGINDIR ist am Geraet keine
 * Umgebungsvariable"). Aus einem Archiv heraus erkennt es keinen: bis 1.2.9
 * schrieb gardenaMain.php dann seinen Zustand nach config/plugins/ und sein
 * Protokoll samt Sperrdatei nach log/plugins/ der Anlage, ohne Ordnernamen
 * (in WSL gemessen, Pruefung-GardenaSmartSystem-1.2.10, Fall L1; Bauart
 * tb_paths() von Spotpreis-Tibber 0.9.19).
 */
function gardena_lage()
{
    static $lage = null;
    if ($lage !== null) { return $lage; }
    $lage = '';
    $home = isset($GLOBALS['lbhomedir']) ? (string) $GLOBALS['lbhomedir'] : '';
    if ($home === '' && defined('LBHOMEDIR')) { $home = (string) LBHOMEDIR; }
    $home = rtrim($home, '/');
    $ordner = isset($GLOBALS['lbpplugindir']) ? (string) $GLOBALS['lbpplugindir'] : '';
    if ($ordner === '' && defined('LBPPLUGINDIR')) { $ordner = (string) LBPPLUGINDIR; }
    $konf = isset($GLOBALS['lbpconfigdir']) ? (string) $GLOBALS['lbpconfigdir'] : '';
    if ($home === '' || $ordner === '' || $konf === '') { return $lage; }
    $soll = @realpath($home . '/bin/plugins/' . $ordner);
    $ist = @realpath(__DIR__);
    if ($soll !== false && $ist !== false && $soll === $ist
        && is_file($home . '/config/system/general.json')) {
        $lage = 'installiert';
    } elseif ((string) getenv('LBPPLUGINDIR') !== ''
              && rtrim((string) getenv('LBHOMEDIR'), '/') === $home) {
        $lage = 'ausdruecklich';
    }
    return $lage;
}

/**
 * Das Protokoll des Plugins - EINE Datei, gardena.log.
 *
 * Bis 1.2.7 schrieben Dienst und Oberflaeche ueber das LoxBerry-SDK
 * (LBLog::newLog mit 'name' und 'logdir'). Am Geraet gemessen (LoxBerry 4.0,
 * 17.09.2026) hatte das zwei Folgen:
 *
 *   1. Jeder Cron-Lauf legte eine NEUE Datei mit Zeitstempel im Namen an -
 *      zwoelf je Stunde, auch bei ausgeschaltetem Plugin. log/plugins liegt
 *      auf der RAM-Scheibe, und log_maint.pl kuerzt dort stuendlich ueber
 *      ALLE Plugins hinweg auf die 24 juengsten Dateien. Gardena half damit,
 *      die Protokolle anderer Plugins wegzuraeumen.
 *   2. Die Plugin-Datenbank fuehrt fuer dieses Plugin loglevel -1 (plugin.cfg
 *      setzt CUSTOM_LOGLEVELS nicht). Das SDK schreibt dann nur die Kopf- und
 *      Schlusszeilen; jedes LOGINF, LOGERR und LOGCRIT fiel weg. Belegt an
 *      der Datei vom 17.09.2026 01:15: "Plugin ist deaktiviert" stand nicht
 *      darin. Ein Fehler des Dienstes war damit nirgends zu lesen.
 *
 * Jetzt schreibt JEDER Teil - Dienst, Oberflaeche, Endpunkt - in dieselbe
 * Datei, gekappt auf 256 kB. Der Loglevel-Waehler der Plugin-Verwaltung
 * bleibt aus: dieses Plugin wertet ihn nicht aus, also bietet es ihn nicht an.
 * 'DEB' wird nicht geschrieben (je Wert eine Zeile waere zu viel).
 */
function gardena_log_datei($name = 'gardena.log')
{
    $dir = isset($GLOBALS['lbplogdir']) ? (string) $GLOBALS['lbplogdir'] : '';
    if ($dir === '' || !is_dir($dir)) { return ''; }
    return rtrim($dir, '/') . '/' . $name;
}

function gardena_log($level, $msg)
{
    $level = strtoupper((string) $level);
    if ($level === 'DEB') { return; }
    $f = gardena_log_datei();
    if ($f === '') { return; }
    // clearstatcache VOR dem Tor: ein anhaengendes file_put_contents macht
    // den stat-Zwischenspeicher nicht ungueltig (unter 7.4 gemessen).
    clearstatcache(true, $f);
    if (is_file($f) && filesize($f) > 262144) {
        // Gekuerzt wird unter Sperre, sonst schreibt ein zweiter Prozess
        // waehrenddessen ans alte Ende und verliert seine Zeile.
        $fh = @fopen($f, 'c+');
        if ($fh && flock($fh, LOCK_EX)) {
            $rest = array_slice(file($f, FILE_IGNORE_NEW_LINES) ?: array(), -400);
            ftruncate($fh, 0); rewind($fh);
            fwrite($fh, implode("\n", $rest) . "\n");
            flock($fh, LOCK_UN);
        }
        if ($fh) { fclose($fh); }
    }
    // Eine Meldung ist eine Zeile: Texte der Wolke koennen Umbrueche tragen.
    $msg = str_replace(array("\r\n", "\r", "\n"), ' ', (string) $msg);
    @file_put_contents($f, '[' . date('Y-m-d H:i:s') . '] ' . $level . ' ' . $msg . "\n",
                       FILE_APPEND | LOCK_EX);
}

/**
 * Eine Zustandsmeldung, die sich bei jedem Lauf wiederholt, hoechstens
 * einmal je Stunde - oder sofort, wenn sich ihr Wortlaut geaendert hat.
 *
 * "Plugin ist deaktiviert" oder "nichts geaendert" stuenden sonst
 * 288-mal am Tag im Protokoll, und die eine Zeile, die zaehlt, ginge darin
 * unter. Der Merker liegt im Protokollordner (RAM-Scheibe, kein Schreiben
 * auf die Speicherkarte) und endet nicht auf .log, damit die Logwartung
 * ihn nicht mitzaehlt.
 */
function gardena_log_gebremst($merker, $level, $msg, $sekunden = 3600)
{
    $s = gardena_log_datei('gardena_' . preg_replace('/[^a-z0-9_]/', '', (string) $merker) . '.merker');
    if ($s === '') { return; }
    clearstatcache(true, $s);
    if (is_file($s) && (time() - (int) filemtime($s)) < $sekunden
        && (string) @file_get_contents($s) === (string) $msg) {
        return;
    }
    gardena_log($level, $msg);
    @file_put_contents($s, (string) $msg);
}

/**
 * Protokollzeile des Loxone-Endpunkts.
 *
 * Bewusst OHNE das SDK: der Endpunkt laeuft unter dem Webserver, legt kein
 * Protokollobjekt an (LBLog::newLog), und gardena_log() nimmt trotzdem den
 * SDK-Weg, sobald loxberry_log.php eingebunden ist - die Zeile verschwindet
 * dann spurlos. Genau diese Bauart machte in 1.1.9 den Reiter Logdateien
 * strukturell leer.
 *
 * Warum es die Zeile ueberhaupt braucht: der Miniserver kann sich nicht
 * beschweren. Ohne Protokoll ist "der Miniserver ruft nicht an" nicht von
 * "er ruft an und wird abgewiesen" zu unterscheiden.
 *
 * Die Zugangsmarke steht NIE darin - ein Protokoll, das Geheimnisse
 * mitschreibt, verlagert das Problem nur in eine Datei, die laenger lebt.
 * Von aussen kommende Werte, die gerade abgewiesen wurden, stehen mit ihrer
 * LAENGE darin, nicht im Wortlaut.
 */
function gardena_endpunkt_log($msg, $gebremst = false)
{
    $dir = isset($GLOBALS['lbplogdir']) ? (string) $GLOBALS['lbplogdir'] : '';
    if ($dir === '' || !is_dir($dir)) { return false; }
    $f = rtrim($dir, '/') . '/gardena_endpunkt.log';

    /*
     * Lesende Erfolge werden GEBREMST.
     *
     * Der Miniserver fragt den Endpunkt im Sechzigsekundentakt ab. Jede
     * geglueckte Abfrage zu protokollieren ergaebe 1440 gleichlautende Zeilen
     * am Tag - ein Dauerzustand gehoert in die gebremste Meldung, sonst sieht
     * beim dritten Mal niemand mehr hin. Abweisungen und schaltende Aufrufe
     * sind selten und gehen IMMER hinaus; sie sind der Grund, warum es das
     * Protokoll gibt.
     *
     * Der Merker liegt in log/ - auf dem LoxBerry eine Ramdisk, also kein
     * Schreibvorgang je Minute auf der Speicherkarte.
     */
    if ($gebremst) {
        $stempel = rtrim($dir, '/') . '/gardena_endpunkt.stempel';
        clearstatcache(true, $stempel);
        if (is_file($stempel) && (time() - (int) filemtime($stempel)) < 3600) {
            return true;
        }
        @touch($stempel);
        $msg .= ' (gebremst: die naechste Zeile dieser Art fruehestens in einer Stunde)';
    }

    // clearstatcache VOR dem aeusseren Tor: PHP haelt die stat()-Antwort im
    // Zwischenspeicher, und ein anhaengendes file_put_contents macht den
    // Eintrag nicht ungueltig. Unter 7.4 oeffnete die Kappung sonst nie.
    clearstatcache(true, $f);
    if (is_file($f) && filesize($f) > 262144) {
        $fh = @fopen($f, 'c+');
        if ($fh && flock($fh, LOCK_EX)) {
            $rest = array_slice(file($f, FILE_IGNORE_NEW_LINES) ?: array(), -200);
            ftruncate($fh, 0); rewind($fh);
            fwrite($fh, implode("\n", $rest) . "\n");
            flock($fh, LOCK_UN);
        }
        if ($fh) { fclose($fh); }
    }
    $wer = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '-';
    $wer = preg_replace('/[^0-9a-fA-F.:]/', '', $wer);
    if ($wer === '') { $wer = '-'; }
    return @file_put_contents($f, '[' . date('Y-m-d H:i:s') . '] ' . $wer . ' ' . $msg . "\n",
                              FILE_APPEND | LOCK_EX) !== false;
}

/* ==================================================================
 * UDP und MQTT
 * ================================================================== */

/**
 * Kann dieses PHP ueberhaupt UDP?
 *
 * Bis 1.1.9 stand in sendUDP() nur ein @ vor socket_create(). Das
 * unterdrueckt Warnungen - eine "Call to undefined function" ist aber ein
 * toedlicher Fehler und laesst sich nicht unterdruecken. Fehlte die
 * Erweiterung php-sockets, starb der Cron-Lauf beim ERSTEN Wert: der
 * Geraete-Zwischenspeicher wurde nie geschrieben, die Oberflaeche zeigte
 * dauerhaft "Noch keine Daten", die Vorlagenknoepfe blieben ausgeblendet,
 * ?action=command fand nie eine Dienstkennung, und das Protokoll brach ohne
 * LOGEND mitten ab. Die Oberflaeche warnte korrekt vor der fehlenden
 * Erweiterung (function_exists), der Dienst nicht.
 *
 * dpkg/apt installiert php-sockets nicht - postinstall.sh rechnet ausdruecklich
 * mit ihrem Fehlen. Der Fall ist also vorgesehen und muss getragen werden.
 *
 * Betrifft BEIDE Wege: das MQTT-Gateway wird ebenfalls ueber UDP beschickt.
 */
function gardena_udp_moeglich()
{
    return function_exists('socket_create') && function_exists('socket_sendto')
        && function_exists('socket_close');
}

function sendUDP($data, $destIP, $destPort)
{
    $destPort = (int) $destPort;
    if ($destIP === '' || $destPort < 1 || $destPort > 65535) {
        gardena_log('ERR', 'UDP: unbrauchbares Ziel (' . $destIP . ':' . $destPort . ')');
        return false;
    }
    if (!gardena_udp_moeglich()) {
        gardena_log('ERR', 'Die PHP-Erweiterung sockets fehlt - es kann WEDER ueber UDP '
            . 'NOCH ueber MQTT gesendet werden. Nachinstallieren: apt-get install -y php-sockets');
        return false;
    }
    if (!($socket = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP))) {
        $errorcode = socket_last_error();
        gardena_log('ERR', 'UDP-Socket konnte nicht erstellt werden: ['
            . $errorcode . '] ' . socket_strerror($errorcode));
        return false;
    }
    // mbstring steht nicht in dpkg/apt und ist damit nicht zugesichert. Der
    // Aufruf soll ungueltiges UTF-8 aus der fremden Wolke wegraeumen; fehlt
    // die Erweiterung, geht die Zeichenkette unveraendert hinaus. Das ist
    // schlechter als die Bereinigung, aber unendlich viel besser als ein
    // toedlicher Fehler mitten im Sendelauf.
    $dataEnc = function_exists('mb_convert_encoding')
        ? mb_convert_encoding((string) $data, 'UTF-8', 'UTF-8')
        : (string) $data;
    $numBytesSent = @socket_sendto($socket, $dataEnc, strlen($dataEnc), 0, $destIP, $destPort);
    if ($numBytesSent === false) {
        $errorcode = socket_last_error($socket);
        gardena_log('ERR', 'UDP-Daten konnten nicht gesendet werden: ['
            . $errorcode . '] ' . socket_strerror($errorcode));
        socket_close($socket);
        return false;
    }
    socket_close($socket);
    return true;
}

/**
 * Den UDP-Eingangsport des LoxBerry-MQTT-Gateways ermitteln.
 *
 * Zwei Wege, in dieser Reihenfolge:
 *
 *   1. mqtt_connectiondetails() aus dem SDK. Die gibt es nur, wenn
 *      loxberry_io.php geladen wurde - in der Admin-Oberflaeche ist das
 *      nicht der Fall, und bis 1.0.2 war damit ueberhaupt kein Port zu
 *      bekommen.
 *   2. Unmittelbar aus config/system/general.json. Das MQTT-Gateway ist
 *      seit LoxBerry 3 Bestandteil des Systems, die Datei ist immer da.
 *
 * Beide Schluesselschreibweisen werden gelesen: die Datei fuehrt je nach
 * LoxBerry-Fassung "Mqtt"/"Udpinport" oder "mqtt"/"udpinport".
 */
function gardena_mqtt_udpport()
{
    static $port = null;
    if ($port !== null) { return $port; }
    $port = 0;

    if (function_exists('mqtt_connectiondetails')) {
        $creds = mqtt_connectiondetails();
        if (is_array($creds) && !empty($creds['udpinport'])) {
            $port = (int) $creds['udpinport'];
        }
    }
    if (!$port) {
        // Ohne Wurzel wird nichts gelesen. Bis 1.2.9 hiess eine leere Wurzel
        // '' . '/config/system/general.json', also eine Datei ab der
        // Laufwerkswurzel, und deren Port galt (in WSL gemessen,
        // Pruefung-GardenaSmartSystem-1.2.10, Fall T2).
        $home = gardena_lbhome();
        $gen = ($home !== '')
            ? @json_decode((string) @file_get_contents($home . '/config/system/general.json'), true)
            : null;
        // is_array() vor dem verschachtelten Zugriff: waere der Wert eine
        // Zeichenkette mit Inhalt, verrechnete PHP den Schluessel zu
        // Position 0, isset() waere wahr, und der Port ergaebe sich aus dem
        // ersten Buchstaben. Die Meldungen gingen dann an einen
        // ausgewuerfelten Port.
        foreach (array(array('Mqtt', 'Udpinport'), array('mqtt', 'udpinport')) as $paar) {
            list($a, $b) = $paar;
            if (isset($gen[$a]) && is_array($gen[$a]) && isset($gen[$a][$b])) {
                $port = (int) $gen[$a][$b];
                if ($port) { break; }
            }
        }
    }
    if ($port < 1 || $port > 65535) {
        $port = 0;
        gardena_log('ERR', 'MQTT-Gateway: UDP-Eingangsport nicht ermittelbar - '
            . 'ist das MQTT-Gateway im LoxBerry eingerichtet?');
    } else {
        gardena_log('DEB', 'MQTT-Gateway, UDP-Eingangsport: ' . $port);
    }
    return $port;
}

/**
 * Ein Thema fuer das MQTT-Gateway.
 *
 * Das Gateway liest die UDP-Zeile als drei Teile: Verb, Thema, Rest. Getrennt
 * wird an Leerzeichen - ein Leerzeichen IM Thema verschiebt alles dahinter.
 *
 * Bis 1.0.2 wurden nur Leerzeichen ersetzt. Das genuegt nicht: die Themen
 * werden aus GERAETENAMEN gebaut, und die vergibt der Anwender in der
 * Gardena-App frei. Ein Umbruch, ein Doppelkreuz (# ist im MQTT-Thema ein
 * Platzhalter!), ein Pluszeichen (ebenso) oder ein Umlaut haben dort nichts
 * verloren.
 */
function gardena_mqtt_thema($thema)
{
    $t = preg_replace('#[^A-Za-z0-9_/\-]#', '_', (string) $thema);
    return trim(preg_replace('#/+#', '/', $t), '/');
}

/**
 * Eine Nutzlast fuer das MQTT-Gateway.
 *
 * Zeilenumbrueche muessen weg: das Gateway liest zeilenweise. Ein Umbruch
 * mitten in der Nutzlast macht aus einer Nachricht zwei - die zweite beginnt
 * nicht mit dem Verb und wird verworfen. Leerzeichen sind dagegen in Ordnung,
 * das Gateway nimmt den ganzen Rest der Zeile.
 */
function gardena_mqtt_nutzlast($wert)
{
    $w = str_replace(array("\r\n", "\r", "\n", "\t"), ' ', (string) $wert);
    return trim(preg_replace('/ {2,}/', ' ', $w));
}

/**
 * MQTT-Publish ueber das LoxBerry-MQTT-Gateway (UDP-Schnittstelle).
 * Kein eigener MQTT-Client noetig - das Gateway nimmt Nachrichten der Form
 * "publish <Thema> <Wert>" bzw. "retain <Thema> <Wert>" entgegen.
 */
/**
 * Eine Zeile an den UDP-Eingang des Gateways - mit 5 ms Abstand vor jedem
 * Datagramm (1.2.11, M6). Bis 1.2.10 gab es eine Pause nur im UDP-Zweig zum
 * Miniserver; ueber MQTT gingen 116 Datagramme in 0,026 s hinaus (in WSL
 * gemessen, Durchgang 29.09.2026, mqtt Befund 7). Am Geraet verlor ein
 * solcher Stoss am Eingang rund 12,6 % (Regeln/07; Muster Fensterbilanz
 * 0.12.9, 5 ms je Datagramm).
 */
function gardena_gateway_senden($zeile)
{
    $udpport = gardena_mqtt_udpport();
    if (!$udpport) { return false; }
    usleep(5000);
    return sendUDP($zeile, '127.0.0.1', $udpport);
}

function mqttPublish($topic, $value, $retain = false)
{
    $nutzlast = gardena_mqtt_nutzlast($value);
    /*
     * Ein LEERER Wert geht nie hinaus - er geht als "-" hinaus (1.2.11, M1;
     * Entscheidung 5 vom 29.09.2026).
     *
     * Eine leere Nutzlast mit Retain LOESCHT das zurueckbehaltene Thema
     * (mqttgateway.pl, sub udpin), und das Gateway reicht sie als leeren Wert
     * an den Miniserver weiter. Bis 1.2.10 ging ein leerer Wert fluechtig
     * hinaus: activity='' kam als leere Nachricht an, und im Broker blieb der
     * alte Zustand (etwa OK_CUTTING) zurueckbehalten stehen (in WSL gemessen,
     * mqtt Befund 1, Fall N1). Der Strich steht NACH dem Saeubern (Regeln/07,
     * Sprachsteuerung 0.11.5): ein Wert aus blossem Leerraum wird erst hier
     * leer. Retained bleibt, was die Tabelle sagt - ein Zustand ohne Aussage
     * steht dann als "-" im Broker, nie als Altwert.
     *
     * Loeschen ist eine eigene Absicht und hat eine eigene Funktion:
     * gardena_mqtt_loeschen() - nur fuer das gewollte Abraeumen
     * (Praefixwechsel, Abschalten, Deinstallation).
     */
    if ($nutzlast === '') { $nutzlast = '-'; }
    $msg = ($retain ? 'retain ' : 'publish ') . gardena_mqtt_thema($topic) . ' ' . $nutzlast;
    return gardena_gateway_senden($msg);
}

/**
 * Ein zurueckbehaltenes Thema im Broker loeschen (leere Nutzlast mit Retain).
 *
 * Gemessen am Gateway (LoxBerry 4.0, mqttgateway.pl v1, 06.09.2026):
 * ist das Thema im Gateway abonniert, bekommt es seine eigene leere
 * Veroeffentlichung zurueck und reicht sie als LEEREN Wert an den Miniserver
 * weiter ("HTTP: Preparing input ... : " - 74 Faelle im Protokoll). Geloescht
 * wird also nur im Broker; der virtuelle Eingang bekommt einen leeren Wert.
 * Wer danach einen gueltigen Wert hat, schickt ihn unmittelbar hinterher.
 */
function gardena_mqtt_loeschen($topic)
{
    return gardena_gateway_senden('retain ' . gardena_mqtt_thema($topic) . ' ');
}

/**
 * Die Themen unter Plugin/STATUS, die eine Vorfassung zurueckbehalten hat:
 * bis 1.2.5 ging das Lebenszeichen retained hinaus (Kopfkommentar der
 * Altwert-Abraeumung in gardenaMain.php). 'ts' und 'zaehler' kamen mit 1.2.8
 * und waren nie retained - eine leere Nachricht auf ihnen loeschte nichts.
 */
function gardena_altlast_status()
{
    return array('ok', 'zeitstempel', 'werte', 'fehler');
}

/**
 * Den Broker fragen, welche der Themen $themen er zurueckbehaelt - in EINER
 * Verbindung, ein SUBSCRIBE mit allen Filtern.
 *
 * Rueckgabe array('lage' => 'ok'|'unbekannt', 'belegt' => array(thema => true)).
 * 'ok': der Broker hat die Anmeldung (CONNACK 0) und JEDEN Filter
 * (SUBACK-Rueckgabe unter 0x80) bestaetigt; was dann nicht unter 'belegt'
 * steht, ist leer. 'unbekannt': er war nicht zu fragen - keine Wurzel, keine
 * general.json, keine Verbindung, Anmeldung abgewiesen, Filter abgelehnt,
 * keine Antwort. "Nicht zu fragen" heisst nie "nichts belegt".
 *
 * Warum ueberhaupt fragen: gesendet wird ueber den UDP-Eingang des Gateways,
 * und dort meldet socket_sendto() auch fuer ein verworfenes Datagramm Erfolg
 * (Regeln/07, "Ein Absender merkt nichts davon", am Geraet belegt). Belegt
 * ist ein Abraeumen erst, wenn der Broker selbst sagt, dass nichts mehr
 * dasteht - und belegt ist ein Thema nur am EMPFANGENEN Paket mit
 * Retain-Merkmal und nicht leerer Nutzlast.
 *
 * MQTT 3.1.1 von Hand, nur CONNECT, SUBSCRIBE (QoS 0) und DISCONNECT, ohne
 * fremde Bibliothek; Bauart bw_mqtt_behalten_liste() (Beschattungswaechter
 * 0.9.21). Die Anmeldung nimmt Brokeruser/Brokerpass aus der general.json
 * (Regeln/07, Abschnitt 2); das Kennwort steht nur im CONNECT-Paket, nie in
 * einem Protokoll und nie auf einer Kommandozeile.
 */
function gardena_mqtt_behalten_liste(array $themen)
{
    // 'werte' (1.2.11): Thema => zurueckbehaltener Wert - damit laesst sich
    // pruefen, ob ein weggefallenes Thema schon auf "-" steht (M1).
    $aus = array('lage' => 'unbekannt', 'belegt' => array(), 'werte' => array());
    $soll = array();
    foreach ($themen as $t) {
        if ((string) $t !== '') { $soll[(string) $t] = true; }
    }
    if (!$soll) {
        $aus['lage'] = 'ok';
        return $aus;
    }
    $home = gardena_lbhome();
    if ($home === '') { return $aus; }
    $d = @json_decode((string) @file_get_contents($home . '/config/system/general.json'), true);
    if (!is_array($d) || !isset($d['Mqtt']) || !is_array($d['Mqtt'])) { return $aus; }
    $m = $d['Mqtt'];
    $hol = function ($k) use ($m) {
        return (isset($m[$k]) && is_scalar($m[$k])) ? (string) $m[$k] : '';
    };
    $host = trim($hol('Brokerhost'));
    if ($host === '' || $host === 'localhost') { $host = '127.0.0.1'; }
    $port = (int) $hol('Brokerport');
    if ($port <= 0 || $port > 65535) { $port = 1883; }
    $benutzer = $hol('Brokeruser');
    $kennwort = $hol('Brokerpass');

    $errno = 0;
    $errstr = '';
    $s = @stream_socket_client('tcp://' . $host . ':' . $port, $errno, $errstr, 2);
    if (!$s) { return $aus; }
    stream_set_timeout($s, 1);

    $zk = function ($t) { return pack('n', strlen($t)) . $t; };
    $laenge = function ($n) {
        $o = '';
        do {
            $b = $n % 128;
            $n = intdiv($n, 128);
            if ($n > 0) { $b |= 128; }
            $o .= chr($b);
        } while ($n > 0);
        return $o;
    };
    /* Genau $n Bytes lesen oder null - bei Zeitablauf und Verbindungsende. */
    $lies = function ($n) use ($s) {
        $d = '';
        /* bis 1.2.22 ohne Frist: ein Broker, der ein Paket ankuendigt und nur tropfenweise liefert, hielt den Leser fest. Schweigt er ganz, greift schon stream_set_timeout(). */
        $lies_bis = microtime(true) + 5.0;
        while (strlen($d) < $n) {
            if (microtime(true) >= $lies_bis) { return null; }
            $t = @fread($s, $n - strlen($d));
            if ($t === false || $t === '') {
                $meta = stream_get_meta_data($s);
                if (!empty($meta['timed_out']) || !empty($meta['eof']) || feof($s)) { return null; }
                continue;
            }
            $d .= $t;
        }
        return $d;
    };
    /* Ein Paket: array(kopfbyte, rumpf) oder null. */
    $paket = function () use ($lies) {
        $k = $lies(1);
        if ($k === null) { return null; }
        $n = 0;
        $mult = 1;
        for ($i = 0; $i < 4; $i++) {
            $b = $lies(1);
            if ($b === null) { return null; }
            $n += (ord($b) & 127) * $mult;
            $mult *= 128;
            if (!(ord($b) & 128)) { break; }
        }
        $r = ($n > 0) ? $lies($n) : '';
        return ($r === null) ? null : array(ord($k), $r);
    };

    $flags = 0x02;                                  // saubere Sitzung
    $nutz = $zk('garueck' . getmypid());
    if ($benutzer !== '') {
        $flags |= 0x80;
        // Ein Kennwort ohne Benutzer laesst MQTT 3.1.1 nicht zu.
        if ($kennwort !== '') { $flags |= 0x40; }
    }
    $kopf = $zk('MQTT') . chr(4) . chr($flags) . pack('n', 10);
    if ($benutzer !== '') {
        $nutz .= $zk($benutzer);
        if ($kennwort !== '') { $nutz .= $zk($kennwort); }
    }
    if (@fwrite($s, chr(0x10) . $laenge(strlen($kopf . $nutz)) . $kopf . $nutz) !== false) {
        $ack = $paket();
        // CONNACK: Art 2, zweites Byte 0 = angenommen. Jede andere Antwort
        // (5 = nicht berechtigt) heisst "nicht zu fragen".
        if ($ack !== null && ($ack[0] >> 4) === 2 && strlen($ack[1]) >= 2 && ord($ack[1][1]) === 0) {
            $sub = pack('n', 1);
            foreach (array_keys($soll) as $t) { $sub .= $zk($t) . chr(0); }
            @fwrite($s, chr(0x82) . $laenge(strlen($sub)) . $sub);
            $bestaetigt = false;
            $abgelehnt = false;
            $ende = microtime(true) + 3.0;
            while (microtime(true) < $ende) {
                $pk = $paket();
                if ($pk === null) { break; }           // Zeitablauf: nichts mehr gekommen
                $art = $pk[0] >> 4;
                if ($art === 9) {
                    /* Je Filter ein Rueckgabebyte hinter der Paketkennung;
                       0x80 heisst abgelehnt - danach schickt der Broker
                       nichts, und das waere sonst "nichts belegt". */
                    $rc = (string) substr($pk[1], 2);
                    if (strlen($rc) !== count($soll)) { $abgelehnt = true; }
                    for ($i = 0; $i < strlen($rc); $i++) {
                        if (ord($rc[$i]) >= 0x80) { $abgelehnt = true; }
                    }
                    if ($abgelehnt) { break; }
                    $bestaetigt = true;
                    // Zurueckbehaltenes kommt unmittelbar nach dem SUBACK.
                    $ende = min($ende, microtime(true) + 1.0);
                } elseif ($art === 3 && strlen($pk[1]) >= 2) {
                    $tl = unpack('n', substr($pk[1], 0, 2));
                    $t = substr($pk[1], 2, $tl[1]);
                    $versatz = 2 + $tl[1] + ((($pk[0] >> 1) & 3) > 0 ? 2 : 0);
                    $wert = (string) substr($pk[1], $versatz);
                    // Am empfangenen Paket: nur mit gesetztem Retain-Merkmal.
                    if (isset($soll[$t]) && ($pk[0] & 1) && $wert !== '') {
                        $aus['belegt'][$t] = true;
                        $aus['werte'][$t] = $wert;
                        if (count($aus['belegt']) === count($soll)) { break; }
                    }
                }
            }
            if ($bestaetigt && !$abgelehnt) {
                $aus['lage'] = 'ok';
            } else {
                $aus['belegt'] = array();
                $aus['werte'] = array();
            }
        }
        @fwrite($s, chr(0xE0) . chr(0));
    }
    fclose($s);
    return $aus;
}

/**
 * Welche der Themen $kandidaten tragen noch einen zurueckbehaltenen Altwert?
 * Rueckgabe: die Themen, die in diesem Vollversand UNMITTELBAR vor ihrem
 * gueltigen Wert mit leerer retain-Nutzlast abgeraeumt werden
 * (gardena_wert_senden(), gardena_lebenszeichen()).
 *
 * Gefragt wird nur nach Themen, die der Broker nicht schon leer gemeldet hat
 * (Merker im Datenordner). Seine Antwort entscheidet:
 *   leer gemeldet    -> in den Merker, nichts abraeumen
 *   belegt gemeldet  -> abraeumen, NICHT in den Merker; der naechste
 *                       Vollversand fragt wieder
 *   nicht zu fragen  -> alle offenen abraeumen, KEIN Merker - dann raeumt
 *                       jeder Vollversand ab (README, Grenze)
 * Der Merker entsteht nur aus der Antwort des Brokers, nie aus dem Senden
 * (Regeln/07, Nachtrag 19.09.2026). Er traegt die Kennung
 * "gardena leer-bestaetigt v1" und die vollen Themen samt Basisthema;
 * retain_stand aus gardena_status.json (1.2.8, 1.2.9) gilt nicht.
 * purge_installation leert den Datenordner bei jedem Update, danach wird
 * einmal nachgefragt.
 */
function gardena_altlast(array $kandidaten)
{
    $kennung = 'gardena leer-bestaetigt v1';
    $datadir = isset($GLOBALS['lbpdatadir']) ? (string) $GLOBALS['lbpdatadir'] : '';
    if ($datadir === '' && defined('LBPDATADIR')) { $datadir = (string) LBPDATADIR; }
    $merker = ($datadir !== '') ? rtrim($datadir, '/') . '/retain_altlast_bestaetigt' : '';
    $bestaetigt = array();
    if ($merker !== '' && is_file($merker)) {
        $zeilen = explode("\n", (string) @file_get_contents($merker));
        if (trim((string) array_shift($zeilen)) === $kennung) {
            foreach ($zeilen as $t) {
                $t = trim($t);
                if ($t !== '') { $bestaetigt[$t] = true; }
            }
        }
    }
    $offen = array();
    foreach ($kandidaten as $t) {
        $t = (string) $t;
        if ($t !== '' && !isset($bestaetigt[$t])) { $offen[$t] = true; }
    }
    if (!$offen) { return array(); }
    $f = gardena_mqtt_behalten_liste(array_keys($offen));
    if ($f['lage'] !== 'ok') {
        /*
         * Nicht zu fragen (1.2.11, M5): hoechstens einmal je Stunde
         * abraeumen, nie vor dem Lebenszeichen ok, und der Merker bleibt offen.
         * Bis 1.2.10 ging in JEDEM Vollversand vor zwoelf Werten - auch vor
         * ok - eine leere Nachricht hinaus; das Gateway reicht sie als leeren
         * Wert an den Miniserver weiter, und ein Baustein, der auf ok=0
         * alarmiert, konnte flackern (in WSL gemessen, mqtt Befund 5).
         */
        gardena_log_gebremst('altlast_unbekannt', 'INF', 'MQTT: der Broker liess sich nicht befragen '
            . '(Brokerhost, Brokerport und Zugangsdaten in general.json) - fruehere Altwerte gehen '
            . 'hoechstens einmal je Stunde mit leerer Nutzlast unmittelbar vor dem gueltigen Wert '
            . 'hinaus, das Lebenszeichen ok nie. Siehe README.', 86400);
        if ($merker === '') { return array(); }
        $stempel = $merker . '.unbekannt_am';
        clearstatcache(true, $stempel);
        if (is_file($stempel) && (time() - (int) @filemtime($stempel)) < 3600) { return array(); }
        if (!is_dir($datadir)) { @mkdir($datadir, 0775, true); }
        if (!@touch($stempel)) { return array(); }
        $raus = array();
        foreach (array_keys($offen) as $t) {
            if (substr($t, -strlen('/Plugin/STATUS/ok')) === '/Plugin/STATUS/ok') { continue; }
            $raus[] = $t;
        }
        return $raus;
    }
    $neu = $bestaetigt;
    foreach (array_keys($offen) as $t) {
        if (!isset($f['belegt'][$t])) { $neu[$t] = true; }
    }
    if ($merker !== '' && count($neu) > count($bestaetigt)) {
        ksort($neu);
        if (!is_dir($datadir)) { @mkdir($datadir, 0775, true); }
        @file_put_contents($merker, $kennung . "\n" . implode("\n", array_keys($neu)) . "\n");
    }
    if ($f['belegt']) {
        $b = array_keys($f['belegt']);
        gardena_log('INF', 'MQTT: ' . count($b) . ' zurueckbehaltene Altwerte im Broker ('
            . implode(', ', array_slice($b, 0, 5)) . (count($b) > 5 ? ', ...' : '')
            . ') - sie gehen mit leerer Nutzlast unmittelbar vor dem gueltigen Wert hinaus; '
            . 'der naechste Vollversand fragt wieder nach.');
    }
    return array_keys($f['belegt']);
}

/**
 * Alle Themen, die diese Linie je zurueckbehalten haben kann (1.2.11, M3):
 * die Geraetethemen aus dem Zustand ('themen'; bis 1.2.7 ging jeder Wert
 * retained hinaus), die weggefallenen ('weg_offen'), die Merkerliste
 * 'retained_themen' ueber alle Praefixe und die vier alten Themen des
 * Lebenszeichens unter dem geltenden Praefix.
 */
function gardena_mqtt_eigene_themen($st, $basis)
{
    $alle = array();
    foreach ((array) $st['themen'] as $t) {
        $t = (string) $t;
        if (strpos($t, '|') !== false) {          // Stand aus 1.2.5
            $tp = explode('|', $t, 3);
            if (count($tp) !== 3) { continue; }
            $t = gardena_wert_thema($basis, $tp[0], $tp[1], $tp[2]);
        }
        if ($t !== '') { $alle[$t] = true; }
    }
    foreach (array_keys((array) $st['weg_offen']) as $t) {
        if ((string) $t !== '') { $alle[(string) $t] = true; }
    }
    foreach ((array) $st['retained_themen'] as $t) {
        if ((string) $t !== '') { $alle[(string) $t] = true; }
    }
    foreach (gardena_altlast_status() as $sn) {
        $alle[gardena_wert_thema($basis, 'Plugin', 'STATUS', $sn)] = true;
    }
    return array_keys($alle);
}

/**
 * Die Themen $themen im Broker leeren (leere retain-Nutzlast) und nachlesen -
 * der gemeinsame Kern fuer die Deinstallation (gardena_mqtt_leeren) und das
 * Abschalten (gardena_mqtt_abschalten, 1.2.11 M4). Bauart bw_mqtt_leeren()
 * (Beschattungswaechter 0.9.21).
 *
 * VOR der ersten Runde und nach jeder wird der Broker gefragt; hinaus geht nur,
 * was dort noch steht, hoechstens $runden Runden. Ist er nicht zu fragen,
 * gehen alle in jeder Runde hinaus - der Eingang verwirft unter Last
 * Datagramme (Regeln/07).
 *
 * Rueckgabe: array('lage' => 'leer'|'offen'|'unbekannt'|'kein_port',
 *   'vorher_leer' => der Broker meldete schon vor der ersten Runde nichts,
 *   'n', 'zu_leeren', 'offen', 'datagramme', 'runden')
 */
function gardena_mqtt_abraeumen(array $themen, $runden = 3, $pause_us = 1000000)
{
    $alle = array();
    foreach ($themen as $t) {
        if ((string) $t !== '') { $alle[(string) $t] = true; }
    }
    $alle = array_keys($alle);
    $aus = array('lage' => 'leer', 'vorher_leer' => false, 'n' => count($alle), 'zu_leeren' => 0,
                 'offen' => array(), 'datagramme' => 0, 'runden' => 0);
    if (!gardena_mqtt_udpport()) {
        $aus['lage'] = 'kein_port';
        return $aus;
    }
    $f = gardena_mqtt_behalten_liste($alle);
    $nachgelesen = ($f['lage'] === 'ok');
    $offen = $nachgelesen ? array_keys($f['belegt']) : $alle;
    if ($nachgelesen && !$offen) {
        $aus['vorher_leer'] = true;
        return $aus;
    }
    $aus['zu_leeren'] = count($offen);
    for ($r = 1; $r <= max(1, (int) $runden) && $offen; $r++) {
        if ($r > 1) { usleep((int) $pause_us); }
        $aus['runden'] = $r;
        foreach ($offen as $t) {
            if (gardena_mqtt_loeschen($t)) { $aus['datagramme']++; }
        }
        usleep(300000);     // dem Gateway Zeit bis zum Broker lassen
        $f = gardena_mqtt_behalten_liste($offen);
        if ($f['lage'] === 'ok') {
            $nachgelesen = true;
            $offen = array_keys($f['belegt']);
        } else {
            $nachgelesen = false;
        }
    }
    $aus['offen'] = $offen;
    $aus['lage'] = !$nachgelesen ? 'unbekannt' : ($offen ? 'offen' : 'leer');
    return $aus;
}

/**
 * Die zurueckbehaltenen Themen der Linie leeren - fuer uninstall/uninstall
 * (gardenaMain.php --mqtt-leeren). Ins Protokoll kommen hoechstens
 * Sendefehler; was geschah, steht in der Ausgabe fuer den Installer.
 *
 * Welche Themen: gardena_mqtt_eigene_themen() - seit 1.2.11 auch jedes
 * Thema, das je retained hinausging, ueber alle Praefixe (M3). Bis 1.2.10
 * zaehlte nur 'themen', und das schrieb auch ein Lauf mit MQTT aus fort - nach
 * einem Praefixwechsel bei ausgeschaltetem MQTT meldete die Deinstallation
 * "keines der 31 Themen steht zurueckbehalten", waehrend 19 im Broker standen
 * (in WSL gemessen, mqtt Befund 3, Fall U2).
 *
 * <OK> steht nur nach der Bestaetigung des Brokers. Rueckgabe 0 geleert oder
 * nicht nachpruefbar, 1 es steht noch etwas, 2 nicht moeglich.
 */
function gardena_mqtt_leeren($cfgdir, $runden = 3, $pause_us = 1000000)
{
    $g = gardena_cfg_read(rtrim((string) $cfgdir, '/') . '/gardena.cfg');
    $basis = !empty($g['MQTT_TOPIC']) ? rtrim($g['MQTT_TOPIC'], '/') : 'gardena';
    $port = gardena_mqtt_udpport();
    if (!$port) {
        echo '<INFO> MQTT: kein UDP-Eingangsport des Gateways bekannt - zurueckbehaltene Themen '
           . 'unter ' . gardena_mqtt_thema($basis) . '/ wurden nicht geleert.' . "\n";
        return 2;
    }
    $st = gardena_status_lesen($cfgdir);
    $a = gardena_mqtt_abraeumen(gardena_mqtt_eigene_themen($st, $basis), $runden, $pause_us);
    $n = $a['n'];
    if ($a['vorher_leer']) {
        echo '<OK> MQTT: der Broker bestaetigt: keines der ' . $n . ' Themen der Linie steht '
           . 'zurueckbehalten - nichts zu leeren.' . "\n";
        return 0;
    }
    echo '<INFO> MQTT: ' . $a['zu_leeren'] . ' von ' . $n . ' Themen mit leerer Nutzlast an den '
       . 'UDP-Eingang ' . (int) $port . ' des Gateways gesendet (' . $a['runden'] . ' Runde(n), '
       . $a['datagramme'] . ' Datagramme).' . "\n";
    if ($a['lage'] === 'leer') {
        echo '<OK> MQTT: der Broker bestaetigt: keines der ' . $n . ' Themen steht mehr '
           . 'zurueckbehalten.' . "\n";
        return 0;
    }
    if ($a['lage'] === 'offen') {
        $offen = $a['offen'];
        echo '<WARNING> MQTT: ' . count($offen) . ' Themen stehen noch zurueckbehalten im Broker ('
           . implode(', ', array_slice($offen, 0, 5)) . (count($offen) > 5 ? ', ...' : '')
           . '). Von Hand: mosquitto_pub -r -n -t <thema> (mit den Broker-Zugangsdaten).' . "\n";
        return 1;
    }
    echo '<INFO> MQTT: der Broker liess sich nicht befragen - nicht nachgelesen. Der UDP-Eingang '
       . 'verwirft unter Last Datagramme; was stehen bleibt, laesst sich mit '
       . 'mosquitto_pub -r -n -t <thema> von Hand loeschen.' . "\n";
    return 0;
}

/**
 * Abschalten raeumt ab (1.2.11, M4).
 *
 * Steht MQTT auf aus oder das Plugin auf "Plugin aktiv: Nein", raeumt der
 * naechste Lauf die zurueckbehaltenen Themen der Linie im Broker ab und liest
 * nach. Vorher geht noch einmal das Lebenszeichen ok=0 hinaus (fluechtig), damit
 * ein Baustein in Loxone den Stillstand sieht. Bis 1.2.10 blieben die Zustaende
 * eines abgeschalteten Plugins unbegrenzt retained stehen, und das letzte ok
 * blieb im Eingang auf 1 (in WSL gemessen, mqtt Befund 4, Fall A).
 *
 * Bestaetigt der Broker, gilt es als erledigt. Ist er nicht zu fragen,
 * hoechstens einmal je Stunde und hoechstens dreimal; danach wird es nicht
 * weiter verfolgt, und das Protokoll sagt es.
 */
function gardena_mqtt_abschalten($cfgdir, $g)
{
    $st = gardena_status_lesen($cfgdir);
    if (!empty($st['mqtt_aus_geleert'])) { return; }
    if (!$st['themen'] && !$st['retained_themen'] && !$st['weg_offen']) {
        // Nie etwas gesendet (frische Anlage, MQTT nie an): nichts abzuraeumen.
        gardena_status_schreiben($cfgdir, array('mqtt_aus_geleert' => 1));
        return;
    }
    if (!gardena_mqtt_udpport()) { return; }
    if (!empty($st['mqtt_aus_am']) && (time() - (int) $st['mqtt_aus_am']) < 3600) { return; }
    $basis = !empty($g['MQTT_TOPIC']) ? rtrim($g['MQTT_TOPIC'], '/') : 'gardena';
    if (empty($st['mqtt_aus_versuche'])) {
        mqttPublish(gardena_wert_thema($basis, 'Plugin', 'STATUS', 'ok'), 0, false);
    }
    $a = gardena_mqtt_abraeumen(gardena_mqtt_eigene_themen($st, $basis), 3, 1000000);
    $versuche = (int) $st['mqtt_aus_versuche'] + 1;
    if ($a['lage'] === 'leer') {
        gardena_status_schreiben($cfgdir, array('mqtt_aus_geleert' => 1, 'mqtt_aus_versuche' => 0,
            'mqtt_aus_am' => 0, 'retained_themen' => array(), 'weg_offen' => array(), 'themen' => array()));
        gardena_log('INF', 'MQTT abgeschaltet: ' . ($a['vorher_leer'] ? 'nichts stand zurueckbehalten.'
            : ($a['zu_leeren'] . ' zurueckbehaltene Themen geleert - der Broker bestaetigt es.')));
        return;
    }
    if ($a['lage'] === 'unbekannt' && $versuche >= 3) {
        // Die Listen bleiben: die Deinstallation versucht es noch einmal.
        gardena_status_schreiben($cfgdir, array('mqtt_aus_geleert' => 1, 'mqtt_aus_versuche' => $versuche,
            'mqtt_aus_am' => time()));
        gardena_log('ERR', 'MQTT abgeschaltet: ' . $a['n'] . ' Themen dreimal mit leerer Nutzlast gesendet, '
            . 'der Broker war nicht zu fragen - nicht nachgelesen, es wird nicht weiter verfolgt. '
            . 'Von Hand: mosquitto_pub -r -n -t <thema>.');
        return;
    }
    gardena_status_schreiben($cfgdir, array('mqtt_aus_versuche' => $versuche, 'mqtt_aus_am' => time()));
    gardena_log('INF', 'MQTT abgeschaltet: ' . ($a['lage'] === 'offen'
        ? (count($a['offen']) . ' Themen stehen noch zurueckbehalten - naechster Versuch in einer Stunde.')
        : ($a['zu_leeren'] . ' Themen mit leerer Nutzlast gesendet, der Broker war nicht zu fragen '
           . '(Versuch ' . $versuche . ' von 3).')));
}

/**
 * Retain je Thema - die EINE Tabelle, aus der Dienst und Oberflaeche lesen.
 *
 * Hausstandard (03.09.2026): Zustaende retained, Messwerte mit Zeitbezug
 * nicht, das Lebenszeichen nie. Bis 1.2.7 ging JEDER Geraetewert retained
 * hinaus - auch Bodentemperatur und Funkpegel. Nach einem Ausfall des
 * Plugins lieferte der Broker einem neu verbindenden Miniserver diese Werte
 * als frisch.
 *
 * Entschieden wird je ATTRIBUT (der Name ist ueber alle Dienste eindeutig in
 * seiner Bedeutung). Was nicht in der Liste steht, geht fluechtig hinaus.
 *
 *   retained      activity, state, lastErrorCode, batteryState, rfLinkState,
 *                 operatingHours (ein Zaehlerstand ist ein Zustand), name,
 *                 serial, modelType; seit 1.2.19 die Zahlenfelder online,
 *                 maeht, station, offen, an, stoerung
 *   nicht         batteryLevel, rfLinkLevel, soilHumidity, soilTemperature,
 *                 ambientTemperature, lightIntensity - Messwerte, die die
 *                 Wolke laufend nachliefert; der volle Satz geht ohnehin
 *                 spaetestens alle 30 Minuten hinaus
 *   nie           alles unter Plugin/STATUS (das Lebenszeichen)
 */
function gardena_retain_zustaende()
{
    /* Seit 1.2.19 (Welle Bild 20, E4) dazu die abgeleiteten Zahlenfelder -
     * Zustaende wie die Texte, aus denen sie gebildet werden. */
    return array_merge(array('activity', 'state', 'lastErrorCode', 'batteryState', 'rfLinkState',
                             'operatingHours', 'name', 'serial', 'modelType'), gardena_zahlen_felder());
}

function gardena_retain($geraet, $dienst, $attribut)
{
    if ((string) $geraet === 'Plugin' && (string) $dienst === 'STATUS') { return false; }
    return in_array((string) $attribut, gardena_retain_zustaende(), true);
}

/* ==================================================================
 * Thema und Eingangsname - EINE Quelle fuer Sender und Vorlage
 *
 * Bis 1.1.9 wurden beide getrennt gebaut, und sie liefen auseinander:
 *
 *   gesendet  (mqttPublish -> gardena_mqtt_thema)
 *       jedes Zeichen ausserhalb A-Za-z0-9_/- wird zu '_'
 *   Vorlage   (webfrontend/htmlauth/index.php)
 *       nur str_replace('/', '_', ...) auf den ROHEN Geraetenamen
 *
 * Gemessen unter PHP 7.4.33 und 8.4.24:
 *
 *   Geraet "Maehroboter"           -> Thema  gardena/Maehroboter/...
 *                                     Vorlage gardena_Maehroboter_...   gleich
 *   Geraet "Maehroboter Vorgarten" -> Thema  gardena/Maehroboter_Vorgarten/...
 *                                     Vorlage gardena_Maehroboter Vorgarten_...
 *   Geraet mit Umlaut              -> im Thema ZWEI Unterstriche (das Muster
 *                                     arbeitet byteweise), in der Vorlage der
 *                                     Umlaut selbst
 *
 * Nur ein Name aus reinen ASCII-Buchstaben, Ziffern und Bindestrich traf.
 * Bei jedem anderen legte die Vorlage Eingaenge an, die NIE einen Wert
 * bekommen und auf DefVal="0" stehenbleiben - in Loxone sieht das aus wie
 * "Akku 0 %". Das Gateway reichte die Werte unter den wirklichen Namen
 * weiter und ordnet nur ueber den Namen zu - an diesen Eingaengen kamen sie
 * nie an. Der Anwender sucht den Fehler dann in Loxone Config.
 *
 * Seit 1.2.0 bauen beide Seiten ueber diese zwei Funktionen. Der Aufruf von
 * gardena_mqtt_thema() in mqttPublish() bleibt stehen und schadet nicht: das
 * Ergebnis besteht nur noch aus erlaubten Zeichen, ein zweiter Durchlauf
 * aendert daran nichts.
 *
 * Die Umschreibung SELBST wurde bewusst NICHT angefasst. Ein Umlaut ergibt
 * weiterhin zwei Unterstriche. Das ist unschoen, aber jede Aenderung daran
 * benennt auf einer bestehenden Anlage saemtliche Themen um - die vorhandenen
 * virtuellen Eingaenge in Loxone und die retained-Werte im Broker haengen
 * daran. Das waere ein bewusster Schnitt mit Umstiegshinweis, keine
 * Fehlerbehebung.
 * ================================================================== */

/**
 * Die UDP-Zeile eines einzelnen Wertes - an genau EINER Stelle.
 *
 * Bis 1.2.5 baute der Sender sie hier und die Loxone-Vorlage ein zweites Mal
 * selbst zusammen. Der Sender liess dabei Umbrueche, Tabulatoren und
 * Mehrfachleerzeichen zusammenfallen, die Vorlage nicht: bei einem
 * Geraetenamen mit zwei Leerzeichen schrieb die Vorlage einen Suchtext, den
 * die gesendete Zeile nie enthielt. Der virtuelle Eingang blieb dann auf
 * DefVal="0" stehen - in Loxone sieht das aus wie ein gemessener Wert.
 * Das ist derselbe Fehler, der auf dem MQTT-Weg in 1.2.0 behoben wurde.
 *
 * $wert === null liefert die Zeile fuer die VORLAGE: dort steht statt des
 * Wertes der Loxone-Platzhalter.
 */
function gardena_udp_zeile($dienst, $geraet, $attribut, $wert = null)
{
    $ende = ($wert === null) ? '\\v' : (string) $wert;
    return gardena_mqtt_nutzlast($dienst . '.' . $geraet . '.' . $attribut . ':' . $ende);
}

/**
 * Maskieren fuer die Ausgabe. Gehoert in die Bibliothek, nicht in die
 * index.php: sonst kann keine Bibliotheksfunktion sie benutzen, und ein
 * Pruefstand, der nur die Bibliothek laedt, stirbt an "undefined function".
 * function_exists davor, damit eine aeltere index.php mit eigener Fassung
 * weiterlaeuft.
 */
if (!function_exists('gardena_e')) {
    function gardena_e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
}

/** Das MQTT-Thema eines einzelnen Wertes. */
function gardena_wert_thema($basis, $geraet, $dienst, $attribut)
{
    return gardena_mqtt_thema($basis . '/' . $geraet . '/' . $dienst . '/' . $attribut);
}

/**
 * Der Name, unter dem das MQTT-Gateway den Wert dieses Themas an den
 * Miniserver gibt: das Thema mit '/' als '_'. Das Gateway ordnet nur ueber
 * diesen Namen zu; angelegt wird der Virtuelle Eingang in Loxone Config mit
 * genau diesem Titel (Regeln/07). Genau dieser Name gehoert in die
 * Loxone-Vorlage.
 */
function gardena_wert_eingang($basis, $geraet, $dienst, $attribut)
{
    return str_replace('/', '_', gardena_wert_thema($basis, $geraet, $dienst, $attribut));
}

/**
 * Wird der Name eines Geraetes fuer das Thema umgeschrieben?
 * Fuer die Anzeige in der Oberflaeche - der Anwender soll sehen, unter
 * welchem Namen sein Geraet beim Miniserver ankommt.
 */
function gardena_name_umgeschrieben($geraet)
{
    return gardena_mqtt_thema($geraet) !== (string) $geraet;
}

/* ==================================================================
 * Senden und zaehlen
 * ================================================================== */

/**
 * Fehlt der Wert - im Unterschied zu "ist 0"?
 *
 * Die Antwort der Wolke enthaelt Attribute, deren 'value' null ist. Bis
 * 1.2.0 gingen die als leere Zeichenkette hinaus:
 *
 *     MOWER.Rasen.batteryLevel:
 *
 * Die Zeile endet auf den Doppelpunkt, und ein virtueller Eingang mit
 * Befehlserkennung liest daraus 0. In Loxone sieht ein fehlender Wert damit
 * aus wie ein gemessener Ladestand von 0 % - die stille Falschaussage, die
 * unter allen Fehlerarten am teuersten ist. Ueber MQTT ging zusaetzlich eine
 * leere retained-Nutzlast hinaus.
 *
 * Ein Wert, den es nicht gibt, wird deshalb ueber UDP NICHT gesendet (ueber
 * MQTT geht seit 1.2.11 ein "-" hinaus, gardena_wert_senden(), M1). Der virtuelle
 * Eingang behaelt dann seinen letzten Wert - dass er alt ist, beantwortet
 * das Lebenszeichen (STATUS.Plugin.zeitstempel), nicht eine erfundene Null.
 * Gezaehlt werden die uebersprungenen Werte trotzdem: sie stehen im Zustand
 * und in der Selbstpruefung, damit ein dauerhaft leeres Attribut auffaellt,
 * statt sich zu verstecken.
 *
 * '' und 0 sind KEINE fehlenden Werte - die hat die Wolke so geschickt.
 *
 * Seit 1.2.21 (Gruppe 5 / MQTT, Entwurf ga E4/E5) geht fuer einen fehlenden ZAHLENwert auf BEIDEN Wegen
 * der Fehlwert hinaus (gardena_fehlwert(): -1, -999 bzw. 0 bei den Zahlenfeldern); der Absatz oben
 * beschreibt den Stand bis 1.2.20. Texte und unbekannte Attribute behalten ihn.
 */
function gardena_wert_fehlt($wert)
{
    if ($wert === null) { return true; }
    // Ein Feld, das sich nicht in JSON fassen laesst (ungueltiges UTF-8 aus
    // einer fremden Wolke ist keine ferne Moeglichkeit), ergaebe ebenfalls
    // eine leere Nutzlast.
    if (is_array($wert) && json_encode($wert) === false) { return true; }
    return false;
}

/** Einen Wert der fremden Wolke in etwas Sendbares verwandeln. */
function gardena_wert_flach($wert)
{
    if (is_bool($wert)) { return $wert ? 1 : 0; }
    if (is_array($wert)) {
        $js = json_encode($wert);
        return ($js === false) ? '' : $js;
    }
    return $wert;
}

/**
 * Einen Wert auf beiden Wegen hinausgeben - und den Erfolg ZAEHLEN.
 *
 * Bis 1.1.9 wurden die Rueckgaben von sendUDP() und mqttPublish() verworfen
 * und ein Zaehler unbedingt hochgezaehlt; der Lauf endete danach mit
 * LOGOK('<n> Werte versendet.'). War das MQTT-Gateway im LoxBerry nicht
 * eingerichtet, stieg mqttPublish() sofort aus - und das Protokoll meldete
 * trotzdem Erfolg. Eine Meldung, die den Anwender beruhigt, waehrend nichts
 * ankommt, ist schlimmer als gar keine.
 *
 * Rueckgabe: array(versucht, gescheitert)
 */
function gardena_wert_senden($basis, $geraet, $dienst, $attribut, $wert,
                             $udp_ziel, $udp_port, $mqtt_ein, $retain = null,
                             $vorher_leeren = false)
{
    // Keine Angabe: die Tabelle entscheidet (gardena_retain), nicht der Aufruf.
    if ($retain === null) { $retain = gardena_retain($geraet, $dienst, $attribut); }
    /*
     * Ein Wert, den die Wolke nicht liefert (null, oder ein Feld, das sich
     * nicht in JSON fassen laesst), geht seit 1.2.11 (M1, Entscheidung 5/8)
     * ueber MQTT als "-" hinaus - retained bei Zustaenden, fluechtig bei
     * Messwerten. Bis 1.2.10 ging er gar nicht hinaus, und im Broker blieb
     * der alte Zustand stehen (mqtt Befund 1, Fall N1). Ueber UDP geht weiter
     * nichts: ein Virtueller Eingang mit Befehlserkennung laese aus einer
     * Zeile ohne Zahl eine 0.
     */
    /*
     * Seit 1.2.21 (Gruppe 5 / MQTT, Entwurf ga 2.3, E4/E5; ENTSCHEIDUNGEN Gruppe 5 Punkt 3): ein fehlender
     * Zahlenwert geht als Fehlwert hinaus - -1 (vorzeichenlos), -999 (Boden- und Lufttemperatur), 0 (die
     * Zahlenfelder online, maeht, station, offen, an, stoerung) -, ueber MQTT UND ueber UDP. "-" las ein
     * Analogeingang als 0 ("Akku 0 %"), und ueber UDP ging gar nichts. Texte und unbekannte Attribute
     * behalten "-" ueber MQTT und gehen ueber UDP weiter nicht hinaus (eine Zeile ohne Zahl laese 0).
     */
    $fehlt = gardena_wert_fehlt($wert);
    $wert = $fehlt ? gardena_fehlwert($attribut) : gardena_wert_flach($wert);
    $versucht = 0;
    $fehl = 0;
    if ((string) $udp_ziel !== '' && !($fehlt && !is_int($wert))) {
        $versucht++;
        // Umbrueche raus: Loxone wertet den UDP-Eingang zeilenweise aus. Der
        // Geraetename kommt aus der Gardena-App, der Wert aus einer fremden
        // Wolke - beides ist ungeprueft.
        $zeile = gardena_udp_zeile($dienst, $geraet, $attribut, $wert);
        gardena_log('DEB', 'UDP: ' . $zeile);
        if (!sendUDP($zeile, $udp_ziel, $udp_port)) { $fehl++; }
    }
    if ($mqtt_ein) {
        $versucht++;
        // Ein Altwert, den der Broker noch haelt, geht UNMITTELBAR vor dem
        // gueltigen Wert mit leerer retain-Nutzlast hinaus. Das Gateway reicht
        // die leere Nachricht als leeren Wert an den Miniserver weiter
        // (gardena_mqtt_loeschen()); der Wert dahinter ersetzt ihn. Welche
        // Themen: gardena_altlast().
        if ($vorher_leeren) {
            gardena_mqtt_loeschen(gardena_wert_thema($basis, $geraet, $dienst, $attribut));
        }
        if (!mqttPublish(gardena_wert_thema($basis, $geraet, $dienst, $attribut), $wert, $retain)) {
            $fehl++;
        }
    }
    return array($versucht, $fehl);
}

/* ==================================================================
 * Lebenszeichen und Zustand
 *
 * Bis 1.1.9 veroeffentlichte das Plugin ausschliesslich Geraetewerte.
 * Scheiterte die Anmeldung oder antwortete die Wolke nicht, endete der Lauf
 * mit exit(1) und schickte GAR NICHTS. Die virtuellen Eingaenge behielten
 * ihren letzten Wert, in der App sah alles normal aus - der Maeher konnte
 * tagelang stehen, ohne dass es jemandem auffiel.
 *
 * Seit 1.2.0 geht am Ende JEDES Laufs ein Lebenszeichen hinaus, auch nach
 * einem Abbruch. Vier Werte, auf demselben Weg wie die Geraetewerte:
 *
 *   UDP   STATUS.Plugin.ok:1
 *   MQTT  <Basis>/Plugin/STATUS/ok
 *
 *   ok           1 = der Lauf ist vollstaendig durchgelaufen und alle Werte
 *                    sind abgeschickt; 0 = Abbruch oder gescheiterte Sendeversuche
 *   zeitstempel  Loxone-Zeit des letzten ERFOLGREICHEN Laufs (Sekunden seit
 *                dem 01.01.2009; 0 = noch nie erfolgreich)
 *   werte        Zahl der abgeschickten Werte des letzten Laufs
 *   fehler       Klartext der letzten Fehlermeldung, sonst '-'
 *
 * Seit 1.2.8 zwei Themen DANEBEN (die vier bestehenden behalten ihre
 * Bedeutung, an ihnen haengen eingerichtete Anlagen):
 *
 *   ts           Unix-Zeit DIESES Durchgangs - wandert bei jedem Cron-Lauf,
 *                auch wenn der Abruf wegen des Takts oder einer
 *                Abrufsperre entfaellt
 *   zaehler      laeuft 0 ... 999 um (Unix-Minuten modulo 1000; aendert
 *                sich bei jedem Cron-Lauf, braucht keinen Merker)
 *
 * Warum: 'zeitstempel' aendert sich nur bei ERFOLG. Ein Dienst, der laeuft,
 * aber nicht abrufen darf (HTTP 429), war von einem toten nicht zu
 * unterscheiden. Hausstandard seit 26.08.2026 (Regeln/07): ts geht bei jedem
 * Cron-Durchgang hinaus.
 *
 * In Loxone genuegt damit ein Vergleich auf 'ok' und das Alter des
 * Zeitstempels, um Stille von Normalbetrieb zu unterscheiden. Die Schwelle
 * gehoert deutlich ueber den Abholtakt gelegt, damit ein einzelner
 * verpasster Durchlauf keine Meldung ausloest.
 * ================================================================== */

/** Unix-Zeit in Loxone-Zeit (Sekunden seit 01.01.2009). */
function gardena_loxzeit($unix)
{
    $unix = (int) $unix;
    return ($unix > 1230768000) ? ($unix - 1230768000) : 0;
}

function gardena_status_datei($cfgdir)
{
    return rtrim((string) $cfgdir, '/') . '/gardena_status.json';
}

/** Wo der Zustand jetzt steht: im Konfigurationsordner oder, solange der sich nicht beschreiben laesst, im Ersatz. */
function gardena_status_ort($cfgdir)
{
    $f = gardena_status_datei($cfgdir);
    $ersatz = function_exists('meld_merker_ersatz') ? meld_merker_ersatz($f) : $f;
    return is_file($ersatz) ? $ersatz : $f;
}

function gardena_status_lesen($cfgdir)
{
    // is_file() davor: ohne den Test meldet ein gesetzter Fehlerbehandler
    // (Pruefstand, LoxBerry mit eigenem Handler) eine Warnung fuer einen
    // Pfad, der beim ersten Lauf zu Recht fehlt. Das '@' haelt ihn nicht auf.
    $sd = gardena_status_ort($cfgdir);
    $d = is_file($sd) ? json_decode((string) @file_get_contents($sd), true) : null;
    if (!is_array($d)) { $d = array(); }
    $d += array('ok' => 0, 'letzter_erfolg' => 0, 'letzter_lauf' => 0,
                'werte' => 0, 'verloren' => 0, 'ohne_inhalt' => 0, 'fehler' => '',
                // ab 1.2.0
                'signatur' => '', 'letzte_volle_meldung' => 0, 'sperre_bis' => 0,
                'themen' => array(), 'locations' => array(), 'locations_stand' => 0,
                // 1.2.8 und 1.2.9: 2 = das Abraeumen war GESENDET. Wird nicht
                // mehr ausgewertet - ein Merker auf den Sendeerfolg ueber UDP
                // beweist nichts (Regeln/07); siehe gardena_altlast().
                'retain_stand' => 0,
                // Thema => Laeufe ohne Rueckfrage: weggefallene Themen, deren
                // Loeschung der Broker noch nicht bestaetigt hat (gardenaMain.php).
                'weg_offen' => array(),
                // ab 1.2.11 (M3, M4): jedes Thema, das je retained hinausging
                // (auch als "-"), bis der Broker es leer meldet - fuer das
                // Abraeumen beim Abschalten und bei der Deinstallation, ueber
                // alle Praefixe hinweg.
                'retained_themen' => array(),
                // 1 = nach dem Abschalten (MQTT aus oder Plugin aus) abgeraeumt
                'mqtt_aus_geleert' => 0,
                // Versuche ohne Rueckfrage beim Broker und der Zeitpunkt des letzten
                'mqtt_aus_versuche' => 0, 'mqtt_aus_am' => 0,
                // 1 = angemeldet, aber das Konto hat keine Geraete
                'konto_leer' => 0);
    return $d;
}

/**
 * Den Zustand fortschreiben. $neu ersetzt nur die uebergebenen Schluessel -
 * 'letzter_erfolg' ueberlebt damit einen gescheiterten Lauf.
 */
function gardena_status_schreiben($cfgdir, $neu, $lauf_beginn = 0)
{
    /*
     * Lesen, aendern, schreiben unter EINER Sperre (1.2.11, C5).
     *
     * Bis 1.2.10 las jeder Schreiber den Stand, aenderte ihn und schrieb ihn
     * zurueck - ohne Sperre. Bekam ein Befehl WAEHREND eines Abrufs HTTP 429,
     * vermerkte der Endpunkt sperre_bis; der Abruf schrieb danach seinen Stand
     * mit sperre_bis = 0 darueber, und der naechste Lauf klopfte sofort wieder
     * an (in WSL gemessen, Durchgang 29.09.2026, code Befund 5).
     *
     * $lauf_beginn: eine Abrufsperre, die erst NACH dem Beginn des Laufs
     * vermerkt wurde (sperre_bis liegt dahinter), hebt dieser Lauf nicht auf.
     * Eine Sperre von vorher kann es nicht geben - mit ihr bricht der Lauf ab.
     *
     * Rechte 0600 (C8, Regeln/05): Konfiguration, Zweitschrift und Zustand.
     */
    $sperre = @fopen(gardena_status_datei($cfgdir) . '.lock', 'c');
    if ($sperre !== false && !flock($sperre, LOCK_EX)) { fclose($sperre); $sperre = false; }
    if ($sperre === false) {
        gardena_log_gebremst('status_sperre', 'ERR', 'Die Sperre des Zustands ('
            . gardena_status_datei($cfgdir) . '.lock) liess sich nicht nehmen - geschrieben wird ohne sie.');
    }
    $d = gardena_status_lesen($cfgdir);
    foreach ($neu as $k => $v) {
        if ($k === 'sperre_bis' && (int) $v === 0 && (int) $lauf_beginn > 0
            && (int) $d['sperre_bis'] > (int) $lauf_beginn) {
            continue;
        }
        $d[$k] = $v;
    }
    $f = gardena_status_datei($cfgdir);
    $js = json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $wo = $js !== false && function_exists('meld_merker_schreiben') ? meld_merker_schreiben($f, $js, 0600) : '';
    if ($wo === 'ersatz') {
        gardena_log_gebremst('status_ersatz', 'ERR', basename($f) . ' laesst sich nicht schreiben - gefuehrt wird so lange '
            . meld_merker_ersatz($f) . '. Speicherkarte und Rechte pruefen.');
    }
    $ok = $wo !== '' || gardena_json_write($f, $d, 0600);
    if ($sperre !== false) { flock($sperre, LOCK_UN); fclose($sperre); }
    return $ok;
}

/**
 * Das Lebenszeichen hinausgeben.
 * $altlast: Thema => true fuer die Themen, deren Altwert im Broker unmittelbar
 * vor dem gueltigen Wert abgeraeumt wird (gardena_altlast()).
 * Rueckgabe: array(versucht, gescheitert) - wie gardena_wert_senden().
 */
function gardena_lebenszeichen($basis, $status, $udp_ziel, $udp_port, $mqtt_ein, $altlast = array())
{
    $werte = array(
        'ok' => !empty($status['ok']) ? 1 : 0,
        'zeitstempel' => gardena_loxzeit(isset($status['letzter_erfolg']) ? $status['letzter_erfolg'] : 0),
        'werte' => isset($status['werte']) ? (int) $status['werte'] : 0,
        // Kein Fehler ergibt '-', nicht die leere Zeichenkette: eine UDP-Zeile,
        // die auf den Doppelpunkt endet, liest ein virtueller Eingang mit
        // Befehlserkennung als 0 - und 0 ist hier schon der Wert von 'ok'.
        // Ein sichtbares Zeichen laesst sich von beidem unterscheiden.
        // Der Strich gehoert NACH das Saeubern (Regeln/07, Sprachsteuerung
        // 0.11.5): ein Fehlertext aus blossem Leerraum waere sonst erst im
        // Sender leer geworden und als leere Nutzlast hinausgegangen.
        'fehler' => gardena_mqtt_nutzlast(isset($status['fehler']) ? $status['fehler'] : '') !== ''
            ? gardena_mqtt_nutzlast($status['fehler']) : '-',
        'ts' => time(),
        'zaehler' => (int) floor(time() / 60) % 1000,
    );
    $versucht = 0;
    $fehl = 0;
    foreach ($werte as $name => $wert) {
        // Das Lebenszeichen geht NICHT retained hinaus (Hausstandard) - die
        // Tabelle gardena_retain() sagt es fuer Plugin/STATUS, nicht der
        // Aufruf. Retained zeigte es nach dem Abschalten des LoxBerry weiter
        // "lebt"; ein neu verbindender Abonnent bekam sofort ok=1.
        list($v, $f) = gardena_wert_senden($basis, 'Plugin', 'STATUS', $name, $wert,
                                           $udp_ziel, $udp_port, $mqtt_ein, null,
                                           isset($altlast[gardena_wert_thema($basis, 'Plugin', 'STATUS', $name)]));
        $versucht += $v;
        $fehl += $f;
    }
    return array($versucht, $fehl);
}

/* ==================================================================
 * Zugriffstoken
 * ================================================================== */

/**
 * Ein neues Zugriffstoken (32 Hex-Zeichen).
 *
 * Bis 1.0.2 stand hier eine Kette aus drei Versuchen, und sie hatte zwei
 * Fehler:
 *
 *   1. random_bytes() kann eine Ausnahme werfen, wenn das Betriebssystem
 *      keine sichere Zufallsquelle anbietet. Abgefangen wurde sie nicht -
 *      und weil function_exists('random_bytes') auf jedem PHP 7 wahr ist,
 *      wurde der openssl-Weg dahinter nie erreicht. Die Oberflaeche brach
 *      beim Speichern mit einem toedlichen Fehler ab.
 *   2. Der letzte Rueckfall war md5(uniqid(mt_rand())). Das ist kein
 *      Zufall fuer Sicherheitszwecke: mt_rand ist ein Mersenne-Twister,
 *      uniqid ist im Wesentlichen die Uhrzeit. Dieses Token ist das
 *      EINZIGE, was den schaltenden Endpunkt schuetzt - ein erratbares
 *      waere schlimmer als gar keines.
 *
 * Jetzt: random_bytes in try/catch, ersatzweise openssl mit geprueftem
 * Guetesiegel, sonst kontrollierter Abbruch mit Begruendung.
 */
function gardena_token_new()
{
    try {
        return bin2hex(random_bytes(16));
    } catch (Exception $e) {
        gardena_log('ERR', 'random_bytes lieferte keinen sicheren Zufall: ' . $e->getMessage());
    } catch (Error $e) {
        gardena_log('ERR', 'random_bytes nicht verfuegbar: ' . $e->getMessage());
    }
    if (function_exists('openssl_random_pseudo_bytes')) {
        $stark = false;
        $roh = openssl_random_pseudo_bytes(16, $stark);
        // Nur nehmen, wenn OpenSSL selbst sagt, dass es stark ist.
        if ($roh !== false && $stark) { return bin2hex($roh); }
    }
    gardena_log('ERR', 'Es liess sich KEIN sicheres Token erzeugen. Lieber keines als '
        . 'ein erratbares - der Endpunkt weist Schaltbefehle bis auf Weiteres ab.');
    throw new RuntimeException(
        'Auf diesem System ist keine sichere Zufallsquelle verfuegbar - es wurde kein Token erzeugt.');
}

/**
 * Vergleicht das mitgeschickte Token zeitkonstant mit dem hinterlegten.
 * Ist kein Token hinterlegt, wird der Zugriff verweigert (fail closed) -
 * sonst waere die Absicherung durch eine leere Konfiguration aushebelbar.
 */
function gardena_token_ok($expected, $given)
{
    $expected = (string) $expected;
    $given = (string) $given;
    if ($expected === '' || $given === '') { return false; }
    if (function_exists('hash_equals')) { return hash_equals($expected, $given); }
    return $expected === $given;
}

/* ==================================================================
 * Konfiguration lesen und schreiben
 * ================================================================== */

/**
 * Die gardena.cfg lesen. Rueckgabe: das Array des Abschnitts [GARDENA],
 * ergaenzt um die Vorgaben - nie null, nie false.
 */
/**
 * Eine INI-Datei lesen, die mit '#' kommentiert ist.
 *
 * WARUM DAS NOETIG IST
 * Die gardena.cfg kommentiert mit '#'. PHPs INI-Zerleger kennt als
 * Kommentarzeichen aber nur ';' - '#' wurde mit PHP 7 entfernt. Er versucht
 * die Kommentarzeilen als Zuweisungen zu lesen und bricht an der ersten mit
 * einem Sonderzeichen ab. parse_ini_file() gibt dann false zurueck.
 *
 * Gemessen am 15.08.2026 gegen die mitgelieferte config/gardena.cfg, PHP
 * 7.4.33 und 8.4.24 - beide false. Die Folge war schwerwiegend: der Dienst
 * bricht in gardenaMain.php mit LOGCRIT und exit(1) ab, und die Oberflaeche
 * las nur noch die Vorgaben (ENABLED=0, keine Zugangsdaten). Betroffen ist
 * jede Installation, deren gardena.cfg diese Kommentarzeilen enthaelt - also
 * jede Neuinstallation, denn gardena_cfg_write() arbeitet zeilenweise und
 * laesst vorhandene Kommentare stehen.
 *
 * Entfernt werden nur Zeilen, deren erstes sichtbares Zeichen '#' ist. Ein
 * '#' INNERHALB eines Wertes bleibt erhalten.
 *
 * Rueckgabe wie parse_ini_file(): das Array oder false.
 */
function gardena_ini_lesen($datei)
{
    // is_file() davor - siehe gardena_status_lesen().
    if (!is_file($datei)) { return false; }
    $roh = @file_get_contents($datei);
    if ($roh === false) { return false; }
    return gardena_ini_text($roh);
}

/**
 * Denselben Text lesen, ohne Datei - fuer einen Stand, der gerade erst
 * geschrieben wird (gardena_cfg_write, Zweitschrift). Eine Stelle fuer das
 * Entfernen der '#'-Zeilen, damit Datei und Text gleich gelesen werden.
 */
function gardena_ini_text($roh)
{
    return @parse_ini_string(preg_replace('/^[ \t]*#.*$/m', '', (string) $roh),
                             true, INI_SCANNER_RAW);
}

/** Ein Wert aus dem Abschnitt [GARDENA] eines gelesenen Stands, getrimmt; fehlt er: ''. */
function gardena_ini_feld($ini, $k)
{
    return (is_array($ini) && isset($ini['GARDENA']) && is_array($ini['GARDENA'])
            && isset($ini['GARDENA'][$k]) && !is_array($ini['GARDENA'][$k]))
        ? trim((string) $ini['GARDENA'][$k]) : '';
}

/**
 * Die Vorgabewerte - an genau EINER Stelle.
 *
 * Bis 1.1.9 standen sie zweimal da, und die beiden Stellen waren sich uneinig:
 * gardena_cfg_read() ergaenzte MQTT_ENABLED mit '1', der Dienst las die Datei
 * ohne Vorgaben und pruefte
 *
 *     isset($g['MQTT_ENABLED']) && $g['MQTT_ENABLED'] == '1'
 *
 * Ein fehlender Schluessel bedeutete dort also AUS, waehrend die Oberflaeche
 * "Aktiv (empfohlen)" ausgewaehlt anzeigte; bei UDP war es andersherum gebaut
 * (fehlend = AN). Betroffen war jede Anlage, deren gardena.cfg aus einer
 * Fassung ohne diesen Schluessel stammt: MQTT sendete nichts, die Oberflaeche
 * sagte, es sei eingeschaltet, und im Protokoll stand kein Wort davon.
 *
 * Seit 1.2.0 liest auch gardenaMain.php ueber gardena_cfg_read(). Damit gibt
 * es nur noch diese eine Liste.
 */
function gardena_vorgaben()
{
    return array(
        'ENABLED' => '0', 'CLIENT_ID' => '', 'CLIENT_SECRET' => '', 'TOKEN' => '',
        'MINISERVER' => '1', 'UDP_ENABLED' => '1', 'UDPPORT' => '5005',
        'MQTT_ENABLED' => '1', 'MQTT_TOPIC' => 'gardena',
        // Ab 1.2.0. Alle drei so vorbelegt, dass sich fuer eine bestehende
        // Anlage NICHTS aendert: derselbe Takt wie bisher, kein Geraet
        // ausgenommen, der Wartungszaehler aus.
        'INTERVALL' => '5', 'AUSGENOMMEN' => '', 'MESSER_INTERVALL' => '0',
        'MESSER_BASIS' => '0',
        // Ab 1.2.13: Schnittstelle fuer die Bewaesserung (Gardena-1). Ab Werk
        // AUS - eine eingerichtete Anlage aendert sich durch das Update nicht.
        // Das Ventil-Token ist ein eigenes Geheimnis, getrennt vom Token der
        // Loxone-Adressen. Die Hoechstdauer gilt je Oeffnen, 1 bis 180 Minuten
        // (Entscheidung 10: hoechstens 3 Stunden je Ventilbefehl).
        'VENTIL_SCHNITTSTELLE' => '0', 'VENTIL_TOKEN' => '', 'VENTIL_MAX_MIN' => '60',
        // Ab 1.2.15: Sprachausgabe (Nr. 36 b). Die Haken je Anlass sind ab Werk
        // gesetzt; gesprochen wird erst, wenn eine Ausgabeart gewaehlt ist - der
        // Block TTS (nicht in dieser Liste, siehe gardena_cfg_vervollstaendigen())
        // steht ab Werk auf 'aus' (D-Regel).
        'ANSAGE_BEENDET' => '1', 'ANSAGE_STOERUNG' => '1', 'ANSAGE_BATTERIE' => '1',
        // Ab 1.2.21 (Gruppe 5 / MQTT, Entwurf ga E3): die beiden Haken der Befehlsbruecke, ab Werk AUS -
        // "Befehle ueber MQTT annehmen" und "Geraete ueber MQTT schalten". Eine eingerichtete Anlage
        // aendert sich durch das Update nicht (gardena_cfg_vervollstaendigen() traegt sie mit 0 nach).
        'BEFEHLE_MQTT_EIN' => '0', 'BEFEHLE_MQTT_STEUERN' => '0',
        'schaubild_takt' => '10', 'schaubild_steuern' => '0',
    );
}

/**
 * Der Abrufabstand in Minuten.
 *
 * Der Cron laeuft alle fuenf Minuten; ein kuerzerer Abstand ist damit nicht
 * erreichbar, und ein laengerer wird eingehalten, indem Laeufe uebersprungen
 * werden. Warum das ueberhaupt einstellbar ist: Husqvarna begrenzt die Zahl
 * der Abrufe, und ein Durchlauf verbraucht zwei davon. Wie hoch die Grenze
 * wirklich liegt, ist in diesem Plugin NICHT gemessen - die Anleitung sagt
 * das inzwischen auch so. Wer sie kennt oder in HTTP 429 laeuft, kann den
 * Takt hier strecken.
 */
function gardena_intervall($cfg)
{
    $m = isset($cfg['INTERVALL']) ? (int) $cfg['INTERVALL'] : 5;
    if ($m < 5) { $m = 5; }
    if ($m > 1440) { $m = 1440; }
    return $m;
}

/** Die Namen der Geraete, die nicht gesendet werden sollen. */
function gardena_ausgenommen($cfg)
{
    $roh = isset($cfg['AUSGENOMMEN']) ? (string) $cfg['AUSGENOMMEN'] : '';
    if (trim($roh) === '') { return array(); }
    $aus = array();
    foreach (explode(',', $roh) as $n) {
        $n = trim($n);
        if ($n !== '') { $aus[] = $n; }
    }
    return $aus;
}

/**
 * Der hoechste Betriebsstundenstand aus dem Geraete-Abbild.
 *
 * Grundlage des Wartungszaehlers. Der Dienst MOWER meldet 'operatingHours';
 * gibt es mehrere Maeher, wird der hoechste Stand genommen - der
 * Wartungszaehler ist eine Anzeige, keine Buchhaltung je Geraet.
 *
 * Rueckgabe: die Stundenzahl oder null, wenn im Abbild keine steht. NICHT 0:
 * "keine Angabe" und "null Stunden" sind zweierlei, und wer daraus 0 macht,
 * quittiert einen Wechsel auf einen erfundenen Stand.
 */
function gardena_betriebsstunden($cache)
{
    if (!is_array($cache) || empty($cache['locations']) || !is_array($cache['locations'])) {
        return null;
    }
    $hoechster = null;
    foreach ($cache['locations'] as $loc) {
        if (empty($loc['devices']) || !is_array($loc['devices'])) { continue; }
        foreach ($loc['devices'] as $dev) {
            if (!is_array($dev) || empty($dev['services']) || !is_array($dev['services'])) { continue; }
            foreach ($dev['services'] as $attrs) {
                if (!is_array($attrs) || !isset($attrs['operatingHours']['value'])) { continue; }
                $w = $attrs['operatingHours']['value'];
                if (!is_numeric($w)) { continue; }
                if ($hoechster === null || $w > $hoechster) { $hoechster = 0 + $w; }
            }
        }
    }
    return $hoechster;
}

/**
 * Die Signatur eines Datenbestandes.
 *
 * Aus ihr entscheidet der Dienst, ob sich seit dem letzten Lauf ueberhaupt
 * etwas geaendert hat. Was gemeldet werden soll, gehoert IN die Signatur -
 * ein Wert, der in der Meldung steht, aber nicht in der Signatur, wird nie
 * ausgeloest und liegt bis zum naechsten Zustandswechsel.
 */
function gardena_signatur($paare)
{
    ksort($paare);
    $s = '';
    foreach ($paare as $k => $v) { $s .= $k . '=' . $v . "\n"; }
    return sha1($s);
}

function gardena_cfg_read($cfgfile)
{
    $ini = gardena_ini_lesen($cfgfile);
    $g = (is_array($ini) && isset($ini['GARDENA']) && is_array($ini['GARDENA']))
        ? $ini['GARDENA'] : array();
    // Eine Datei OHNE Abschnitt kann entstehen, wenn etwas schiefgegangen
    // ist (bis 1.0.2 legte postupgrade.sh im Fehlerfall eine Datei an, in
    // der nur LOCALTIME=0 stand). Dann sind die Werte auf der obersten
    // Ebene - besser die lesen als gar nichts.
    if (!$g && is_array($ini)) {
        foreach ($ini as $k => $v) {
            if (!is_array($v)) { $g[$k] = $v; }
        }
    }
    $g += gardena_vorgaben();
    return $g;
}

/**
 * Steht in der Datei ein eigener Wert, oder greift die Vorgabe?
 *
 * Die Selbstpruefung zeigt das an: ein Schluessel, der nur aus der Vorgabe
 * kommt, verhaelt sich zwar seit 1.2.0 ueberall gleich - der Anwender soll
 * aber sehen koennen, woher der Wert stammt, den sein Miniserver zu spueren
 * bekommt.
 *
 * Rueckgabe: Feld der Schluessel, die in der Datei WIRKLICH stehen.
 */
function gardena_cfg_eigene_schluessel($cfgfile)
{
    $ini = gardena_ini_lesen($cfgfile);
    if (!is_array($ini)) { return array(); }
    $g = (isset($ini['GARDENA']) && is_array($ini['GARDENA'])) ? $ini['GARDENA'] : $ini;
    $da = array();
    foreach ($g as $k => $v) {
        if (!is_array($v)) { $da[] = (string) $k; }
    }
    return $da;
}

/**
 * Werte in die gardena.cfg schreiben, ohne die uebrigen zu verlieren.
 *
 * $werte ist ein Array Schluessel => Wert. Alles, was bereits in der Datei
 * steht und hier nicht vorkommt, BLEIBT ERHALTEN.
 *
 * Diese Funktion loest zwei Verfahren ab, die beide fehlerhaft waren:
 *
 *   1. Die Oberflaeche baute die Datei aus ihren acht bekannten Feldern neu
 *      zusammen und schrieb sie stumpf zurueck. Jeder Schluessel, den sie
 *      nicht kannte, war danach weg - samt der erklaerenden Kommentare.
 *      Genau so ging LOCALTIME verloren, das postupgrade.sh vorher angelegt
 *      hatte.
 *   2. gardena_cfg_set() ersetzte eine Zeile per regulaerem Ausdruck und
 *      haengte sonst ans Dateiende an. Solange es nur den einen Abschnitt
 *      [GARDENA] gibt, geht das gut - die Behauptung, es lande "unterhalb
 *      der Section", trifft auf die heutige Datei also nicht zu. Fragil ist
 *      es trotzdem: ein zweiter Abschnitt, und der neue Wert landet darin.
 *
 * Geschrieben wird deshalb abschnittsbewusst, unter Sperre und unteilbar:
 * erst eine Zwischendatei, dann rename(). Sonst kann ein gleichzeitiger
 * Aufruf (Oberflaeche speichert, waehrend der Endpunkt ein Token anlegt)
 * die Datei halb gefuellt erwischen oder die Aenderung des anderen
 * ueberschreiben.
 *
 * 1.2.30: $nur (Feld von Schluesselnamen, ab Werk null = wie bisher). Ist es
 * gesetzt, fallen im Abschnitt $abschnitt alle Zeilen "SCHLUESSEL=..." weg,
 * deren Schluessel weder in $werte noch in $nur steht; Kommentare, Leerzeilen
 * und andere Abschnitte bleiben. So speichert "Einstellungen zurueckspielen"
 * genau den Stand, den das gemeinsame Sicherungsmodul liefert (Entscheidung
 * des Hausherrn 15.11.2026, Regeln/05 "Modul 1.2.4"): eine Einstellung, die
 * diese Fassung nicht kennt, faellt weg - das Modul nennt sie mit Namen.
 * Alle anderen Aufrufer geben $nur nicht an und behalten Unbekanntes.
 *
 * Kommentare und Leerzeilen bleiben stehen.
 */
/**
 * Einen Wert so zurichten, dass er EINE Zeile dieser Datei bleibt.
 *
 * Bis 1.2.5 ging der Wert roh in "SCHLUESSEL=<wert>". Ein Zeilenumbruch darin
 * erzeugte damit eine zweite Zeile - und eine zurueckgespielte Sicherung mit
 * "MQTT_TOPIC": "garten\nTOKEN=0000..." setzte auf diesem Weg das
 * AKTIONSTOKEN auf einen Wert, den der Absender der Datei kennt. Genau das
 * Geheimnis, das den Endpunkt schuetzt. Gemessen am 05.09.2026 unter 7.4.33
 * und 8.4.24.
 *
 * Ein '[' am Zeilenanfang wuerde ausserdem einen Abschnitt eroeffnen und alle
 * folgenden Schluessel aus [GARDENA] hinaustragen.
 */
function gardena_ini_wert($v)
{
    $s = str_replace(array("\r\n", "\r", "\n", "\t"), ' ', (string) $v);
    $s = preg_replace('/[\x00-\x1F\x7F]/', '', $s);
    return ltrim($s, "[ ");
}

/**
 * Eine Nebendatei anlegen - Rechte VOR dem Inhalt, im Fehlerfall weggeraeumt
 * (1.2.11, C7; Regeln/03 "atomar schreiben").
 *
 * Bis 1.2.10 entstand die Nebendatei mit file_put_contents() unter der
 * Erzeugungsmaske (0644 bei umask 022), chmod stand erst dahinter, und
 * scheiterte das Schreiben auf einem vollen Datentraeger, blieb sie liegen -
 * mit Teilen des Secrets und des Aktionstokens (in WSL auf einem 24-kB-tmpfs
 * gemessen, Durchgang 29.09.2026, code Befund 7).
 *
 * Rueckgabe true nur, wenn der GANZE Inhalt geschrieben und die Datei
 * geschlossen ist; sonst ist sie entfernt.
 */
function gardena_nebendatei_schreiben($tmp, $inhalt, $modus)
{
    $inhalt = (string) $inhalt;
    $alt = umask(0077);
    $fh = @fopen($tmp, 'x');
    umask($alt);
    if ($fh === false) { return false; }
    @chmod($tmp, $modus);
    $ok = true;
    $rest = $inhalt;
    while ($rest !== '') {
        $n = @fwrite($fh, $rest);
        if ($n === false || $n === 0) { $ok = false; break; }
        $rest = (string) substr($rest, $n);
    }
    if ($ok && !@fflush($fh)) { $ok = false; }
    if (!@fclose($fh)) { $ok = false; }
    if ($ok) {
        clearstatcache(true, $tmp);
        if ((int) @filesize($tmp) !== strlen($inhalt)) { $ok = false; }
    }
    if (!$ok) { @unlink($tmp); }
    return $ok;
}

/**
 * Darf dieser Wert als Aktionstoken in die Datei? (1.2.11, C11)
 * Nie ein leeres Token (jede im Miniserver eingetragene Adresse waere stumm
 * ungueltig) und nie die Zeichenkette "Array" (ein Feld, das auf dem Weg in
 * eine Zeichenkette verrutscht ist - Bauart E, AWM-Abfuhr 1.4.15).
 */
function gardena_token_schreibbar($v)
{
    if (is_array($v) || is_object($v) || is_bool($v) || $v === null) { return false; }
    $s = (string) $v;
    if ($s === '' || strcasecmp($s, 'Array') === 0) { return false; }
    return preg_match('/^[A-Za-z0-9_.\-]{1,64}$/', $s) === 1;
}

function gardena_cfg_write($cfgfile, $werte, $abschnitt = 'GARDENA', $nur = null)
{
    if (!is_array($werte) || !$werte) { return true; }
    /* Ein leeres oder unbrauchbares Aktionstoken wird nie geschrieben
     * (1.2.11, C11). Der Schluessel faellt aus diesem Schreibvorgang heraus;
     * das geltende Token in der Datei bleibt. */
    if (array_key_exists('TOKEN', $werte) && !gardena_token_schreibbar($werte['TOKEN'])) {
        gardena_log('ERR', 'Ein leeres oder unbrauchbares Aktionstoken wurde nicht in die '
            . basename($cfgfile) . ' geschrieben - das geltende bleibt.');
        unset($werte['TOKEN']);
        if (!$werte) { return false; }
    }

    $dir = dirname($cfgfile);
    if (!is_dir($dir)) { @mkdir($dir, 0775, true); }

    // Sperre ueber eine eigene Datei - nicht ueber die Konfiguration selbst,
    // die wird ja gleich durch rename() ersetzt, und eine Sperre auf einer
    // ersetzten Datei schuetzt niemanden mehr.
    $sperre = @fopen($cfgfile . '.lock', 'c');
    if ($sperre === false) {
        gardena_log('ERR', 'Sperrdatei ' . $cfgfile . '.lock nicht zu oeffnen - Rechte pruefen.');
        return false;
    }
    if (!flock($sperre, LOCK_EX)) {
        fclose($sperre);
        gardena_log('ERR', 'Sperre auf ' . $cfgfile . ' nicht zu bekommen.');
        return false;
    }
    if (gardena_cfg_verloren($cfgfile) !== '') {
        fclose($sperre);
        gardena_log_gebremst('cfg_verloren', 'ERR', 'gardena.cfg fehlt, ist leer oder beschaedigt und wurde nicht neu geschrieben; '
            . 'das Oeffnen der Plugin-Seite holt den Stand der Zweitschrift zurueck.');
        return false;
    }

    $zeilen = is_file($cfgfile) ? @file($cfgfile, FILE_IGNORE_NEW_LINES) : array();
    if (!is_array($zeilen)) { $zeilen = array(); }
    // Nullbytes nach einem Stromausfall; eine Zeile, die nur daraus bestand, faellt weg.
    foreach ($zeilen as $i => $zeile) {
        if (strpos($zeile, "\0") === false) { continue; }
        $zeilen[$i] = str_replace("\0", '', $zeile);
        if (trim($zeilen[$i]) === '') { unset($zeilen[$i]); }
    }
    $zeilen = array_values($zeilen);

    $offen = '';                 // aktueller Abschnitt beim Durchlaufen
    $erledigt = array();         // welche Schluessel schon ersetzt wurden
    $letzte_im_abschnitt = -1;   // hinter welcher Zeile Neues einzufuegen ist
    $abschnitt_da = false;

    foreach ($zeilen as $i => $zeile) {
        // Zeilenende einer Windows-Datei entfernen. FILE_IGNORE_NEW_LINES
        // nimmt nur das \n weg, das \r bliebe sonst am Wert kleben - und
        // parse_ini_file liest es mit. BERICHTIGT in 1.2.11: der Installer
        // ruft dos2unix bei jeder Installation fuer alle Textdateien auf
        // (plugininstall.pl:815-817, auch beim Auto-Update); eine spaeter von
        // Hand unter Windows bearbeitete Datei kann trotzdem CRLF tragen.
        $zeile = rtrim($zeile, "\r");
        $zeilen[$i] = $zeile;

        $roh = trim($zeile);
        if (preg_match('/^\[([^\]]+)\]$/', $roh, $m)) {
            $offen = $m[1];
            if ($offen === $abschnitt) { $abschnitt_da = true; $letzte_im_abschnitt = $i; }
            continue;
        }
        if ($offen !== $abschnitt) { continue; }
        /* 1.2.30: mit $nur faellt eine Zeile weg, deren Schluessel weder geschrieben noch genannt wird
         * (Zurueckspielen: genau der Stand des Moduls). Kommentare und Leerzeilen bleiben. */
        if (is_array($nur) && $roh !== '' && $roh[0] !== ';' && $roh[0] !== '#'
            && preg_match('/^([^=]*?)\s*=/', $roh, $mn) === 1
            && !array_key_exists($mn[1], $werte) && !in_array($mn[1], $nur, true)) {
            unset($zeilen[$i]);
            continue;
        }
        if ($roh !== '' && $roh[0] !== ';' && $roh[0] !== '#') {
            $letzte_im_abschnitt = $i;
        }
        foreach ($werte as $k => $v) {
            if (isset($erledigt[$k])) { continue; }
            if (preg_match('/^\s*' . preg_quote($k, '/') . '\s*=/', $zeile)) {
                $zeilen[$i] = $k . '=' . gardena_ini_wert($v);
                $erledigt[$k] = true;
                $letzte_im_abschnitt = $i;
            }
        }
    }

    if (is_array($nur)) {
        // 1.2.30: weggefallene Zeilen schliessen; die Einfuegestelle wandert mit (array_splice zaehlt Stellen)
        $dicht = array();
        $stelle = -1;
        foreach ($zeilen as $i => $zeile) {
            $dicht[] = $zeile;
            if ($i <= $letzte_im_abschnitt) { $stelle = count($dicht) - 1; }
        }
        if ($letzte_im_abschnitt >= 0) { $letzte_im_abschnitt = $stelle; }
        $zeilen = $dicht;
    }
    $neu = array();
    foreach ($werte as $k => $v) {
        if (!isset($erledigt[$k])) { $neu[] = $k . '=' . gardena_ini_wert($v); }
    }
    if ($neu) {
        if (!$abschnitt_da) {
            // Der Abschnitt fehlt ganz. Er kommt an den Anfang, damit alles
            // Vorhandene (das dann ausserhalb stuende) nicht ploetzlich
            // hineinrutscht.
            array_unshift($zeilen, '[' . $abschnitt . ']');
            $letzte_im_abschnitt = 0;
        }
        array_splice($zeilen, $letzte_im_abschnitt + 1, 0, $neu);
    }

    $inhalt = implode("\n", $zeilen);
    if (substr($inhalt, -1) !== "\n") { $inhalt .= "\n"; }

    $tmp = $cfgfile . '.' . getmypid() . '.' . mt_rand(1000, 9999) . '.tmp';
    $ok = false;
    // Rechte VOR dem Inhalt (1.2.11, C7): in der Datei stehen das Application
    // Secret und das Zugriffstoken. 0600 statt 0640 (C8, Regeln/05): die 0640
    // hatte keine gemessene Begruendung - der Webserver des LoxBerry laeuft als
    // loxberry (mod_php), derselbe Benutzer wie der Cron.
    if (gardena_nebendatei_schreiben($tmp, $inhalt, 0600)) {
        $ok = @rename($tmp, $cfgfile);
        if (!$ok) { @unlink($tmp); }
    }
    if (!$ok) {
        gardena_log('ERR', 'gardena.cfg liess sich nicht schreiben (' . $cfgfile . ') - Platz? Rechte?');
    }

    /*
     * Die Zweitschrift MITZIEHEN (Hausstandard, Regeln/05).
     *
     * Bis 1.2.7 entstand <ordner>.backup.gardena.cfg nur in preupgrade.sh.
     * Gemessen am Geraet am 17.09.2026: nach dem ersten Oeffnen der
     * Oberflaeche stand das neue Aktionstoken in der Konfiguration, eine
     * Zweitschrift gab es nicht - die Meldung CFG_UNLESBAR verwies auf eine
     * Datei, die nie angelegt worden war.
     *
     * Nur wenn der geschriebene Stand das Merkwort traegt (ein nicht leeres
     * TOKEN im Abschnitt [GARDENA]): eine Datei ohne Token ist kein Stand, den
     * man zurueckholen will, und sie darf eine gute Zweitschrift nicht
     * ueberschreiben. Gleiche Rechte wie das Original, unteilbar geschrieben.
     *
     * Gelesen wird das Merkwort mit demselben Zerleger wie gardena_cfg_read(),
     * nicht mehr mit einem Suchmuster ueber den ganzen Text. Dessen
     * Leerraum-Klasse nahm den Zeilenumbruch mit: "TOKEN=" gefolgt von
     * "MINISERVER=1" galt als gesetztes Token, und ein Token in einem anderen
     * Abschnitt zaehlte mit. Gemessen am 17.09.2026 in WSL
     * (Pruefung-Upgradeluecke-2026-09-17, B3): der Cron-Lauf zwischen neuer
     * Cron-Datei und postinstall.sh vervollstaendigt die mitgelieferte
     * Vorgabe und ersetzte dabei die Zweitschrift durch einen Stand ohne
     * CLIENT_ID, Secret und Token.
     *
     * Und nie ein Stand OHNE Zugangsdaten mit einem ANDEREN Token ueber eine
     * Zweitschrift MIT Zugangsdaten. So sieht es aus, wenn die Oberflaeche in
     * derselben Luecke geoeffnet wird: die Vorgabe bekommt ein frisches Token,
     * die Einstellungen des Anwenders liegen nur noch in der Sicherung
     * (gemessen am 17.09.2026, Pruefung-GardenaSmartSystem-1.2.9). Wer die
     * Zugangsdaten bewusst loescht, behaelt sein Token - dann zieht die
     * Zweitschrift mit.
     */
    $zweit = dirname($dir) . '/' . basename($dir) . '.backup.gardena.cfg';
    $zneu = ($ok && basename($cfgfile) === 'gardena.cfg') ? gardena_ini_text($inhalt) : false;
    $zmerkwort = gardena_ini_feld($zneu, 'TOKEN');
    if ($zmerkwort !== '' && is_file($zweit)) {
        $zalt = gardena_ini_lesen($zweit);
        $zalt_zugang = (gardena_ini_feld($zalt, 'CLIENT_ID') !== '' || gardena_ini_feld($zalt, 'CLIENT_SECRET') !== '');
        $zneu_zugang = (gardena_ini_feld($zneu, 'CLIENT_ID') !== '' || gardena_ini_feld($zneu, 'CLIENT_SECRET') !== '');
        if ($zalt_zugang && !$zneu_zugang && gardena_ini_feld($zalt, 'TOKEN') !== $zmerkwort) {
            $zmerkwort = '';
            gardena_log_gebremst('zweitschrift_bleibt', 'INF', 'Zweitschrift ' . $zweit
                . ' bleibt unveraendert: sie traegt Zugangsdaten und ein anderes Token, '
                . 'der neue Stand keine Zugangsdaten.');
        }
    }
    if ($zmerkwort !== '') {
        $ztmp = $zweit . '.' . getmypid() . '.' . mt_rand(1000, 9999) . '.tmp';
        $zok = false;
        // Gleiche Rechte wie das Original: 0600 (1.2.11, C8).
        if (gardena_nebendatei_schreiben($ztmp, $inhalt, 0600)) {
            $zok = @rename($ztmp, $zweit);
            if (!$zok) { @unlink($ztmp); }
        }
        if (!$zok) {
            // Geloeschte Zugangsdaten duerfen aus der alten Zweitschrift nicht wiederkehren.
            if (gardena_ini_feld($zneu, 'CLIENT_ID') . gardena_ini_feld($zneu, 'CLIENT_SECRET') === '') { @unlink($zweit); }
            gardena_log('ERR', 'Die Zweitschrift ' . $zweit . ' liess sich nicht schreiben - '
                . 'ein Update koennte die Einstellungen dann nicht wiederherstellen.');
        }
    }

    flock($sperre, LOCK_UN);
    fclose($sperre);
    return $ok;
}

/**
 * Einen einzelnen Wert schreiben. Bleibt als Name erhalten, weil er an
 * mehreren Stellen aufgerufen wird - die Arbeit macht gardena_cfg_write().
 */
function gardena_cfg_set($cfgfile, $key, $value)
{
    return gardena_cfg_write($cfgfile, array($key => $value));
}

/**
 * JSON unteilbar in eine Datei schreiben.
 *
 * json_encode liefert bei ungueltigem UTF-8 false, und
 * file_put_contents($pfad, false) schreibt daraufhin 0 Bytes - und meldet
 * das als Erfolg (Rueckgabe 0, nicht false). Bei den Geraetenamen aus einer
 * fremden Wolke ist ungueltiges UTF-8 keine ferne Moeglichkeit.
 *
 * Ausserdem: erst Zwischendatei, dann rename(). Sonst kann die Oberflaeche
 * den Geraete-Zwischenspeicher halb geschrieben lesen, waehrend der Cron
 * ihn ersetzt.
 */
function gardena_json_write($pfad, $daten, $modus = 0600)
{
    $js = json_encode($daten, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($js === false) {
        gardena_log('ERR', basename($pfad) . ' nicht erzeugbar (' . json_last_error_msg()
            . ') - die vorhandene Datei bleibt unveraendert.');
        return false;
    }
    $dir = dirname($pfad);
    if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
    $tmp = $pfad . '.' . getmypid() . '.' . mt_rand(1000, 9999) . '.tmp';
    // Rechte vor dem Inhalt, im Fehlerfall weggeraeumt (1.2.11, C7).
    if (!gardena_nebendatei_schreiben($tmp, $js, $modus)) {
        gardena_log('ERR', $tmp . ' liess sich nicht schreiben - Platz? Rechte?');
        return false;
    }
    if (!@rename($tmp, $pfad)) {
        @unlink($tmp);
        gardena_log('ERR', basename($pfad) . ' liess sich nicht ersetzen.');
        return false;
    }
    return true;
}

/**
 * Eine Sperre, damit sich zwei Abrufe nicht ueberholen.
 *
 * Ein Durchlauf von gardenaMain dauert bei einem groesseren Garten schnell
 * eine halbe Minute (Netzanfragen plus 100 ms Pause je UDP-Wert). Angestossen
 * wird er vom Cron alle fuenf Minuten UND von ?action=refresh. Ohne Sperre
 * laufen beide gleichzeitig, verdoppeln die Abrufe gegen das Kontingent der
 * Husqvarna-API und schicken dem Miniserver alles doppelt.
 *
 * Rueckgabe: der offene Dateizeiger (offen halten - mit ihm faellt die
 * Sperre) oder false.
 */
function gardena_sperre($name = 'main', &$grund = null)
{
    /*
     * $grund (1.2.11, I6): 'belegt' - ein anderer Lauf haelt die Sperre;
     * 'nicht_zu_oeffnen' - die Sperrdatei laesst sich nicht oeffnen. Bis
     * 1.2.10 lieferten beide Faelle false, und gardenaMain.php hielt eine
     * root-eigene Sperrdatei aus einem Handaufruf fuer "Abruf laeuft bereits":
     * bis zum naechsten Neustart rief das Plugin nichts mehr ab, ohne jede
     * Meldung (in WSL gemessen, Durchgang 29.09.2026, installer Befund 6).
     */
    $grund = '';
    $dir = isset($GLOBALS['lbplogdir']) && is_dir((string) $GLOBALS['lbplogdir'])
        ? (string) $GLOBALS['lbplogdir'] : sys_get_temp_dir();
    $f = rtrim($dir, '/') . '/gardena_' . preg_replace('/[^a-z0-9_]/', '', $name) . '.lock';
    $fh = @fopen($f, 'c');
    if ($fh === false) {
        $grund = 'nicht_zu_oeffnen';
        gardena_log('ERR', 'Sperrdatei ' . $f . ' nicht zu oeffnen - Platz und Rechte pruefen.');
        return false;
    }
    if (!flock($fh, LOCK_EX | LOCK_NB)) {
        fclose($fh);
        $grund = 'belegt';
        return false;
    }
    return $fh;
}

/* ==================================================================
 * Sofortabruf (1.2.11, C3)
 *
 * ?action=refresh startet gardenaMain.php --sofort im Hintergrund und sagt
 * erst dann "Abruf gestartet", wenn der Lauf seine Sperre wirklich hat. Bis
 * 1.2.10 kam die Meldung unmittelbar nach dem Start des Hintergrundprozesses -
 * auch dann, wenn der Lauf wegen des gestreckten Takts gar nicht abrief
 * (in WSL gemessen: "OK: Abruf gestartet", 0 Anfragen an die Wolke; code
 * Befund 3). Der Merker liegt im Protokollordner (RAM-Scheibe) und endet
 * nicht auf .log, damit die Logwartung ihn nicht mitzaehlt.
 * ================================================================== */
function gardena_sofort_datei()
{
    return gardena_log_datei('gardena_sofort.merker');
}

/** gardenaMain.php --sofort: 'gestartet' (Sperre genommen) oder 'belegt'. */
function gardena_sofort_melden($stand)
{
    $f = gardena_sofort_datei();
    if ($f === '') { return false; }
    return @file_put_contents($f, $stand . ' ' . getmypid() . ' ' . time()) !== false;
}

function gardena_sofort_vergessen()
{
    $f = gardena_sofort_datei();
    if ($f !== '' && is_file($f)) { @unlink($f); }
}

/** Auf die Meldung des Laufs warten. Rueckgabe: 'gestartet', 'belegt' oder ''. */
function gardena_sofort_warten($sekunden)
{
    $f = gardena_sofort_datei();
    if ($f === '') { return ''; }
    $bis = microtime(true) + (float) $sekunden;
    do {
        clearstatcache(true, $f);
        if (is_file($f)) {
            $teile = explode(' ', trim((string) @file_get_contents($f)));
            if ($teile[0] === 'gestartet' || $teile[0] === 'belegt') { return $teile[0]; }
        }
        usleep(100000);
    } while (microtime(true) < $bis);
    return '';
}

/* ==================================================================
 * Sprache (Pflicht: Deutsch und Englisch)
 *
 * Englisch ist die Rueckfallebene, nicht Deutsch: wer eine dritte Sprache
 * eingestellt hat, versteht eher Englisch. Deshalb muss language_en.ini
 * immer vollstaendig sein.
 *
 * Bis 1.0.2 gab es ueberhaupt keine Sprachdateien - die Oberflaeche war
 * fest deutsch.
 * ================================================================== */

function gardena_sprache()
{
    $sprache = 'de';
    if (class_exists('LBSystem', false) && method_exists('LBSystem', 'lblanguage')) {
        $sprache = LBSystem::lblanguage();
    } elseif (getenv('LBLANG')) {
        $sprache = getenv('LBLANG');
    }
    $sprache = strtolower(substr((string) $sprache, 0, 2));
    return in_array($sprache, array('de', 'en'), true) ? $sprache : 'en';
}

/**
 * Text zu einem Schluessel "ABSCHNITT.SCHLUESSEL".
 *
 * Ist der Schluessel unbekannt, wird er selbst zurueckgegeben - so faellt
 * beim Durchsehen sofort auf, was noch fehlt, statt dass die Seite leer
 * bleibt.
 */
function gardena_t($schluessel)
{
    static $texte = null;
    if ($texte === null) {
        // Installiert liegen die Dateien unter
        // <home>/templates/plugins/<ordner>/lang/. Diese Datei liegt in
        // bin/plugins/<ordner>/ - der Ordnername steht also im Ablageort.
        //
        // Die Wurzel nur ueber gardena_lbhome(), ohne festen Systempfad. Bis
        // 1.2.9 stand als letzter Rueckfall der feste Installationspfad eines
        // Standard-LoxBerry da, und eine leere Wurzel ergab
        // /templates/plugins/<ordner>/lang ab der Laufwerkswurzel - aus einem
        // ausgepackten Archiv las gardena_t() dann fremde Texte (in WSL
        // gemessen, Pruefung-GardenaSmartSystem-1.2.10, Fall T1).
        $home = gardena_lbhome();
        $ordner = basename(dirname(__FILE__));
        $pfad = ($home !== '') ? $home . '/templates/plugins/' . $ordner . '/lang' : '';
        if ($pfad === '' || !is_dir($pfad)) {
            // Nicht installiert (Entwicklung): neben dem Plugin nachsehen.
            $pfad = dirname(dirname(__FILE__)) . '/templates/lang';
        }
        $texte = @parse_ini_file($pfad . '/language_' . gardena_sprache() . '.ini',
                                 true, INI_SCANNER_RAW);
        if (!is_array($texte)) { $texte = array(); }
        $rueck = @parse_ini_file($pfad . '/language_en.ini', true, INI_SCANNER_RAW);
        if (is_array($rueck)) { $texte = array_replace_recursive($rueck, $texte); }
        // parse_ini_file mit INI_SCANNER_RAW liefert die Werte samt der
        // Anfuehrungszeichen zurueck, in die sie in der Datei stehen muessen
        // (sonst beendet jedes Semikolon einer HTML-Entitaet den Wert).
        // Die gehoeren nicht in die Ausgabe.
        foreach ($texte as $ab => $paare) {
            if (!is_array($paare)) { continue; }
            foreach ($paare as $s => $w) {
                $texte[$ab][$s] = trim((string) $w, '"');
            }
        }
    }
    list($a, $s) = array_pad(explode('.', $schluessel, 2), 2, '');
    return isset($texte[$a][$s]) ? $texte[$a][$s] : $schluessel;
}


/**
 * Die Fassung des LoxBerry-MQTT-Gateways - 0 heisst "nicht feststellbar".
 *
 * Sie steht als Mqtt.Gatewayversion in config/system/general.json (ab Werk
 * 1) und entscheidet, was der Anwender eintragen muss: unter V1 jedes Thema
 * von Hand auf der Abo-Seite, ab V2 erscheint die Themengruppe von selbst in
 * den Subscriptions.
 *
 * Die Datei wird hier eigens gelesen, obwohl andere Stellen sie auch lesen.
 * Das ist Absicht: dieser Baustein passt damit in jedes Plugin, unabhaengig
 * davon, wie es seinen MQTT-Zustand ermittelt - und er geht nicht kaputt,
 * wenn jemand jene Funktion umbaut.
 */
function gardena_gateway_fassung()
{
    $home = getenv('LBHOMEDIR');
    if (!$home && defined('LBHOMEDIR')) {
        $home = LBHOMEDIR;
    }
    if (!$home || !is_dir($home)) {
        return 0;
    }
    $d = @json_decode((string) @file_get_contents(
        $home . '/config/system/general.json'), true);
    if (!is_array($d)) {
        return 0;
    }
    foreach (array('Mqtt', 'mqtt') as $ab) {
        if (!isset($d[$ab]) || !is_array($d[$ab])) {
            continue;
        }
        foreach (array('Gatewayversion', 'gatewayversion') as $sl) {
            if (isset($d[$ab][$sl]) && (string) $d[$ab][$sl] !== '') {
                return (int) $d[$ab][$sl];
            }
        }
    }
    return 0;
}

/**
 * Der Hinweis zum MQTT-Abo - in der Fassung, die zum GATEWAY passt.
 *
 * Bis hierher stand an der Ausgabestelle unbedingt "Ohne diesen Eintrag
 * kommt am Miniserver nichts an". Das gilt fuer Gateway V1; ab V2 schickte
 * der Satz jeden Anwender zu einem Eingabeplatz, den es nicht mehr gibt.
 *
 * Drei Ausgaenge: ist die Fassung nicht feststellbar, werden BEIDE Faelle
 * genannt statt einer behauptet.
 */
function gardena_abo_text()
{
    $f = gardena_gateway_fassung();
    if ($f <= 0) {
        return gardena_t('MQTT.ABO_UNBEKANNT');
    }
    $gemessen = ' <span class="sm-mono">'
              . sprintf(gardena_t('MQTT.ABO_GEMESSEN'), $f) . '</span>';
    if ($f >= 2) { return gardena_t('MQTT.ABO_V2') . $gemessen; }
    /* Gruppe 5 / MQTT (1.2.21, Entwurf ga E8): unter V1 bringt das Plugin sein Abo selbst mit
     * (config/mqtt_subscriptions.cfg, gardena_abo_datei()); liegt es nicht richtig, sagt es der Text. */
    list(, $da) = gardena_abo_datei(gardena_config());
    return gardena_t($da ? 'MQTT.ABO_TEXT' : 'MQTT.ABO_WARNUNG') . $gemessen;
}


/**
 * Welche Befehle gibt es zu welchem Dienst?
 *
 * An EINER Stelle, weil es drei Verbraucher gibt: der Endpunkt prueft damit,
 * die Vorlage der Virtuellen Ausgaenge erzeugt daraus, und die Befehlstabelle
 * im Reiter "Einbindung in Loxone" zeigt es an. Bis 1.2.5 pruefte der
 * Endpunkt type und cmd gegen zwei getrennte flache Listen und nie
 * gegeneinander: 'type=MOWER_CONTROL&cmd=PAUSE' kam durch, kostete einen
 * Abruf des Husqvarna-Kontingents und scheiterte erst in der Wolke.
 *
 * HERKUNFT: die Vereinigung der beiden Listen, die dieses Plugin selbst
 * fuehrt - der Kopfkommentar von webfrontend/html/index.php und die
 * Befehlstabelle im Reiter "Einbindung in Loxone". An einer GARDENA-Anlage
 * ist NICHTS davon gemessen; es steht hier keine zur Verfuegung. Die Liste
 * ist deshalb bewusst die weitere der beiden: enger zu fassen hiesse, einer
 * bestehenden Anlage einen Befehl wegzunehmen, den sie vielleicht benutzt.
 */
function gardena_befehle()
{
    return array(
        'MOWER_CONTROL' => array(
            'START_SECONDS_TO_OVERRIDE',
            'START_DONT_OVERRIDE',
            'PARK_UNTIL_NEXT_TASK',
            'PARK_UNTIL_FURTHER_NOTICE',
        ),
        'VALVE_CONTROL' => array(
            'START_SECONDS_TO_OVERRIDE',
            'STOP_UNTIL_NEXT_TASK',
            'PAUSE',
            'UNPAUSE',
        ),
        'POWER_SOCKET_CONTROL' => array(
            'START_SECONDS_TO_OVERRIDE',
            'START_OVERRIDE',
            'STOP_UNTIL_NEXT_TASK',
        ),
    );
}

/**
 * Obergrenze fuer seconds je Dienst, in Sekunden (1.2.11, C1; Entscheidung
 * des Hausherrn Nr. 10 vom 30.09.2026).
 *
 * Bis 1.2.10 gab es nur eine Untergrenze: seconds=9999960 ging als "115 Tage"
 * an die Wolke (in WSL gemessen, code Befund 1, mqtt Befund 6). Ob die Wolke
 * selbst begrenzt, ist nicht gemessen. Ein Tippfehler im Virtuellen Ausgang -
 * eine Null zu viel - oeffnete ein Ventil fuer Tage.
 *
 *   VALVE_CONTROL          hoechstens 3 Stunden je Befehl (Entscheidung 10)
 *   MOWER_CONTROL          hoechstens 24 Stunden je Befehl
 *   POWER_SOCKET_CONTROL   hoechstens 24 Stunden je Befehl; "dauerhaft" gibt es
 *                          nur ueber den eigenen Befehl START_OVERRIDE, nicht
 *                          ueber eine grosse Zahl
 *
 * Ohne Angabe bleibt es bei 3600 s (webfrontend/html/index.php).
 */
function gardena_sekunden_grenzen()
{
    return array(
        'MOWER_CONTROL' => 86400,
        'VALVE_CONTROL' => 10800,
        'POWER_SOCKET_CONTROL' => 86400,
    );
}

function gardena_sekunden_grenze($type)
{
    $g = gardena_sekunden_grenzen();
    return isset($g[(string) $type]) ? (int) $g[(string) $type] : 0;
}

/**
 * Sprachschluessel (Abschnitt LOX) der Bedeutung je Befehl - fuer die
 * Befehlstabelle im Reiter "Einbindung in Loxone" (1.2.11, O6). Bis 1.2.10
 * war die Tabelle von Hand geschrieben und nannte fuer die Steckdose keinen
 * Ausschaltbefehl, obwohl der Endpunkt ihn annimmt (oberflaeche Befund B10).
 * Ein Befehl aus gardena_befehle() ohne Eintrag hier faellt im Reiter Test auf.
 */
function gardena_befehl_texte()
{
    return array(
        'MOWER_CONTROL' => array(
            'START_SECONDS_TO_OVERRIDE' => 'C_MOWER_START',
            'START_DONT_OVERRIDE' => 'C_MOWER_DONT',
            'PARK_UNTIL_NEXT_TASK' => 'C_MOWER_PARK_NEXT',
            'PARK_UNTIL_FURTHER_NOTICE' => 'C_MOWER_PARK_FURTHER',
        ),
        'VALVE_CONTROL' => array(
            'START_SECONDS_TO_OVERRIDE' => 'C_VALVE_START',
            'STOP_UNTIL_NEXT_TASK' => 'C_VALVE_STOP',
            'PAUSE' => 'C_VALVE_PAUSE',
            'UNPAUSE' => 'C_VALVE_UNPAUSE',
        ),
        'POWER_SOCKET_CONTROL' => array(
            'START_SECONDS_TO_OVERRIDE' => 'C_SOCKET_START',
            'START_OVERRIDE' => 'C_SOCKET_OVERRIDE',
            'STOP_UNTIL_NEXT_TASK' => 'C_SOCKET_STOP',
        ),
    );
}

/* ==================================================================
 * Zustaende als Zahl (seit 1.2.19, Welle Bild 20, Entwurf ga E4 - vom
 * Hausherrn am 18.10.2026 bestaetigt)
 *
 * Die Wolke liefert activity, state und rfLinkState als TEXT. Ein
 * Analogeingang in Loxone liest daraus 0 - ob der Maeher maeht, das Ventil
 * giesst oder die Steckdose an ist, liess sich in Loxone nicht auswerten.
 * Bis 1.2.18 stellte die README "Zustaende als Zahl" zurueck, weil die
 * vollstaendige Werteliste nicht gemessen ist. Deshalb NUR zweiwertige
 * Felder nach der Regel "1 bei bekanntem Wert, sonst 0": eine unbekannte
 * Taetigkeit kann nie faelschlich "maeht" oder "an" sagen.
 *
 *   COMMON.online          1 = rfLinkState ONLINE
 *   MOWER.maeht            1 = activity OK_CUTTING, OK_CUTTING_TIMER_OVERRIDDEN
 *   MOWER.station          1 = activity beginnt mit PARKED_ oder ist OK_CHARGING
 *   VALVE.offen            1 = activity MANUAL_WATERING, SCHEDULED_WATERING
 *                              (dieselbe Zuordnung wie OFFEN der Ventil-Schnittstelle)
 *   POWER_SOCKET.an        1 = activity FOREVER_ON, TIME_LIMITED_ON, SCHEDULED_ON
 *   <MOWER|VALVE|POWER_SOCKET>.stoerung   1 = state ERROR (wie die Ansage)
 *
 * Belegt im Code sind die VALVE- und die state-Zuordnung; die Werte von
 * rfLinkState und der MOWER-/POWER_SOCKET-activity stammen aus der
 * Schnittstellenbeschreibung, NICHT aus einer Messung. Gross/klein und
 * Leerraum zaehlen nicht (wie gardena_ansage_wert()).
 *
 * Fehlt der Quelltext in der Antwort, fehlt auch das Feld. Ist er ohne Wert
 * (null), ist das Feld ohne Wert - es geht hinaus wie jeder fehlende Wert
 * (seit 1.2.21 auf beiden Wegen 0, gardena_fehlwert(); bis 1.2.20 MQTT "-", UDP
 * nichts - gardena_wert_senden()). Liefert die Wolke selbst
 * ein Attribut gleichen Namens, bleibt es ihres: bestehende Themen aendern
 * sich nie. Gebildet beim Sammeln in gardenaMain.php; aus derselben Funktion
 * lesen die Vorlagen und die Themenliste im Reiter MQTT.
 * ================================================================== */

/** Die Namen der abgeleiteten Zahlenfelder (fuer Retain-Tabelle und Vorlagengrenzen). */
function gardena_zahlen_felder()
{
    return array('online', 'maeht', 'station', 'offen', 'an', 'stoerung');
}

/**
 * Die Zahlenfelder eines Dienstes: array(Feld => 1|0|null). $attrs wie im
 * Abbild (Attribut => array('value' => ...)).
 */
function gardena_zahlen_ableiten($dienst, $attrs)
{
    // Feld => array(Quellattribut, Werte fuer 1, Praefix fuer 1)
    $regeln = array(
        'COMMON'       => array('online'   => array('rfLinkState', array('ONLINE'), '')),
        'MOWER'        => array('maeht'    => array('activity', array('OK_CUTTING', 'OK_CUTTING_TIMER_OVERRIDDEN'), ''),
                                'station'  => array('activity', array('OK_CHARGING'), 'PARKED_'),
                                'stoerung' => array('state', array('ERROR'), '')),
        'VALVE'        => array('offen'    => array('activity', array('MANUAL_WATERING', 'SCHEDULED_WATERING'), ''),
                                'stoerung' => array('state', array('ERROR'), '')),
        'POWER_SOCKET' => array('an'       => array('activity', array('FOREVER_ON', 'TIME_LIMITED_ON', 'SCHEDULED_ON'), ''),
                                'stoerung' => array('state', array('ERROR'), '')),
    );
    $aus = array();
    if (!is_array($attrs) || !isset($regeln[(string) $dienst])) { return $aus; }
    foreach ($regeln[(string) $dienst] as $feld => $r) {
        // Ein eigenes Attribut der Wolke gleichen Namens bleibt unangetastet.
        if (array_key_exists($feld, $attrs)) { continue; }
        if (!isset($attrs[$r[0]]) || !is_array($attrs[$r[0]]) || !array_key_exists('value', $attrs[$r[0]])) {
            continue;
        }
        $v = $attrs[$r[0]]['value'];
        if (gardena_wert_fehlt($v)) { $aus[$feld] = null; continue; }
        $t = is_scalar($v) ? strtoupper(trim((string) $v)) : '';
        $aus[$feld] = (in_array($t, $r[1], true) || ($r[2] !== '' && strpos($t, $r[2]) === 0)) ? 1 : 0;
    }
    return $aus;
}

/** Die Attribute eines Dienstes samt Zahlenfeldern dahinter (fuer Vorlagen und Themenliste). */
function gardena_mit_zahlen($dienst, $attrs)
{
    if (!is_array($attrs)) { return $attrs; }
    foreach (gardena_zahlen_ableiten($dienst, $attrs) as $feld => $wert) {
        $attrs[$feld] = array('value' => $wert, 'timestamp' => '');
    }
    return $attrs;
}

/**
 * Feste deutsche Titel der Steuervorlage je type und cmd (seit 1.2.19, E11;
 * Sprachregel 13.10.2026). Wortgleich mit dem deutschen [LOX] VO_*, das weiter
 * den Kommentar je Befehl liefert. Die Baustein-Seiten im Reiter Einbindung
 * rechnen ihre Befehlsnamen aus derselben Tabelle.
 */
function gardena_vo_titel()
{
    return array(
        'MOWER_CONTROL' => array(
            'START_SECONDS_TO_OVERRIDE' => "m\u{e4}hen (1 h)",
            'START_DONT_OVERRIDE' => "Zeitplan folgen",
            'PARK_UNTIL_NEXT_TASK' => "parken bis n\u{e4}chste Zeit",
            'PARK_UNTIL_FURTHER_NOTICE' => "parken bis auf Widerruf",
        ),
        'VALVE_CONTROL' => array(
            'START_SECONDS_TO_OVERRIDE' => "bew\u{e4}ssern (30 min)",
            'STOP_UNTIL_NEXT_TASK' => "stoppen bis n\u{e4}chste Zeit",
            'PAUSE' => "Pause",
            'UNPAUSE' => "Pause beenden",
        ),
        'POWER_SOCKET_CONTROL' => array(
            'START_SECONDS_TO_OVERRIDE' => "einschalten (1 h)",
            'START_OVERRIDE' => "einschalten (dauerhaft)",
            'STOP_UNTIL_NEXT_TASK' => "ausschalten",
        ),
    );
}

/** Der Behaelter der Steuervorlage - fest deutsch (seit 1.2.19, E11; bis 1.2.18 [LOX] VO_TITEL). */
function gardena_vo_behaelter()
{
    return 'Gardena steuern (LoxBerry-Plugin)';
}

/**
 * Grenzen und Einheiten der Eingangsvorlagen (MQTT und UDP): Attribut =>
 * array(MinVal, MaxVal, Einheit). Seit 1.2.19 (E12) auch fuer Bodenfeuchte,
 * Temperaturen, Helligkeit, Betriebsstunden und die Zahlenfelder; bis 1.2.18
 * nur Batterie und Funk, alles andere -1000000...1000000 mit <v.1>
 * (Betriebsstunden zeigten eine Nachkommastelle). MaxVal ist in Loxone eine
 * Pruefgrenze - ein Wert darueber wird 0 (Regeln/07) -, die Grenzen sind
 * deshalb weit. Nur neu eingelesene Vorlagen.
 *
 * Seit 1.2.21 (Gruppe 5 / MQTT, Entwurf ga 2.3): MinVal traegt den Fehlwert - -1 bei Batterie, Funk,
 * Bodenfeuchte, Helligkeit und Betriebsstunden, -999 bei Boden- und Lufttemperatur (bis 1.2.20: 0 bzw. -50).
 * gardena_fehlwert() liest ihn von hier; Loxone schneidet ihn so nicht ab (Regeln/07).
 */
function gardena_vorlage_grenzen()
{
    $g = array(
        'batteryLevel'       => array('-1', '100', '<v.0> %'),
        'rfLinkLevel'        => array('-1', '100', '<v.0> %'),
        'soilHumidity'       => array('-1', '100', '<v.0> %'),
        'soilTemperature'    => array('-999', '80', "<v.1> \u{b0}C"),
        'ambientTemperature' => array('-999', '80', "<v.1> \u{b0}C"),
        'lightIntensity'     => array('-1', '200000', '<v.0> lx'),
        'operatingHours'     => array('-1', '1000000', '<v.0> h'),
    );
    foreach (gardena_zahlen_felder() as $f) { $g[$f] = array('0', '1', '<v.0>'); }
    return $g;
}

/* ==================================================================
 * Die Loxone-Vorlagen (seit 1.2.19 hier, Welle Bild 20 E10; bis 1.2.18 in
 * webfrontend/htmlauth/index.php). Verhalten gleich bis auf E4/E11/E12.
 * ================================================================== */

/**
 * Die Zahlenwerte des Lebenszeichens fuer BEIDE Eingangsvorlagen - Name =>
 * array(MinVal, MaxVal, Einheit). Eine Liste, damit MQTT- und UDP-Vorlage
 * nicht auseinanderlaufen. 'fehler' ist Text und fehlt deshalb.
 *
 * MaxVal ist in Loxone eine Pruefgrenze: ein Wert darueber wird zu 0
 * (Regeln/07). 'ts' ist Unix-Zeit (heute rund 1,79 Milliarden), die Grenze
 * 4 Milliarden reicht bis ins Jahr 2096.
 */
function gardena_lz_vorlage()
{
    return array(
        'ok'          => array('0', '1', '<v.0>'),
        'zeitstempel' => array('0', '2000000000', '<v.0>'),
        'werte'       => array('0', '100000', '<v.0>'),
        'ts'          => array('0', '4000000000', '<v.0>'),
        'zaehler'     => array('0', '999', '<v.0>'),
    );
}

/* gardena_vorlage() (VI_gardena.xml, Virtueller HTTP-Eingang mit http://localhost nach dem
 * Heimkino-Kunstgriff) ist seit 1.2.21 (Gruppe 5 / MQTT, Entwurf ga E9) entfallen: die Werte
 * kommen ueber das MQTT-Gateway, ihre Namen zeigt die Namenstabelle (gardena_mqtt_namen()). */
/**
 * Ein Kommentar einer Vorlage wird in Loxone Config zum Kachelnamen - hoechstens
 * 40 Zeichen (1.2.11, O7; Regeln/07). Zuerst "attribut Geraet (TYP)", passt das
 * nicht, "attribut Geraet", sonst auf 39 Zeichen und ein Auslassungszeichen.
 * UTF-8-sicher ohne mbstring (die Erweiterung ist nicht zugesichert).
 */
function gardena_kurz($attr, $geraet, $typ)
{
    $zeichen = function ($s) { return preg_match_all('/./us', (string) $s); };
    $voll = $attr . ' ' . $geraet . ' (' . $typ . ')';
    if ($zeichen($voll) <= 40) { return $voll; }
    $kurz = $attr . ' ' . $geraet;
    if ($zeichen($kurz) <= 40) { return $kurz; }
    preg_match('/^.{0,39}/us', $kurz, $m);
    return (isset($m[0]) ? $m[0] : '') . "\u{2026}";
}

/**
 * Vorlage fuer den UDP-Weg (VirtualInUdp).
 *
 * Bis 1.2.0 gab es sie nicht: das Plugin bot UDP als gleichwertigen Weg an,
 * die Vorlage erzeugte aber nur die MQTT-Fassung. Wer UDP waehlte, legte
 * weiterhin jeden Eingang von Hand an.
 *
 * Aufbau, Attributreihenfolge und Zeilenenden sind gegen die massgebliche
 * Ausfuhr aus Loxone Config vom 12.08.2026 gemessen
 * ("VIU_Wetter Loxberry W4L ..._Test.xml"): Wurzel VirtualInUdp mit
 * HintText, Title, Comment, Address, Port; als erstes Kindelement
 * <Info templateType="1" .../> - templateType 1 ist der UDP-Eingang, 2 der
 * HTTP-Eingang, 3 der Ausgang. Je Kindelement die Reihenfolge Title,
 * Comment, Address, Check, Signed, Analog, SourceValLow, DestValLow,
 * SourceValHigh, DestValHigh, DefVal, MinVal, MaxVal, Unit, HintText.
 *
 * Der Check-Ausdruck muss zu dem passen, was gardena_wert_senden() wirklich
 * schickt: SERVICE.Geraetename.attribut:wert - und zwar mit dem ROHEN
 * Geraetenamen, denn anders als beim MQTT-Thema wird er fuer UDP nicht
 * umgeschrieben.
 *
 * Seit 1.2.19 (E10) in bin/functions.inc.php; Kommentar ohne Erzeugungsdatum,
 * Grenzen aus gardena_vorlage_grenzen() (E12), die Zahlenfelder mit (E4).
 */
function gardena_vorlage_udp($cachefile, $port, $eigene_ip, $ausgenommen = array())
{
    $cache = json_decode((string) @file_get_contents($cachefile), true);
    $crlf = "\r\n";
    $x = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8'); };
    $o  = '<?xml version="1.0" encoding="utf-8"?>' . $crlf;
    $o .= '<VirtualInUdp HintText="" Title="' . $x(gardena_t('LOX.VIU_TITEL')) . '" Comment="'
        . $x(gardena_t('LOX.VIU_KOMMENTAR')) . '" Address="'
        . $x($eigene_ip) . '" Port="' . (int) $port . '">' . $crlf;
    $o .= "\t" . '<Info templateType="1" minVersion="17010727"/>' . $crlf;
    // Seit 1.2.19 dieselben Grenzen wie die MQTT-Vorlage (gardena_vorlage_grenzen(), E12).
    $grenzen = gardena_vorlage_grenzen();
    if (is_array($cache) && !empty($cache['locations'])) {
        foreach ($cache['locations'] as $loc) {
            if (empty($loc['devices']) || !is_array($loc['devices'])) { continue; }
            foreach ($loc['devices'] as $devId => $dev) {
                $devName = isset($dev['name']) && $dev['name'] !== '' ? $dev['name'] : $devId;
                /* Ausgenommene Geraete gehoeren NICHT in die Vorlage.
                 * Bis 1.2.5 legte sie fuer sie virtuelle Eingaenge an, die der
                 * Dienst nie bedient - sie blieben auf DefVal="0" stehen, und
                 * in Loxone sieht das aus wie ein gemessener Wert. (Die
                 * Vorlage der Virtuellen AUSGAENGE behaelt sie: die Ausnahme
                 * betrifft nur das Senden, geschaltet wird weiterhin.) */
                if (in_array((string) $devName, $ausgenommen, true)
                    || in_array((string) $devId, $ausgenommen, true)) { continue; }
                if (empty($dev['services']) || !is_array($dev['services'])) { continue; }
                foreach ($dev['services'] as $type => $attrs) {
                    if (!is_array($attrs)) { continue; }
                    // Seit 1.2.19 (E4) mit den abgeleiteten Zahlenfeldern hinter den Werten des Dienstes.
                    foreach (gardena_mit_zahlen($type, $attrs) as $attrName => $attr) {
                        if ($attrName === '_service_id' || !is_array($attr) || !array_key_exists('value', $attr)) { continue; }
                        $value = $attr['value'];
                        if (is_bool($value)) { $value = $value ? 1 : 0; }
                        if (!is_numeric($value)) { continue; }
                        $g = isset($grenzen[$attrName]) ? $grenzen[$attrName] : array('-1000000', '1000000', '<v.1>');
                        $o .= "\t" . '<VirtualInUdpCmd Title="' . $x($devName . ' ' . $attrName) . '" ';
                        $o .= 'Comment="' . $x(gardena_kurz($attrName, $devName, $type)) . '" Address="" ';
                        /* Der Suchtext kommt aus DERSELBEN Funktion wie die
                         * gesendete Zeile (bin/functions.inc.php). Bis 1.2.5
                         * baute die Vorlage ihn selbst zusammen und liess dabei
                         * Mehrfachleerzeichen und Tabulatoren stehen, die der
                         * Sender zusammenfallen laesst - bei einem
                         * Geraetenamen mit zwei Leerzeichen traf der Suchtext
                         * nie, und der Eingang blieb auf DefVal="0" stehen. */
                        $o .= 'Check="' . $x(gardena_udp_zeile($type, $devName, $attrName)) . '" ';
                        $o .= 'Signed="true" Analog="true" SourceValLow="0" DestValLow="0" SourceValHigh="1" DestValHigh="1" DefVal="0" MinVal="'
                            . $g[0] . '" MaxVal="' . $g[1] . '" Unit="' . $x($g[2]) . '" HintText=""/>' . $crlf;
                    }
                }
            }
        }
    }
    /* Das Lebenszeichen auch hier. Bis 1.2.7 stand es nur in der MQTT-Vorlage
     * (seit 1.2.6); wer den UDP-Weg nahm, musste die Eingaenge der
     * Ausfallerkennung weiter von Hand anlegen. Suchtext aus derselben
     * Funktion wie die gesendete Zeile. 'fehler' bleibt draussen: Text. */
    foreach (gardena_lz_vorlage() as $gl_name => $gl_g) {
        $o .= "	" . '<VirtualInUdpCmd Title="' . $x('Gardena ' . $gl_name) . '" ';
        $o .= 'Comment="' . $x(gardena_t('LOX.LZK_' . strtoupper($gl_name))) . '" Address="" ';
        $o .= 'Check="' . $x(gardena_udp_zeile('STATUS', 'Plugin', $gl_name)) . '" ';
        $o .= 'Signed="true" Analog="true" SourceValLow="0" DestValLow="0" SourceValHigh="1" DestValHigh="1" DefVal="0" MinVal="'
            . $gl_g[0] . '" MaxVal="' . $gl_g[1] . '" Unit="' . $x($gl_g[2]) . '" HintText=""/>' . $crlf;
    }
    $o .= '</VirtualInUdp>' . $crlf;
    return array('VI_gardena_udp.xml', $o);
}

/** VO-Vorlage (Steuerbefehle) nach dem Heimkino/Robonect-Muster:
 *  templateType 3, Token eingesetzt. Geraete und ihre Art stammen aus dem
 *  Abbild (devices_cache.json), die Befehle aus der Tabelle im
 *  Einbindungs-Reiter - nichts ist geraten.
 *
 *  Seit 1.2.19 (Welle Bild 20, E11; Sprachregel 13.10.2026, Regeln/07 "Sprache
 *  einer Loxone-Vorlage"): Behaelter- und Befehlstitel fest deutsch
 *  (gardena_vo_behaelter(), gardena_vo_titel()), der Kommentar je Befehl
 *  traegt den Text aus [LOX] VO_* in der Sprache der Oberflaeche. Bis 1.2.18
 *  kamen die Titel aus der Sprachdatei: eine englische Oberflaeche legte
 *  "Gardena control (LoxBerry plugin)" und "Maehroboter mow (1 h)" an, und
 *  Baustein-Liste, Bild und Musterprojekt passten nicht mehr. Config benennt
 *  Importiertes nicht um: bestehende Projekte behalten ihre Namen. In
 *  bin/functions.inc.php seit 1.2.19 (E10). */
function gardena_vorlage_vo($cachefile, $token, $ordner)
{
    $host = isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== ''
        ? preg_replace('/[^A-Za-z0-9\.\-:]/', '', (string) $_SERVER['HTTP_HOST'])
        : (gethostname() ?: 'loxberry');
    /* Der Ordnername kommt vom Aufrufer, nicht aus einem Rueckfallwert.
     *
     * Bis 1.2.0 stand hier
     *
     *     $ordner = getenv('LBPPLUGINDIR') ?: 'gardena';
     *
     * Der Rueckfall konnte NIE stimmen: die plugin.cfg legt
     * FOLDER=gardenasmartsystem fest. Griff er - ob LBPPLUGINDIR im
     * Apache-Prozess gesetzt ist, war nie gemessen -, trugen alle Befehle
     * der heruntergeladenen Vorlage /plugins/gardena/index.php und liefen
     * auf 404, waehrend die Oberflaeche daneben die richtige Adresse
     * anzeigte. Ein Virtueller Ausgang wertet die Antwort nicht aus; der
     * Ausfall waere still geblieben.
     *
     * Jetzt gibt es fuer die Angabe genau eine Quelle ($gordner weiter
     * unten), und Anzeige wie Vorlage benutzen sie gemeinsam. */
    $ordner = (string) $ordner;
    $basis = '/plugins/' . $ordner . '/index.php?action=command&token=' . rawurlencode((string) $token);
    $cache = json_decode((string) @file_get_contents($cachefile), true);
    $crlf = "\r\n";
    $o = '<?xml version="1.0" encoding="utf-8"?>' . $crlf;
    $o .= '<VirtualOut HintText="" Title="' . htmlspecialchars(gardena_vo_behaelter(), ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8')
        . '" Comment="' . htmlspecialchars(sprintf(gardena_t('LOX.VO_KOMMENTAR'), $ordner), ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8')
        . '" Address="http://' . htmlspecialchars($host, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8') . '" CmdInit="" CloseAfterSend="true" CmdSep="">' . $crlf;
    $o .= "\t" . '<Info templateType="3" minVersion="17010727"/>' . $crlf;
    /*
     * Die Befehle kommen aus gardena_befehle() - derselben Liste, gegen die
     * der Endpunkt prueft (1.2.11, O6). Bis 1.2.10 stand hier eine eigene
     * Liste, und die Steckdose liess sich nur einschalten, nicht aus
     * (oberflaeche Befund B10). Die Titel kommen seit 1.2.19 aus der festen
     * deutschen Tabelle gardena_vo_titel() (E11), der Kommentar aus den
     * Sprachdateien (O7): ein geaenderter Titel legt bei einem erneuten
     * Import neue Bausteine an.
     */
    $dienst_zu = array('MOWER_CONTROL' => 'MOWER', 'VALVE_CONTROL' => 'VALVE', 'POWER_SOCKET_CONTROL' => 'POWER_SOCKET');
    $sek = array('MOWER_CONTROL' => 3600, 'VALVE_CONTROL' => 1800, 'POWER_SOCKET_CONTROL' => 3600);
    $texte = gardena_befehl_texte();
    $titel_de = gardena_vo_titel();
    $befehle = array();
    foreach (gardena_befehle() as $typ => $cmds) {
        if (!isset($dienst_zu[$typ])) { continue; }
        foreach ($cmds as $cmd) {
            $schl = isset($texte[$typ][$cmd]) ? 'LOX.VO_' . substr($texte[$typ][$cmd], 2) : '';
            $titel = isset($titel_de[$typ][$cmd]) ? $titel_de[$typ][$cmd] : $cmd;
            $kommentar = ($schl !== '') ? gardena_t($schl) : '';
            $teil = ($cmd === 'START_SECONDS_TO_OVERRIDE') ? $cmd . '&seconds=' . $sek[$typ] : $cmd;
            $befehle[$dienst_zu[$typ]][] = array($titel, $typ, $teil, $kommentar);
        }
    }
    if (is_array($cache) && !empty($cache['locations'])) {
        foreach ($cache['locations'] as $loc) {
            if (empty($loc['devices']) || !is_array($loc['devices'])) { continue; }
            foreach ($loc['devices'] as $devId => $dev) {
                $devName = isset($dev['name']) && $dev['name'] !== '' ? $dev['name'] : $devId;
                $dienste = isset($dev['services']) && is_array($dev['services']) ? array_keys($dev['services']) : array();
                foreach ($befehle as $dienst => $liste) {
                    // VALVE trifft auch VALVE_SET nicht - nur echte Ventile.
                    if (!in_array($dienst, $dienste, true)) { continue; }
                    foreach ($liste as $b) {
                        $adr = $basis . '&device=' . rawurlencode($devName) . '&type=' . $b[1] . '&cmd=' . $b[2];
                        $o .= "\t" . '<VirtualOutCmd Title="' . htmlspecialchars($devName . ' ' . $b[0], ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8')
                            . '" Comment="' . htmlspecialchars($b[3], ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8')
                            . '" CmdOnMethod="GET" CmdOffMethod="GET" ';
                        $o .= 'CmdOn="' . htmlspecialchars($adr, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8') . '" ';
                        $o .= 'CmdOnHTTP="" CmdOnPost="" CmdOff="" CmdOffHTTP="" CmdOffPost="" CmdAnswer="" ';
                        $o .= 'Analog="false" Repeat="0" RepeatRate="0" HintText=""/>' . $crlf;
                    }
                }
            }
        }
    }
    $o .= '</VirtualOut>' . $crlf;
    return array('VQ_gardena_steuern.xml', $o);
}


/* ==================================================================
 * Bremsen fuer Ausloeser aus Loxone (seit 1.2.8)
 *
 * Regeln/03: "Jeder Ausloeser, den eine fremde Anlage bedient, braucht eine
 * Bremse im Plugin - der Takt allein schuetzt nicht." Bis 1.2.7 hatte der
 * Endpunkt keine: ein flatternder Baustein am Virtuellen Ausgang (ein
 * Impulsgeber am falschen Eingang genuegt) loeste mit ?action=refresh JEDE
 * Sekunde einen vollstaendigen Abruf aus, mit ?action=command jede Sekunde
 * einen Befehl - beides zaehlt gegen das Kontingent der Husqvarna-API, und
 * ?action=command las nicht einmal die Abrufsperre nach HTTP 429.
 *
 * Die beiden Grenzen sind FEST, nicht einstellbar: ein neuer Schluessel in
 * gardena_vorgaben() machte jede Sicherungsdatei aus 1.2.7 unvollstaendig,
 * und die wird seit dem 07.09.2026 abgewiesen. Die Werte stehen in der
 * Oberflaeche (Reiter Einbindung in Loxone).
 * ================================================================== */

/** Mindestabstand eines Sofortabrufs zum letzten Lauf, in Sekunden. */
function gardena_bremse_abruf_s() { return 60; }

/** Hoechstzahl schaltender Befehle je Stunde. */
function gardena_bremse_befehle_h() { return 30; }

/**
 * Laeuft eine Abrufsperre nach HTTP 429? Rueckgabe: Unix-Zeit des Endes
 * oder 0.
 */
function gardena_sperre_bis($cfgdir)
{
    $st = gardena_status_lesen($cfgdir);
    $bis = (int) $st['sperre_bis'];
    return ($bis > time()) ? $bis : 0;
}

/**
 * Nach HTTP 429 die Ruecknahme festhalten - fuer Dienst UND Endpunkt.
 *
 * Retry-After wird genommen, wenn die Gegenstelle sie mitschickt. Fehlt sie,
 * wird eine Stunde gewartet - eine Zahl, die NICHT gemessen ist und deshalb
 * bewusst grob gewaehlt ist: lieber eine Stunde zu lange warten als die
 * Sperre zu verlaengern. Bis 1.2.7 stand diese Funktion nur in
 * gardenaMain.php; ein 429 auf einen Befehl blieb unvermerkt.
 */
function gardena_kontingent_vermerken($cfgdir, $retry_after)
{
    $warte = ((int) $retry_after > 0) ? (int) $retry_after : 3600;
    if ($warte > 86400) { $warte = 86400; }
    gardena_status_schreiben($cfgdir, array('sperre_bis' => time() + $warte));
    gardena_log('CRIT', 'Das Abrufkontingent der Husqvarna-API ist erschoepft (HTTP 429). '
        . 'Bis ' . date('H:i', time() + $warte) . ' wird nicht mehr abgerufen. '
        . 'Der Abstand laesst sich in der Plugin-Oberflaeche strecken.');
    return time() + $warte;
}

/**
 * Darf jetzt ein Befehl hinaus? Zaehlt ihn, wenn ja.
 *
 * Der Merker liegt im Protokollordner (RAM-Scheibe): nach einem Neustart
 * beginnt die Stunde von vorn - das ist in Ordnung, die Bremse soll ein
 * Flattern abfangen, keine Buchhaltung sein.
 *
 * Rueckgabe: 0 = erlaubt, -1 = der Merker ist nicht nutzbar (abweisen),
 * sonst die Zahl der Befehle in der letzten Stunde.
 *
 * Die Bremse faellt GESCHLOSSEN aus (1.2.11, C2; Regeln/05 "ein Schutz faellt
 * geschlossen aus"). Bis 1.2.10 hiess ein fehlender Protokollordner oder ein
 * nicht zu oeffnender Merker "erlaubt": mit dem Merker als Ordner gingen 32
 * von 32 Befehlen an die Wolke, ohne eine Protokollzeile (in WSL gemessen,
 * Durchgang 29.09.2026, code Befund 2).
 */
function gardena_bremse_befehl()
{
    $f = gardena_log_datei('gardena_befehle.merker');
    if ($f === '') { return -1; }
    $fh = @fopen($f, 'c+');
    if (!$fh) { return -1; }
    if (!flock($fh, LOCK_EX)) { fclose($fh); return -1; }
    $roh = stream_get_contents($fh);
    $liste = json_decode((string) $roh, true);
    if (!is_array($liste)) { $liste = array(); }
    $grenze = time() - 3600;
    $jung = array();
    foreach ($liste as $t) { if ((int) $t > $grenze) { $jung[] = (int) $t; } }
    $zu_viele = count($jung) >= gardena_bremse_befehle_h();
    if (!$zu_viele) { $jung[] = time(); }
    $js = json_encode($jung);
    $geschrieben = ftruncate($fh, 0) && rewind($fh) && @fwrite($fh, $js) === strlen($js);
    flock($fh, LOCK_UN);
    fclose($fh);
    if (!$geschrieben) { return -1; }
    return $zu_viele ? count($jung) : 0;
}

/* ==================================================================
 * Gleichwert-Unterdrueckung fuer Ventil- und Steckdosen-Sollwerte (1.2.13,
 * X-7; Entscheidung 19 vom 01.10.2026; Vorbild EVCC 0.9.37 und Marstek
 * 1.1.19; Steckdose seit 1.2.14, Gardena-x7s)
 *
 * Loxone sendet nach einem Neustart und aus Formelgliedern oft denselben
 * Befehl in Serie, und eine Bewaesserung, die eine Antwort verliert, fragt
 * nach. Bis 1.2.12 ging jeder davon an die Husqvarna-Wolke und zaehlte gegen
 * deren Kontingent und gegen die 30 Befehle je Stunde. Jetzt gilt fuer die
 * Ventilbefehle (VALVE_CONTROL - ueber ?action=command ebenso wie ueber die
 * Schnittstelle der Bewaesserung) und die Steckdose (POWER_SOCKET_CONTROL,
 * ueber ?action=command): derselbe Befehl mit derselben Dauer an denselben
 * Dienst innerhalb von 60 s geht nicht erneut hinaus, die Antwort sagt
 * UNVERAENDERT=1. Ein anderer Befehl geht sofort hinaus - kein
 * zusaetzliches 429. Der Maeher ist nicht betroffen: seine Befehle sind
 * Auftraege an ein Geraet, das seinen Zustand selbst wechselt (es parkt
 * zum Laden, bei Regen, nach dem Zeitplan) - ein zweites START binnen
 * 60 s ist dort kein Echo, sondern oft genau der gewollte neue Auftrag.
 *
 * Der Merker liegt im Protokollordner (RAM-Scheibe), wird unter flock
 * gefuehrt und faellt GESCHLOSSEN aus: laesst er sich nicht oeffnen, wird
 * der Befehl mit 503 abgewiesen. Gemerkt wird nur ein Befehl, den die
 * Wolke angenommen hat. Die Sperre bleibt bis zum Ende des Befehls gehalten;
 * zwei gleichzeitige Befehle laufen nacheinander, und der zweite sieht den
 * ersten. Geoeffnet wird mit close-on-exec (Modus 'e', seit 1.2.14): ein
 * Kindprozess erbt den gesperrten Zeiger nicht und kann die Sperre nicht
 * ueber das Ende des Befehls hinaus halten (unter Windows wirkungslos und
 * unschaedlich).
 * ================================================================== */

/** Fenster der Gleichwert-Unterdrueckung in Sekunden. */
function gardena_gleichwert_s() { return 60; }

/**
 * Gilt die Gleichwert-Unterdrueckung fuer diesen Befehlstyp? Ventil und
 * Steckdose (Sollwerte nach Entscheidung 19), nicht der Maeher.
 */
function gardena_gleichwert_gilt($type)
{
    return in_array((string) $type, array('VALVE_CONTROL', 'POWER_SOCKET_CONTROL'), true);
}

/** Der Wert, unter dem ein Ventilbefehl gemerkt wird: Befehl und Dauer. */
function gardena_gleichwert_wert($cmd, $seconds)
{
    return (string) $cmd . ($seconds !== null ? '|' . (int) $seconds : '');
}

/**
 * Den Merker oeffnen und sperren. Rueckgabe: array('fh' => Zeiger,
 * 'daten' => Feld) oder null (nicht nutzbar - der Befehl wird abgewiesen).
 */
function gardena_gleichwert_oeffnen()
{
    $f = gardena_log_datei('gardena_gleichwert.merker');
    if ($f === '') { return null; }
    clearstatcache(true, $f);
    if (file_exists($f) && !is_file($f)) { return null; }
    $fh = @fopen($f, 'c+e');
    if ($fh === false) { return null; }
    if (!flock($fh, LOCK_EX)) { fclose($fh); return null; }
    $d = json_decode((string) stream_get_contents($fh), true);
    if (!is_array($d)) { $d = array(); }
    // Eintraege aelter als eine Stunde fallen weg, einer aus der Zukunft
    // (Uhrsprung) ebenso - er sagt nichts.
    $jetzt = time();
    foreach ($d as $k => $e) {
        if (!is_array($e) || !isset($e['t'], $e['w']) || (int) $e['t'] < $jetzt - 3600 || (int) $e['t'] > $jetzt + 5) {
            unset($d[$k]);
        }
    }
    return array('fh' => $fh, 'daten' => $d);
}

/** Sekunden seit demselben Befehl an denselben Dienst, oder -1 (anderer Befehl oder laenger her). */
function gardena_gleichwert_seit($m, $dienst, $wert)
{
    $dienst = (string) $dienst;
    if (!is_array($m) || !isset($m['daten'][$dienst]) || !is_array($m['daten'][$dienst])) { return -1; }
    $e = $m['daten'][$dienst];
    if (!isset($e['w']) || (string) $e['w'] !== (string) $wert) { return -1; }
    $seit = time() - (int) $e['t'];
    return ($seit >= 0 && $seit < gardena_gleichwert_s()) ? $seit : -1;
}

/**
 * Die Sperre freigeben; mit $dienst vorher den angenommenen Befehl merken.
 * Scheitert das Schreiben, wirkt der Befehl trotzdem - die Protokollzeile
 * sagt es.
 */
function gardena_gleichwert_schliessen($m, $dienst = null, $wert = null)
{
    if (!is_array($m) || !isset($m['fh']) || !is_resource($m['fh'])) { return false; }
    $ok = true;
    if ($dienst !== null) {
        $m['daten'][(string) $dienst] = array('w' => (string) $wert, 't' => time());
        $js = (string) json_encode($m['daten']);
        $ok = ftruncate($m['fh'], 0) && rewind($m['fh']) && @fwrite($m['fh'], $js) === strlen($js)
            && fflush($m['fh']);
        if (!$ok) {
            gardena_log_gebremst('gleichwert_schreiben', 'ERR', 'Der Merker der Gleichwert-Unterdrueckung ('
                . gardena_log_datei('gardena_gleichwert.merker') . ') liess sich nicht schreiben - derselbe '
                . 'Befehl geht beim naechsten Mal erneut hinaus.');
        }
    }
    flock($m['fh'], LOCK_UN);
    fclose($m['fh']);
    return $ok;
}

/**
 * Nur lesen: der zuletzt angenommene Befehl an einen Dienst -
 * array('w' => Wert, 't' => Zeit), array('w' => 'BELEGT') waehrend ein Befehl
 * laeuft, oder null (keiner in der letzten Stunde).
 */
function gardena_gleichwert_lesen($dienst)
{
    $dienst = (string) $dienst;
    $f = gardena_log_datei('gardena_gleichwert.merker');
    if ($f === '' || !is_file($f)) { return null; }
    $fh = @fopen($f, 'r');
    if ($fh === false) { return null; }
    if (!flock($fh, LOCK_SH | LOCK_NB)) {
        fclose($fh);
        return array('w' => 'BELEGT', 't' => time());
    }
    $d = json_decode((string) stream_get_contents($fh), true);
    flock($fh, LOCK_UN);
    fclose($fh);
    if (!is_array($d) || !isset($d[$dienst]) || !is_array($d[$dienst]) || !isset($d[$dienst]['w'], $d[$dienst]['t'])) {
        return null;
    }
    $t = (int) $d[$dienst]['t'];
    if ($t > time() + 5 || $t < time() - 3600) { return null; }
    return array('w' => (string) $d[$dienst]['w'], 't' => $t);
}

/* ==================================================================
 * Schnittstelle fuer die Bewaesserung (1.2.13, Gardena-1; ab Werk aus)
 *
 * Das Plugin Bewaesserung soll die GARDENA-Ventile direkt ansprechen
 * koennen statt ueber Loxone. Der Befehlsweg steht im Endpunkt
 * (webfrontend/html/index.php, POST action=ventil), beschrieben in der README
 * und in Pruefung-Durchgang-2026-09-29/GARDENA1_SCHNITTSTELLE.md.
 * ================================================================== */

/** Die zulaessige Hoechstdauer je Oeffnen in Minuten; 0 = die Einstellung ist unbrauchbar. */
function gardena_ventil_max_min($cfg)
{
    $v = (is_array($cfg) && isset($cfg['VENTIL_MAX_MIN']) && !is_array($cfg['VENTIL_MAX_MIN']))
        ? trim((string) $cfg['VENTIL_MAX_MIN']) : '';
    return gardena_wert_pruefen('VENTIL_MAX_MIN', $v) === '' ? (int) $v : 0;
}

/**
 * Ein Ventil im Geraete-Abbild suchen - Geraetename ohne Ruecksicht auf
 * Gross-/Kleinschreibung oder Geraetekennung, wie ?action=command.
 * Rueckgabe: array('grund' => '' | 'UNBEKANNT' | 'KEIN_VENTIL' | 'MEHRVENTIL',
 * 'dienst' => Dienstkennung, 'attr' => Attribute des VALVE-Dienstes,
 * 'mehrfach' => Zahl der VALVE-Dienste am Geraet).
 */
function gardena_ventil_suchen($cache, $frage)
{
    $erg = array('grund' => 'UNBEKANNT', 'dienst' => '', 'attr' => array(), 'mehrfach' => 1);
    if (!is_array($cache) || empty($cache['locations']) || !is_array($cache['locations'])) { return $erg; }
    foreach ($cache['locations'] as $loc) {
        if (!is_array($loc) || !isset($loc['devices']) || !is_array($loc['devices'])) { continue; }
        foreach ($loc['devices'] as $id => $dev) {
            if (!is_array($dev)) { continue; }
            $name = isset($dev['name']) ? (string) $dev['name'] : '';
            if (strcasecmp($name, (string) $frage) !== 0 && strcasecmp((string) $id, (string) $frage) !== 0) { continue; }
            if (!isset($dev['services']['VALVE']['_service_id']['value'])) {
                $erg['grund'] = 'KEIN_VENTIL';
                continue;
            }
            $n = (isset($dev['mehrfach']['VALVE']) && is_numeric($dev['mehrfach']['VALVE']))
                ? (int) $dev['mehrfach']['VALVE'] : 1;
            return array('grund' => ($n > 1) ? 'MEHRVENTIL' : '',
                'dienst' => (string) $dev['services']['VALVE']['_service_id']['value'],
                'attr' => $dev['services']['VALVE'], 'mehrfach' => $n);
        }
    }
    return $erg;
}

/** Wie viele Geraete mit einem VALVE-Dienst stehen im Abbild? */
function gardena_ventile_zahl($cache)
{
    $n = 0;
    if (!is_array($cache) || empty($cache['locations']) || !is_array($cache['locations'])) { return 0; }
    foreach ($cache['locations'] as $loc) {
        if (!is_array($loc) || !isset($loc['devices']) || !is_array($loc['devices'])) { continue; }
        foreach ($loc['devices'] as $dev) {
            if (is_array($dev) && isset($dev['services']['VALVE']['_service_id']['value'])) { $n++; }
        }
    }
    return $n;
}

/** Den letzten angemeldeten Aufruf der Schnittstelle merken (fuer den Reiter Test, ohne Token). */
function gardena_ventil_letzter_merken($befehl, $code)
{
    $f = gardena_log_datei('gardena_ventil_letzter.merker');
    if ($f === '') { return false; }
    $js = json_encode(array('t' => time(), 'befehl' => (string) $befehl, 'code' => (int) $code));
    return @file_put_contents($f, (string) $js, LOCK_EX) !== false;
}

/** Der letzte angemeldete Aufruf: array('t', 'befehl', 'code') oder null. */
function gardena_ventil_letzter_lesen()
{
    $f = gardena_log_datei('gardena_ventil_letzter.merker');
    if ($f === '' || !is_file($f)) { return null; }
    $d = json_decode((string) @file_get_contents($f), true);
    if (!is_array($d) || !isset($d['t'], $d['befehl'], $d['code'])) { return null; }
    return array('t' => (int) $d['t'], 'befehl' => (string) $d['befehl'], 'code' => (int) $d['code']);
}

/* ==================================================================
 * Geraeteliste roh (1.2.13, Gardena-a1)
 *
 * Wie die Wolke ein Geraet mit mehreren Ventilen liefert, ist nicht
 * gemessen (Entscheidung 10). Der Knopf im Reiter Test zeigt die Antwort der
 * Wolke, wie sie kommt - gekuerzt und ohne Kennungen des Kontos: jede
 * Kennung (id) wird durch einen Platzhalter ersetzt, der Teil hinter dem
 * Doppelpunkt bleibt stehen (an ihm haengt die Frage "welches Ventil"),
 * Seriennummern werden geschwaerzt, und kein Geheimnis des Plugins
 * (Application Key und Secret, beide Tokens) steht darin.
 * ================================================================== */

/** Hoechstlaenge der angezeigten Rohantwort in Bytes. */
function gardena_roh_grenze() { return 20000; }

/** Schluessel, deren Wert geschwaerzt wird. */
function gardena_roh_schwarz()
{
    return array('serial', 'serialnumber', 'serial_number', 'userid', 'user_id', 'email', 'username');
}

/** Erster Gang: alle Kennungen einsammeln (Teil vor dem Doppelpunkt). */
function gardena_roh_sammeln($x, $schluessel, &$karte)
{
    if (is_array($x)) {
        foreach ($x as $k => $v) { gardena_roh_sammeln($v, (string) $k, $karte); }
        return;
    }
    if (strtolower((string) $schluessel) === 'id' && is_string($x) && $x !== '') {
        $teile = explode(':', $x, 2);
        if (!isset($karte[$teile[0]])) { $karte[$teile[0]] = 'KENNUNG_' . (count($karte) + 1); }
    }
}

/** Zweiter Gang: Kennungen ersetzen, Schwarzliste und Geheimnisse schwaerzen. */
function gardena_roh_gang(&$x, $schluessel, $karte, $geheim)
{
    $sl = strtolower((string) $schluessel);
    $schwarz = in_array($sl, gardena_roh_schwarz(), true);
    if (is_array($x)) {
        foreach ($x as $k => &$v) {
            if ($schwarz && (string) $k === 'value' && !is_array($v)) { $v = '***'; continue; }
            gardena_roh_gang($v, (string) $k, $karte, $geheim);
        }
        unset($v);
        return;
    }
    if (!is_string($x)) { return; }
    if ($schwarz) { $x = '***'; return; }
    if ($sl === 'id') {
        $teile = explode(':', $x, 2);
        if (isset($karte[$teile[0]])) { $x = $karte[$teile[0]] . (isset($teile[1]) ? ':' . $teile[1] : ''); }
        return;
    }
    foreach ($karte as $alt => $neu) {
        if (strlen((string) $alt) >= 6 && strpos($x, (string) $alt) !== false) { $x = str_replace((string) $alt, $neu, $x); }
    }
    foreach ($geheim as $g) {
        if (strpos($x, $g) !== false) { $x = str_replace($g, '***', $x); }
    }
}

/**
 * Die Rohantwort fuer die Anzeige aufbereiten.
 * Rueckgabe: array(Text, gekuerzt?, Laenge vor dem Kuerzen in Bytes).
 */
function gardena_roh_aufbereiten($daten, array $geheim)
{
    $g = array();
    foreach ($geheim as $s) {
        if (is_string($s) && strlen($s) >= 4) { $g[] = $s; }
    }
    $karte = array();
    gardena_roh_sammeln($daten, '', $karte);
    gardena_roh_gang($daten, '', $karte, $g);
    $js = json_encode($daten, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        | JSON_PARTIAL_OUTPUT_ON_ERROR);
    if (!is_string($js)) { $js = ''; }
    // Zum Schluss noch einmal ueber den fertigen Text - ein Geheimnis darf auch
    // nicht ueber eine Maskierung des Kodierers hindurchschluepfen.
    foreach ($g as $s) { $js = str_replace($s, '***', $js); }
    $n = strlen($js);
    $gekuerzt = false;
    if ($n > gardena_roh_grenze()) {
        $js = substr($js, 0, gardena_roh_grenze());
        // Keine halbe UTF-8-Folge am Ende (hoechstens drei Bytes).
        $rest = 4;
        while ($js !== '' && $rest-- > 0 && preg_match('//u', $js) !== 1) { $js = substr($js, 0, -1); }
        $gekuerzt = true;
    }
    return array($js, $gekuerzt, $n);
}

/* ==================================================================
 * "Einstellungen sichern" warnt (1.2.13, X-3; Regeln/04)
 * ================================================================== */

/**
 * Schluessel, die eine aeltere Sicherung noch nicht kennt (seit 1.2.13:
 * Schnittstelle fuer die Bewaesserung). Fehlen sie beim Zurueckspielen,
 * bleibt der laufende Wert, und die Meldung nennt sie.
 */
function gardena_spaete_schluessel()
{
    return array('VENTIL_SCHNITTSTELLE', 'VENTIL_TOKEN', 'VENTIL_MAX_MIN',
                 'ANSAGE_BEENDET', 'ANSAGE_STOERUNG', 'ANSAGE_BATTERIE',       // seit 1.2.15
                 'BEFEHLE_MQTT_EIN', 'BEFEHLE_MQTT_STEUERN',                   // seit 1.2.21
                 'schaubild_takt', 'schaubild_steuern');
}

/**
 * Wuerde die eigene Sicherung das eigene Zurueckspielen bestehen?
 *
 * Seit 1.2.29 dieselbe Pruefung wie beim Zurueckspielen ueber das gemeinsame
 * Sicherungsmodul (sicherung_selbstpruefung()) an genau der Datei, die
 * "Einstellungen sichern" liefert - samt der Miniserver-Nummer
 * (gardena_sicherung_quer()). Rueckgabe: die Namen der beanstandeten
 * Einstellungen, nie ihre Werte; leer = die Sicherung liesse sich
 * zurueckspielen. Der Funktionsname traegt bewusst kein "sicherung": das
 * Kettenwerkzeug sicherung_pruefen sucht nach diesem Wort (Lehre aus vb_hk).
 * Seit 1.2.13 kommt die Datei trotzdem vollstaendig, mit der Kopfzeile
 * _warnung und einer gelben Warnung am Knopf.
 */
function gardena_rueckspiel_altwerte()
{
    $b = gardena_sicherung_beschreibung();
    $j = gardena_sicherung_jetzt();
    $d = sicherung_bauen($b, $j);
    unset($d['_warnung']);
    return sicherung_selbstpruefung($b, $d, $j);
}
/**
 * Der Ort der gardena.cfg - an EINER Stelle.
 *
 * Bisher reichte jeder Aufrufer den Pfad selbst durch; das ging gut,
 * solange nur die Oberflaeche ihn kannte. Die Sicherung braucht ihn aber
 * auch, und zwei Stellen, die denselben Pfad bilden, laufen frueher oder
 * spaeter auseinander.
 */
function gardena_konfigdatei()
{
    global $lbpconfigdir;
    return ((string) $lbpconfigdir) . '/gardena.cfg';
}

/** Die volle Konfiguration - samt Vorgaben, wie gardena_cfg_read() sie ergaenzt. */
function gardena_config()
{
    return gardena_cfg_read(gardena_konfigdatei());
}

/**
 * In welchem Zustand ist die Konfigurationsdatei?
 *
 * Drei Ausgaenge, und der mittlere ist der, auf den es ankommt:
 *   'neu'      - die Datei gibt es nicht. Neuinstallation; ein Token darf
 *                entstehen, und die Vorgaben duerfen geschrieben werden.
 *   'heil'     - lesbar und mit mindestens einem Schluessel.
 *   'unlesbar' - die Datei IST DA, laesst sich aber nicht lesen (leer, halb
 *                geschrieben, Muell). Dann wird NICHTS geschrieben.
 *
 * Bis 1.2.5 gab es diese Unterscheidung nicht: gardena_cfg_read() lieferte
 * in beiden Faellen nur die Vorgaben, das Token war damit leer, und die
 * Oberflaeche wuerfelte beim naechsten Oeffnen ein neues und schrieb es weg.
 * Jede im Miniserver eingetragene Adresse war danach ungueltig - stumm, denn
 * ein Virtueller Ausgang wertet die 403-Antwort nicht aus.
 */
function gardena_cfg_zustand($cfgfile)
{
    if (!is_file($cfgfile)) { return 'neu'; }
    $ini = gardena_ini_lesen($cfgfile);
    if (!is_array($ini)) { return 'unlesbar'; }
    $g = (isset($ini['GARDENA']) && is_array($ini['GARDENA'])) ? $ini['GARDENA'] : $ini;
    foreach ($g as $v) {
        if (!is_array($v)) { return 'heil'; }
    }
    return 'unlesbar';
}

/**
 * Pfad der Zweitschrift, wenn sie ein Aktionstoken traegt und die gardena.cfg nicht mehr: sie fehlt, ist leer,
 * beschaedigt, ohne Token oder abgeschnitten (sie ist der blosse Anfang der Zweitschrift). Sonst ''.
 */
function gardena_cfg_verloren($cfgfile)
{
    $zweit = dirname(dirname($cfgfile)) . '/' . basename(dirname($cfgfile)) . '.backup.gardena.cfg';
    clearstatcache();
    if (basename($cfgfile) !== 'gardena.cfg' || !is_file($zweit)) { return ''; }
    $lage = gesund_konfig_lage($cfgfile);
    if ($lage === 3 || gesund_konfig_lage($zweit) !== 1 || gardena_ini_feld(gardena_ini_lesen($zweit), 'TOKEN') === '') { return ''; }
    if ($lage !== 1 || gardena_cfg_zustand($cfgfile) !== 'heil' || trim((string) gardena_cfg_read($cfgfile)['TOKEN']) === '') { return $zweit; }
    $ist = (string) @file_get_contents($cfgfile);
    $soll = (string) @file_get_contents($zweit);
    return strlen($ist) < strlen($soll) && strncmp($ist, $soll, strlen($ist)) === 0 ? $zweit : '';
}

/** Laeuft gerade eine Aktualisierung? Dieselbe Marke und Regel wie in cron/cron.05min. */
function gardena_upgrade_laeuft()
{
    $f = isset($GLOBALS['lbpdatadir']) ? rtrim((string) $GLOBALS['lbpdatadir'], '/') . '.upgrade_laeuft' : '';
    if ($f === '' || !is_file($f)) { return false; }
    $t = trim((string) @file_get_contents($f));
    return preg_match('/^\d+$/', $t) === 1 && (int) $t <= time() + 300 && time() - (int) $t < 3600;
}

/**
 * Eine verlorene gardena.cfg aus der Zweitschrift zurueckholen, Byte fuer Byte. Nur fuer die Oberflaeche, vor dem ersten
 * Lesen. Rueckgabe (auch jeder spaetere Aufruf): '', 'geheilt' oder 'fehler'.
 */
function gardena_cfg_heilen($cfgfile = null)
{
    static $erg = '';
    if ($cfgfile === null || gardena_lage() === '' || gardena_upgrade_laeuft() || gardena_cfg_verloren($cfgfile) === '') { return $erg; }
    $erg = 'fehler';
    $sperre = is_dir(dirname($cfgfile)) ? @fopen($cfgfile . '.lock', 'c') : false;
    if ($sperre === false || !flock($sperre, LOCK_EX)) { return $erg; }
    $zweit = gardena_cfg_verloren($cfgfile);
    if ($zweit === '') { fclose($sperre); return $erg = ''; }
    $rest = gesund_konfig_lage($cfgfile) !== 0;
    $tmp = $cfgfile . '.' . getmypid() . '.tmp';
    $alt = $rest ? (string) @file_get_contents($cfgfile) : '';
    if ((!$rest || (gardena_nebendatei_schreiben($tmp, $alt, 0600) && @rename($tmp, $cfgfile . '.kaputt')))
        && gardena_nebendatei_schreiben($tmp, (string) @file_get_contents($zweit), 0600) && @rename($tmp, $cfgfile)) {
        $erg = 'geheilt';
        gardena_log('ERR', 'gardena.cfg fehlte oder war leer oder beschaedigt und wurde aus der Zweitschrift zurueckgeholt.'
            . ($rest ? ' Der vorherige Stand liegt als gardena.cfg.kaputt daneben.' : ''));
    } else {
        @unlink($tmp);
    }
    fclose($sperre);
    return $erg;
}

/**
 * Fehlende Schluessel EINMAL mit ihrer Vorgabe in die Datei schreiben.
 *
 * Hausstandard: die Konfiguration wird vervollstaendigt, nicht nur beim Lesen
 * ergaenzt - sonst steht in der Datei etwas anderes als das, womit gearbeitet
 * wird, und der Anwender kann seinen eigenen Stand nicht nachlesen. Bis 1.2.5
 * ergaenzte nur der Speichern-Handler, und auch der nur die Schluessel, die
 * sein Formular gerade mitschickte (gemessen: 2 von 4 fehlenden).
 *
 * Rueckgabe: die Namen der nachgetragenen Schluessel (leer = nichts zu tun).
 *
 * 1.2.30 (Entscheidung des Hausherrn 15.11.2026, "nennen und stehen lassen";
 * Regeln/05 "fremd -> NENNEN, stehen lassen"): eine Einstellung, die diese
 * Fassung nicht kennt (gardena_cfg_fremde_schluessel()), bleibt stehen und wird
 * in der Meldung mit Namen genannt, nie mit Wert. Einen Knopf "Konfiguration
 * vervollstaendigen" hat diese Linie nicht: vervollstaendigt wird beim Laden der
 * Oberflaeche und beim Start des Abrufdienstes, gemeldet in der Protokollzeile.
 * Die Zeile entsteht nur, wenn etwas nachgetragen wird (sonst stuende sie bei
 * jedem Seitenaufruf da); den Satz gibt $satz zurueck, auch ohne Nachtrag.
 * $protokoll = false schreibt keine Protokollzeile (Probe im Reiter Test).
 */
function gardena_cfg_vervollstaendigen($cfgfile, &$satz = null, $protokoll = true)
{
    $satz = '';
    // Eine unlesbare Datei wird nicht angefasst - auch nicht "ergaenzt".
    if (gardena_cfg_zustand($cfgfile) === 'unlesbar') { return array(); }
    $da = gardena_cfg_eigene_schluessel($cfgfile);
    if (!$da) { return array(); }          // Datei fehlt - der Dienst legt sie an
    $fremd = gardena_cfg_fremde_schluessel($cfgfile);
    $fremd_satz = $fremd ? '; unbekannt, stehen gelassen: ' . implode(', ', $fremd) : '';
    $fehlt = array();
    foreach (gardena_vorgaben() as $k => $v) {
        if (!in_array($k, $da, true)) { $fehlt[$k] = $v; }
    }
    /* Nr. 36 b (1.2.15): der Block der Sprachausgabe steht nicht in den
     * Vorgaben (sie sind die Schluesselliste der Sicherung); fehlt er, kommt
     * seine Vorgabe (seit 1.2.23 ab Werk EIN) hinzu - nur mit geladener Abschrift, sonst kein
     * leerer Schluessel. */
    if (!in_array('TTS', $da, true) && function_exists('ansage_werk_block')) {     // 1.2.23: nie gesetzt = ab Werk EIN; eine vorhandene Zeile bleibt
        $fehlt['TTS'] = gardena_tts_kodieren(ansage_werk_block());
    }
    if (!$fehlt) {
        $satz = $fremd ? 'Konfiguration vollstaendig, nichts nachgetragen' . $fremd_satz . '.' : '';
        return array();
    }
    if (!gardena_cfg_write($cfgfile, $fehlt)) { return array(); }
    $satz = 'Konfiguration vervollstaendigt, nachgetragen: ' . implode(', ', array_keys($fehlt)) . $fremd_satz . '.';
    if ($protokoll) { gardena_log('INF', $satz); }
    return array_keys($fehlt);
}

/**
 * 1.2.30: Die Schluessel im Abschnitt [GARDENA], die diese Fassung nicht kennt - weder in gardena_vorgaben() noch die
 * Zeilen der Sprachausgabe (TTS, ANSAGE_REGELN, ANSAGE_HERKUNFT). Nur Namen, sortiert, durch gardena_name_text().
 * Rein lesend.
 */
function gardena_cfg_fremde_schluessel($cfgfile)
{
    $bekannt = array_merge(array_keys(gardena_vorgaben()), array('TTS', 'ANSAGE_REGELN', 'ANSAGE_HERKUNFT'));
    $aus = array();
    foreach (gardena_cfg_eigene_schluessel($cfgfile) as $k) {
        if (!in_array($k, $bekannt, true)) { $aus[] = gardena_name_text($k); }
    }
    sort($aus);
    return $aus;
}

/**
 * 1.2.30: Ein Schluesselname fuer Meldung und Protokoll - dieselbe Regel wie sicherung_name() des gemeinsamen
 * Sicherungsmoduls (nur Namenszeichen, hoechstens 64), das im Abrufdienst nicht geladen ist.
 */
function gardena_name_text($n)
{
    if (function_exists('sicherung_name')) { return sicherung_name($n); }
    $n = (string) preg_replace('/[^A-Za-z0-9_.\-\[\]]/', '?', (string) $n);
    if ($n === '') { $n = '?'; }
    return strlen($n) > 64 ? substr($n, 0, 64) . '...' : $n;
}

/**
 * 1.2.30 (Entscheidung des Hausherrn 15.11.2026): Prueft das Vervollstaendigen mit Wirkung, an einer PROBEDATEI in
 * einem eigenen Ordner unter dem temporaeren Verzeichnis, nicht an der echten Konfiguration: eine gardena.cfg mit
 * einem Probe-Token und einer unbekannten Einstellung mit Wert, ohne die uebrigen Schluessel. Gerufen wird derselbe
 * Kern wie beim Laden der Oberflaeche (gardena_cfg_vervollstaendigen(), ohne Protokollzeile). Verlangt: der Name der
 * unbekannten Einstellung steht im Satz, ihr Wert nicht; sie steht danach unveraendert in der Datei; INTERVALL ist
 * nachgetragen. Danach werden Probedatei, Sperrdatei, Zweitschrift und Ordner entfernt.
 * Rueckgabe: array(stand, Text) mit stand 1 (ja), -1 (nein) oder 0 (nicht messbar).
 */
function gardena_vervollstaendigen_probe()
{
    $wurzel = rtrim(sys_get_temp_dir(), '/\\') . '/ga_vprobe_' . getmypid() . '_' . mt_rand(100000, 999999);
    $ord = $wurzel . '/cfg';
    if (!@mkdir($ord, 0700, true)) {
        @rmdir($wurzel);
        return array(0, gardena_t('TEST.A_VPROBE_NICHT'));
    }
    $cfg = $ord . '/gardena.cfg';
    $name = 'ZZ_PROBE_UNBEKANNT';
    $wert = 'ProbeWert' . mt_rand(100000, 999999);
    $text = "[GARDENA]\nTOKEN=probe" . substr(md5((string) mt_rand()), 0, 19) . "\n" . $name . '=' . $wert . "\n";
    $satz = '';
    $erg = (@file_put_contents($cfg, $text) === strlen($text)) ? gardena_cfg_vervollstaendigen($cfg, $satz, false) : null;
    $nach = gardena_ini_lesen($cfg);
    foreach (array_merge(glob($ord . '/*') ?: array(), glob($ord . '/.*') ?: array(), glob($wurzel . '/*') ?: array()) as $f) {
        if (is_file($f)) { @unlink($f); }
    }
    @rmdir($ord);
    @rmdir($wurzel);
    if (!is_array($erg)) { return array(0, gardena_t('TEST.A_VPROBE_NICHT')); }
    $mangel = array();
    if (strpos($satz, $name) === false) { $mangel[] = gardena_t('TEST.A_VPROBE_M_NAME'); }
    if (strpos($satz, $wert) !== false) { $mangel[] = gardena_t('TEST.A_VPROBE_M_WERT'); }
    if (gardena_ini_feld($nach, $name) !== $wert) { $mangel[] = gardena_t('TEST.A_VPROBE_M_WEG'); }
    if (gardena_ini_feld($nach, 'INTERVALL') === '' || !in_array('INTERVALL', $erg, true)) {
        $mangel[] = gardena_t('TEST.A_VPROBE_M_ERG');
    }
    if ($mangel) { return array(-1, sprintf(gardena_t('TEST.A_VPROBE_FEHL'), implode(' ', $mangel))); }
    return array(1, sprintf(gardena_t('TEST.A_VPROBE_OK'), $name));
}

/**
 * Taugt der Wert ueberhaupt fuer eine Zeile dieser Datei?
 *
 * Skalar, nicht zu lang, keine Steuerzeichen. Ein Feld oder Objekt wuerde beim
 * Zusammensetzen zu "Array" (gemessen: UDPPORT=Array), ein Zeilenumbruch
 * erzeugt eine zweite Zeile.
 */
function gardena_wert_taugt($v)
{
    if (is_array($v) || is_object($v) || is_bool($v) || is_null($v)) { return false; }
    $s = (string) $v;
    if (strlen($s) > 4096) { return false; }
    return preg_match('/[\x00-\x1F\x7F]/', $s) !== 1;
}

/**
 * Ist der Wert fuer DIESE Einstellung zulaessig?
 *
 * Dieselbe Positivliste, die auch das Formular anlegt - der Endpunkt und die
 * Sicherung duerfen nicht nachsichtiger sein als die Oberflaeche.
 * Rueckgabe: '' = in Ordnung, sonst der Grund als Klartext.
 *
 * Das Muster fuer TOKEN bleibt bewusst WEIT ({0,64}, kein Mindestmass): ein
 * leeres Token in einer Sicherungsdatei heisst "kein Token gesichert" und ist
 * kein unzulaessiger Wert. Wie stark das Token ist, meldet der Reiter Test -
 * melden ist richtig, blockieren nicht.
 */
function gardena_wert_pruefen($k, $v)
{
    $ja_nein = array('ENABLED', 'UDP_ENABLED', 'MQTT_ENABLED', 'VENTIL_SCHNITTSTELLE',
                     'ANSAGE_BEENDET', 'ANSAGE_STOERUNG', 'ANSAGE_BATTERIE',
                     'BEFEHLE_MQTT_EIN', 'BEFEHLE_MQTT_STEUERN',       // seit 1.2.21
                     'schaubild_steuern');
    if (in_array($k, $ja_nein, true)) {
        return ($v === '0' || $v === '1') ? '' : gardena_t('EINST.PRUEF_NUR01');
    }
    if ($k === 'schaubild_takt') { return schaubild_block_ok(array('takt' => $v)) ? '' : gardena_t('SCHAUBILD.BLOCK_TAKT'); }
    if ($k === 'UDPPORT') {
        return (preg_match('/^[0-9]{1,5}$/', $v) === 1 && (int) $v >= 1 && (int) $v <= 65535)
            ? '' : gardena_t('EINST.PRUEF_PORT');
    }
    if ($k === 'INTERVALL') {
        // Ein Vielfaches von 5 (1.2.11, O3): der Cron laeuft alle fuenf
        // Minuten, aus 7 wurden bis 1.2.10 wirksam 10 - der Reiter Test zeigte
        // aber "alle 7 Minuten" (oberflaeche Befund B5).
        return (preg_match('/^[0-9]{1,4}$/', $v) === 1 && (int) $v >= 5 && (int) $v <= 1440
                && (int) $v % 5 === 0)
            ? '' : gardena_t('EINST.PRUEF_TAKT');
    }
    if ($k === 'MINISERVER') {
        return (preg_match('/^[0-9]{1,3}$/', $v) === 1 && (int) $v >= 1)
            ? '' : gardena_t('EINST.PRUEF_MS');
    }
    if ($k === 'MESSER_INTERVALL' || $k === 'MESSER_BASIS') {
        return preg_match('/^[0-9]{1,9}$/', $v) === 1 ? '' : gardena_t('EINST.PRUEF_ZAHL');
    }
    if ($k === 'TOKEN') {
        // "Array" ist kein Token, sondern ein verrutschtes Feld (1.2.11, C11).
        // Leer bleibt zulaessig: in einer Sicherung heisst es "kein Token
        // gesichert", und das Zurueckspielen behaelt dann das geltende (C6).
        if (strcasecmp($v, 'Array') === 0) { return gardena_t('EINST.PRUEF_TOKEN'); }
        return preg_match('/^[A-Za-z0-9_.\-]{0,64}$/', $v) === 1
            ? '' : gardena_t('EINST.PRUEF_TOKEN');
    }
    if ($k === 'VENTIL_MAX_MIN') {
        // Hoechstdauer je Oeffnen ueber die Schnittstelle der Bewaesserung
        // (1.2.13, Gardena-1): 1 bis 180 Minuten - Entscheidung 10 erlaubt
        // hoechstens 3 Stunden je Ventilbefehl.
        return (preg_match('/^[0-9]{1,3}$/', $v) === 1 && (int) $v >= 1 && (int) $v <= 180)
            ? '' : gardena_t('EINST.PRUEF_VENTIL_MAX');
    }
    if ($k === 'VENTIL_TOKEN') {
        // Wie TOKEN: leer heisst in einer Sicherung "keins gesichert", und
        // "Array" ist ein verrutschtes Feld.
        if (strcasecmp($v, 'Array') === 0) { return gardena_t('EINST.PRUEF_TOKEN'); }
        return preg_match('/^[A-Za-z0-9_.\-]{0,64}$/', $v) === 1
            ? '' : gardena_t('EINST.PRUEF_TOKEN');
    }
    if ($k === 'MQTT_TOPIC') {
        /* 1.2.37: kein Praefix auf einem gemeinsamen Bereich unter haus/ (Regeln/07) - wie im Formular;
         * fuer MQTT_TOPIC ruft nur das Zurueckspielen diese Pruefung. */
        if (hb_bereich($v) !== '') {
            return sprintf(gardena_t('HAUSBEREICH.SICH_W'), hb_bereich($v));
        }
        return preg_match('#^[A-Za-z0-9_/\-]{1,120}$#', $v) === 1
            ? '' : gardena_t('EINST.PRUEF_THEMA');
    }
    if ($k === 'AUSGENOMMEN') {
        return (strlen($v) <= 2048) ? '' : gardena_t('EINST.PRUEF_LANG');
    }
    // CLIENT_ID, CLIENT_SECRET: Form gibt Husqvarna vor, wir pruefen die
    // Laenge und - ueber gardena_wert_taugt() - die Steuerzeichen. Ein
    // fuehrendes '[' wird abgewiesen statt gekuerzt (1.2.11, O3): bis 1.2.10
    // schnitt gardena_ini_wert() es wortlos ab (oberflaeche Befund B5).
    if (($k === 'CLIENT_ID' || $k === 'CLIENT_SECRET') && $v !== '' && $v[0] === '[') {
        return gardena_t('EINST.PRUEF_KLAMMER');
    }
    return (strlen($v) <= 512) ? '' : gardena_t('EINST.PRUEF_LANG');
}

/**
 * 1.2.29: Die Beschreibung dieser Linie fuer das gemeinsame Sicherungsmodul
 * (webfrontend/htmlauth/sicherung.php, byte-gleiche Abschrift der Stammfassung
 * Werkzeuge/gemeinsam/sicherung.php; Auftrag des Hausherrn 12.11.2026, Regeln/05).
 * Lesen, Pruefen und Zurueckspielen macht das Modul. Bis 1.2.28 stand hier eine
 * eigene Lesefunktion (gardena_sicherung_lesen()): die Sicherung trug keinen
 * Kopf mit Kennzeichen, eine fremde Datei wurde nur an ihren unbekannten
 * Schluesseln erkannt, ein unbekannter Schluessel oben oder in einem Block der
 * Sprachausgabe wies die ganze Datei ab, ein leerer Wert ueberschrieb den
 * bestehenden (ausser beim Zugriffs- und Ventil-Token), und der Knopf wirkte
 * ohne Haken (gemessen 15.11.2026 an 1.2.29 vor dem Umbau mit
 * Werkzeuge/sicherung_pruefstand.py --profil ist).
 *
 * Seither: der Kopf traegt _plugin = LoxBerry-Plugin-GardenaSmartSystem (Name
 * des Repositorys) und _fassung; eine Datei mit fremdem Kennzeichen wird
 * abgewiesen. Keine Fassung bis 1.2.28 schrieb _plugin; eine solche Sicherung
 * erkennt gardena_sicherung_alt_erkennen() an den Schluesseln, die jede von
 * ihnen schrieb und die keine andere Linie zusammen fuehrt (Entscheidung des
 * Hausherrn 14.11.2026 "Ja, erkennen", Regeln/05 Regel 1). Unbekannte
 * Schluessel oben und in den Bloecken tts und ansage_regeln werden verworfen und
 * mit Namen gemeldet; ein leerer Wert ueberschreibt keinen bestehenden.
 *
 * Wie bisher: die Schluessel aus gardena_vorgaben() samt Zugriffstoken,
 * Application Key und Secret und Ventil-Token, dazu die Sprachansagen als Block
 * tts (ohne Sprechtoken) und ansage_regeln. Nie aus einer Datei: der Vermerk
 * ansage_token_herkunft (ANSAGE_HERKUNFT). Jeder Wert geht durch
 * gardena_wert_taugt() und gardena_wert_pruefen() (dieselbe Positivliste wie das
 * Formular), die Sprachausgabe durch ansage_wert_pruefen() (eine Datei mit
 * Sprechtoken wird abgewiesen), die Miniserver-Nummer gegen die eingerichteten
 * Miniserver; eine halb gueltige Datei aendert nichts, alle Beanstandungen
 * werden gesammelt. Ein fehlender Schluessel ist eine Beanstandung, ausser
 * denen, die eine fruehere Fassung nicht kannte (gardena_spaete_schluessel(),
 * tts, ansage_regeln, tts.ziele): sie behalten den geltenden Wert, und die
 * Meldung nennt sie. Maskiert wird erst bei der Ausgabe (gardena_e()); der Knopf
 * gibt dem Modul deshalb die Beschreibung mit 'e' = Klartext
 * (gardena_sicherung_klartext()). Die Haken-Zeile bekommt diese Beschreibung
 * unveraendert und bleibt maskiert.
 */
function gardena_sicherung_beschreibung()
{
    $vorgaben = gardena_vorgaben();
    $schluessel = array();
    foreach (array_keys($vorgaben) as $k) {
        $schluessel[$k] = array('wandeln' => 'strval');     // wie bisher: jeder Wert als Zeichenkette in die Zeile
    }
    foreach (gardena_spaete_schluessel() as $k) {
        if (isset($schluessel[$k])) { $schluessel[$k]['fehlt'] = 'behalten'; }
    }
    if (function_exists('ansage_werk_block') && function_exists('ansage_regeln_vorgaben')) {
        $vorgaben['tts'] = ansage_werk_block();
        $vorgaben['ansage_regeln'] = ansage_regeln_vorgaben();
        /* 1.2.30: der Vermerk steht in den Vorgaben (Regeln/05 "Was ein gemeinsames Modul in die Konfiguration
         * schreibt ..."; Entscheidung des Hausherrn 15.11.2026): gardena_ansage_token_pflegen() schreibt ihn als
         * Zeile ANSAGE_HERKUNFT. Bis 1.2.29 fehlte er hier, und die Konfigurationslage des Moduls nannte ihn fremd.
         * Aus einer Datei kommt er nie ('nie_aus_datei'; das Modul uebergeht ihn dort vor jeder Pruefung); beim
         * Zurueckspielen behaelt er den geltenden Wert, und gardena_sicherung_speichern() laesst seine Zeile
         * ANSAGE_HERKUNFT unberuehrt. */
        $vorgaben['ansage_token_herkunft'] = array();
        $tts = gardena_sicherung_tts_namen();
        $schluessel['tts'] = sicherung_block($tts, array('ziele' => sicherung_liste(array('art', 'wo', 'laut', 'sprache', 'ein'))
                                                                    + array('fehlt' => 'behalten')))
            + array('fehlt' => 'behalten', 'sichern' => 'ansage_sicherung_bereinigen',
                    'pruefen' => 'gardena_sicherung_tts_pruefen', 'wandeln' => 'gardena_sicherung_tts_wandeln');
        $schluessel['ansage_regeln'] = sicherung_block(array_keys(ansage_regeln_vorgaben()))
            + array('fehlt' => 'behalten', 'pruefen' => 'gardena_sicherung_regeln_pruefen',
                    'wandeln' => 'gardena_sicherung_regeln_wandeln');
    }
    if (function_exists('meld_vorgaben')) {     // 1.2.37: Meldungen an SignalBot
        $vorgaben['meldung'] = meld_vorgaben(gardena_meld_anlaesse(), gardena_meld_haken_vorgabe());
        $schluessel['meldung'] = meld_sicherung_knoten(gardena_meld_anlaesse(), gardena_meld_k());
    }
    $ordner = isset($GLOBALS['lbpplugindir']) ? (string) $GLOBALS['lbpplugindir'] : '';
    if ($ordner === '') { $ordner = (string) getenv('LBPPLUGINDIR'); }
    return array(
        'kennzeichen' => 'LoxBerry-Plugin-GardenaSmartSystem',
        /* Die Fassung im Kopf kommt aus der Plugin-Datenbank bzw. plugin.cfg - keine fuenfte Stelle neben den
         * vier, die Werkzeuge/fassung_setzen.py pflegt. */
        'home' => gardena_lbhome(), 'ordner' => $ordner, 'plugin_cfg' => dirname(__DIR__) . '/plugin.cfg',
        'vorgaben' => $vorgaben,
        'schluessel' => $schluessel,
        'nie_aus_datei' => array('ansage_token_herkunft', 'ANSAGE_HERKUNFT'),
        'uebersetzer' => 'gardena_sicherung_alt_erkennen',
        'pruefen' => 'gardena_sicherung_wert',
        'quer' => 'gardena_sicherung_quer',
        'vorbereiten' => 'gardena_sicherung_vorbereiten',
        'vorbedingung' => 'gardena_sicherung_vorbedingung',
        'speichern' => 'gardena_sicherung_speichern',
        'zweitschrift' => 'gardena_sicherung_zweitschrift',
        'nachziehen' => 'gardena_sicherung_nachziehen',
        'log' => 'gardena_sicherung_log',
        'jetzt' => 'gardena_sicherung_jetzt',
        't' => 'gardena_t',
    );
}

/** 1.2.29: Die Beschreibung fuer den Knopf "Einstellungen zurueckspielen": Meldungen des Moduls als Klartext ('e'), denn die Oberflaeche maskiert jede Meldung einmal bei der Ausgabe (gardena_e()). Regeln/05 "Meldungen als Klartext". */
function gardena_sicherung_klartext()
{
    return array('e' => function ($s) { return (string) $s; }) + gardena_sicherung_beschreibung();
}

/**
 * 1.2.29: Der geltende Stand fuer das Modul ('jetzt') und fuer "Einstellungen
 * sichern": die gardena.cfg samt Vorgaben (gardena_config()), die
 * Sprachausgabe als Block tts (vervollstaendigt, wie gardena_tts()), die Regeln
 * in ihrer Normalform (gardena_ansage_regeln()) und der Vermerk
 * ansage_token_herkunft. Die INI-Zeilen TTS, ANSAGE_REGELN und ANSAGE_HERKUNFT
 * selbst stehen nicht darin - TTS traegt die Sprechtoken.
 */
function gardena_sicherung_jetzt()
{
    $c = gardena_ansage_conf();
    if (function_exists('ansage_regeln_wert')) { $c['ansage_regeln'] = gardena_ansage_regeln($c); }
    unset($c['TTS'], $c['ANSAGE_REGELN'], $c['ANSAGE_HERKUNFT'], $c['MELDUNG']);     // 1.2.37: MELDUNG reist als Block meldung
    return $c;
}

/**
 * 1.2.29: Woran eine Sicherung bis 1.2.28 erkannt wird (Entscheidung des
 * Hausherrn 14.11.2026, "Ja, erkennen"). Keine Fassung 1.2.3 bis 1.2.28 schrieb
 * einen Kopf mit _plugin, jede aber diese dreizehn Schluessel. Gemessen
 * 15.11.2026 mit dem Code aller 27 Fassungen 1.2.3 bis 1.2.29 vor dem Umbau (je
 * drei Lagen, PHP 7.4 und 8.4, 162 Sicherungen: jede traegt alle dreizehn) und
 * gegen alle anderen Linien im Arbeitsordner (Vorgabenfunktionen, mitgelieferte
 * Konfiguration, Sicherungen ueber den Pruefstand, die Sicherungen aller
 * Vorfassungen von Ecowitt-Weiche und FerienFeiertage): keine fuehrt sie
 * zusammen. Belege im Pruefordner Pruefung-GardenaSmartSystem-1.2.29/ohne_kopf/.
 */
function gardena_sicherung_alt_merkmal()
{
    return array('AUSGENOMMEN', 'CLIENT_ID', 'CLIENT_SECRET', 'ENABLED', 'INTERVALL', 'MESSER_BASIS',
                 'MESSER_INTERVALL', 'MINISERVER', 'MQTT_ENABLED', 'MQTT_TOPIC', 'TOKEN', 'UDPPORT', 'UDP_ENABLED');
}

/**
 * 1.2.29: Die Kopfschluessel, die eine Fassung bis 1.2.28 schreiben konnte:
 * _warnung (seit 1.2.13, bei einem Wert, den das eigene Zurueckspielen abwiese;
 * gemessen in 1.2.16 bis 1.2.21). Ein anderer Schluessel mit Unterstrich
 * (_hinweis, _fassung, _stand) stammt aus einer Fassung mit Kopf, die immer
 * _plugin schreibt - ohne _plugin ist eine solche Datei keine aeltere eigene.
 */
function gardena_sicherung_alt_kopf()
{
    return array('_warnung');
}

/**
 * 1.2.29: Der Uebersetzer fuer das Sicherungsmodul ('uebersetzer'; das Modul
 * ruft ihn nur fuer eine Datei ohne _plugin). Angenommen wird sie nur, wenn
 * jeder Schluessel aus gardena_sicherung_alt_merkmal() oben steht und sie
 * keinen anderen Kopfschluessel als die aus gardena_sicherung_alt_kopf()
 * traegt; die Meldung sagt dann "aeltere Sicherung erkannt" (Modultext
 * K_ALT_ERKANNT). Sonst null, und das Modul weist die Datei als Ganzes ab.
 * Umgeschrieben wird nichts. Rueckgabe: die Daten oder null.
 */
function gardena_sicherung_alt_erkennen($d)
{
    if (!is_array($d) || array_key_exists('_plugin', $d)) { return null; }
    foreach (array_keys($d) as $k) {
        if (is_string($k) && $k !== '' && $k[0] === '_' && !in_array($k, gardena_sicherung_alt_kopf(), true)) { return null; }
    }
    foreach (gardena_sicherung_alt_merkmal() as $k) {
        if (!array_key_exists($k, $d)) { return null; }
    }
    return $d;
}

/**
 * 1.2.29: Einen einfachen Wert der Sicherung pruefen (Rueckruf 'pruefen'): wie
 * bisher erst gardena_wert_taugt() (Skalar, nicht zu lang, keine Steuerzeichen
 * - sonst entstuende eine zweite Zeile), dann gardena_wert_pruefen() mit der
 * Positivliste des Formulars. Rueckgabe: '' = gueltig, sonst die Beanstandung
 * (Klartext).
 */
function gardena_sicherung_wert($k, $w)
{
    if (!gardena_wert_taugt($w)) { return sprintf(gardena_t('EINST.SICH_WERT_FORM'), (string) $k); }
    $g = gardena_wert_pruefen((string) $k, (string) $w);
    return $g === '' ? '' : sprintf(gardena_t('EINST.SICH_WERT_UNZULAESSIG'), (string) $k, $g);
}

/**
 * 1.2.29: Den Block tts pruefen (Nr. 36 b seit 1.2.15). Eine Sicherung dieses
 * Plugins traegt nie ein Sprechtoken - traegt die Datei eines, wird sie
 * abgewiesen; gemessen am Block der DATEI ($roh), denn Regel 3 des Moduls setzt
 * ein leeres Feld vorher auf den geltenden Wert. Ausgabeart, Adresse und Vorlage
 * werden wie im Formular geprueft (Heimnetz).
 */
function gardena_sicherung_tts_pruefen($w, $k = '', $neu = null, $roh = null)
{
    $tm = ansage_sicherung_mangel($roh);
    if ($tm) { return sprintf(gardena_t('EINST.SICH_TTS_TOKEN'), implode(', ', $tm)); }
    $g = '';
    if (ansage_wert_pruefen(ansage_sicherung_bereinigen($w), $g, gardena_ansage_modi()) === null) {
        return sprintf(gardena_t('EINST.SICH_TTS'), ansage_kennung_text($g, gardena_ansage_k()));
    }
    return '';
}

/** 1.2.29: Der Block tts in der Normalform von ansage_wert_pruefen(), ohne Sprechtoken (die geltenden setzt gardena_sicherung_vorbereiten()). */
function gardena_sicherung_tts_wandeln($w)
{
    $g = '';
    return ansage_wert_pruefen(ansage_sicherung_bereinigen($w), $g, gardena_ansage_modi());
}

/** 1.2.29: Die Regeln der Sprachansagen pruefen (seit 1.2.23): ansage_regeln_wert() muss sie annehmen. */
function gardena_sicherung_regeln_pruefen($w)
{
    $g = '';
    return ansage_regeln_wert($w, $g) === null ? sprintf(gardena_t('EINST.SICH_WERT_FORM'), 'ansage_regeln') : '';
}

/** 1.2.29: Die Regeln in der Normalform von ansage_regeln_wert(). */
function gardena_sicherung_regeln_wandeln($w)
{
    $g = '';
    return ansage_regeln_wert($w, $g);
}

/**
 * 1.2.30: Die Namen, die der Block tts in dieser Fassung kennt (Werkblock des Sprachmoduls samt Liste ziele, dazu die
 * Sprechtoken) - eine Stelle fuer die Beschreibung und fuer gardena_sicherung_vorbereiten().
 */
function gardena_sicherung_tts_namen()
{
    return array_merge(array_keys(ansage_werk_block()), ansage_geheim());
}

/**
 * 1.2.29: Pruefungen an der ganzen Datei (Rueckruf 'quer' des Moduls).
 *  - Die INI-Zeile TTS gehoert in keine Sicherung, denn sie traegt die
 *    Sprechtoken. Traegt die Datei sie mit einem Sprechtoken, wird sie
 *    abgewiesen; ohne Sprechtoken wird der Schluessel als unbekannt verworfen
 *    und genannt (Regel 2 des Moduls; bis 1.2.28 wies er die Datei ab).
 *  - Ohne die gemeinsame Sprachausgabe laesst sich ein Block tts nicht pruefen:
 *    die Datei wird abgewiesen (wie bisher).
 *  - MINISERVER gegen die eingerichteten Miniserver (1.2.11, O2) - wie das
 *    Formular.
 * Rueckgabe: Liste von array(Name, Text).
 */
function gardena_sicherung_quer($neu, $r, $daten = null)
{
    $q = array();
    if (is_array($daten) && array_key_exists('TTS', $daten)) {
        $t = is_string($daten['TTS']) ? json_decode($daten['TTS'], true) : $daten['TTS'];
        $tm = function_exists('ansage_sicherung_mangel') ? ansage_sicherung_mangel($t) : array();
        if ($tm) { $q[] = array('TTS', sprintf(gardena_t('EINST.SICH_TTS_TOKEN'), implode(', ', $tm))); }
    }
    if (is_array($daten) && array_key_exists('tts', $daten) && !function_exists('ansage_werk_block')) {
        $q[] = array('tts', gardena_t('EINST.SICH_TTS_OHNE_MODUL'));
    }
    if (is_array($neu) && isset($neu['MINISERVER']) && class_exists('LBSystem', false) && method_exists('LBSystem', 'get_miniservers')) {
        $ms = LBSystem::get_miniservers();
        if (is_array($ms) && $ms && !isset($ms[(int) $neu['MINISERVER']])) {
            $q[] = array('MINISERVER', sprintf(gardena_t('EINST.MS_UNBEKANNT'), (int) $neu['MINISERVER'],
                                               implode(', ', array_keys($ms))));
        }
    }
    return $q;
}

/**
 * 1.2.29: Vor dem Speichern (Rueckruf 'vorbereiten' des Moduls). Der Block tts
 * wird wie bis 1.2.28 aus der Datei und dem geltenden Block vervollstaendigt,
 * und die geltenden Sprechtoken bleiben (die Sicherung traegt keine). Fehlte er
 * in der Datei, steht dort schon der geltende.
 *
 * 1.2.30: aus dem geltenden Block kommen nur Namen, die diese Fassung kennt
 * (gardena_sicherung_tts_namen()). Bis 1.2.29 trug "+ $jt" auch einen
 * unbekannten Unterschluessel des geltenden Blocks in den neuen Stand: er blieb
 * nach dem Zurueckspielen stehen, obwohl das Modul ihn als verworfen nannte
 * (gemessen 15.11.2026 mit sicherung_pruefstand.py --stamm, Zeile geltend.fremd,
 * Block tts). Seither faellt er weg, und das Modul nennt ihn einmal.
 */
function gardena_sicherung_vorbereiten($neu, $jetzt, $r)
{
    if (!in_array('tts', $r['fehlt_behalten'], true) && isset($neu['tts']) && is_array($neu['tts'])
        && function_exists('ansage_vervollstaendigen')) {
        $jt = (is_array($jetzt) && isset($jetzt['tts']) && is_array($jetzt['tts'])) ? $jetzt['tts'] : array();
        $jt = array_intersect_key($jt, array_flip(gardena_sicherung_tts_namen()));
        list($tv) = ansage_vervollstaendigen($neu['tts'] + $jt);
        $neu['tts'] = ansage_sicherung_tokens_behalten($tv, $jt);
    }
    return $neu;
}

/**
 * 1.2.29: Heilweg (1.2.11, O4; Rueckruf 'vorbedingung' des Moduls): ist die
 * gardena.cfg unlesbar, wird sie vor dem Speichern beiseitegelegt
 * (gardena.cfg.kaputt.<Zeit>, 0600), und die Sicherung geht in eine frische
 * Datei - in die kaputte hineinzuschreiben liesse sie unlesbar. Laesst sie sich
 * nicht beiseitelegen, wird nichts gespeichert, und die Meldung sagt es.
 */
function gardena_sicherung_vorbedingung($neu, $jetzt, $r)
{
    $f = gardena_konfigdatei();
    if (gardena_cfg_zustand($f) !== 'unlesbar') { return array(); }
    $k = $f . '.kaputt.' . date('Ymd_His');
    if (@rename($f, $k)) {
        @chmod($k, 0600);
        gardena_log('INF', 'Unlesbare Konfiguration beiseitegelegt: ' . $k);
        return array();
    }
    return array(sprintf(gardena_t('EINST.SICH_KAPUTT_FEST'), $f));
}

/**
 * 1.2.29: Speichern (Rueckruf 'speichern' des Moduls) ueber gardena_cfg_write():
 * die einfachen Werte als Zeilen, die Bloecke tts und ansage_regeln als JSON
 * ohne Semikolon (gardena_tts_kodieren()); bis 1.2.29 blieb eine Zeile, die die
 * Sicherung nicht betraf, stehen (seit 1.2.30 siehe unten). Fehlte ein Block in der Datei, bleibt seine Zeile
 * unberuehrt wie bis 1.2.28; ANSAGE_HERKUNFT wird nie aus einer Sicherung
 * geschrieben. gardena_cfg_write() zieht die Zweitschrift mit (nur mit Token,
 * nie ein Stand ohne Zugangsdaten ueber einen mit); ob sie mitzog, misst das
 * Modul ('zweitschrift').
 *
 * 1.2.30 (Entscheidung des Hausherrn 15.11.2026, Bauform "genau der Stand des
 * Moduls"): gespeichert wird der Stand, den das Modul liefert. Eine Zeile im
 * Abschnitt [GARDENA], deren Schluessel dieser Stand nicht traegt, faellt weg
 * (gardena_cfg_write() mit $nur); das Modul nennt sie mit Namen
 * (K_JETZT_ENTFERNT). Bis 1.2.29 schrieb die Funktion ueber die geltende Datei,
 * und eine unbekannte Einstellung blieb stehen, waehrend das Modul 1.2.4 sie als
 * entfernt gemeldet haette (Regeln/05, "Falsche Meldung"). Unberuehrt bleiben
 * wie bisher: TOKEN, wenn es sich nicht schreiben laesst (gardena_cfg_write()),
 * die Zeilen TTS und ANSAGE_REGELN, wenn der Block in der Datei fehlte ('fehlt'
 * => 'behalten') oder das Sprachmodul nicht geladen ist, und immer die Zeile
 * ANSAGE_HERKUNFT (der Vermerk behaelt beim Zurueckspielen seinen geltenden
 * Wert, 'nie_aus_datei').
 */
function gardena_sicherung_speichern($neu, $jetzt, $r)
{
    $w = array();
    $schonen = array('TOKEN');
    foreach (array_keys(gardena_vorgaben()) as $k) {
        if (array_key_exists($k, $neu) && !is_array($neu[$k])) { $w[$k] = (string) $neu[$k]; }
    }
    foreach (array('tts' => 'TTS', 'ansage_regeln' => 'ANSAGE_REGELN', 'meldung' => 'MELDUNG') as $n => $ini) {     // 1.2.37: dazu MELDUNG
        if (isset($neu[$n]) && is_array($neu[$n]) && !in_array($n, $r['fehlt_behalten'], true)) {
            $w[$ini] = gardena_tts_kodieren($neu[$n]);
        } else {
            $schonen[] = $ini;
        }
    }
    /* Der Vermerk ist 'nie_aus_datei': das Modul setzt ihn im neuen Stand auf den geltenden Wert, also auf das, was
     * die Zeile ANSAGE_HERKUNFT schon traegt. Die Zeile bleibt deshalb unberuehrt (auch eine fehlende bleibt weg). */
    $schonen[] = 'ANSAGE_HERKUNFT';
    return (bool) gardena_cfg_write(gardena_konfigdatei(), $w, 'GARDENA', $schonen);
}

/** 1.2.29: Konfiguration und Zweitschrift fuer die Messung des Moduls ('zweitschrift'), Pfad wie gardena_cfg_write(). */
function gardena_sicherung_zweitschrift()
{
    $f = gardena_konfigdatei();
    $d = dirname($f);
    return array($f, dirname($d) . '/' . basename($d) . '.backup.gardena.cfg');
}

/**
 * 1.2.29: Nach dem Zurueckspielen nachziehen und sagen, was geschah (Rueckruf
 * 'nachziehen'; Regeln/05, Punkt 7). Wie bis 1.2.28:
 *  - Der Abrufdienst ist ein Cron-Lauf alle fuenf Minuten und liest die Datei
 *    beim naechsten Lauf ohnehin neu. Was er NICHT neu liest, ist das
 *    zwischengespeicherte OAuth2-Token der Wolke: das gehoert zu den alten
 *    Zugangsdaten und wird verworfen, wenn sich Application Key oder Secret
 *    geaendert haben.
 *  - Zugriffstoken: blieb das bisherige, weil die Sicherung keines trug, oder
 *    gilt jetzt ein anderes, sagt es ein Satz (die Adressen in Loxone haengen
 *    daran); ebenso ein anderes Ventil-Token.
 *  - Neues Basisthema oder MQTT ein- bzw. ausgeschaltet: Vollversand (M2).
 * Rueckgabe: die Saetze (Klartext).
 */
function gardena_sicherung_nachziehen($neu, $jetzt, $r)
{
    global $lbpconfigdir;
    $h = array();
    $j = function ($k) use ($jetzt) { return (is_array($jetzt) && isset($jetzt[$k]) && !is_array($jetzt[$k])) ? (string) $jetzt[$k] : ''; };
    $n = function ($k) use ($neu) { return (is_array($neu) && isset($neu[$k]) && !is_array($neu[$k])) ? (string) $neu[$k] : ''; };
    if ($j('CLIENT_ID') !== $n('CLIENT_ID') || $j('CLIENT_SECRET') !== $n('CLIENT_SECRET')) {
        if (is_file($lbpconfigdir . '/gardena_token.json')) { @unlink($lbpconfigdir . '/gardena_token.json'); }
        $h[] = gardena_t('EINST.SICH_DIENST_NEU');
    } else {
        $h[] = gardena_t('EINST.SICH_DIENST_GLEICH');
    }
    if (in_array('TOKEN', $r['leer_behalten'], true)) {
        $h[] = gardena_t('EINST.SICH_TOKEN_LEER');
    } elseif ($j('TOKEN') !== '' && $n('TOKEN') !== $j('TOKEN')) {
        $h[] = gardena_t('EINST.SICH_TOKEN_ANDERS');
        gardena_log('INF', 'Sicherung zurueckgespielt: Aktionstoken gewechselt.');
    }
    if ($j('VENTIL_TOKEN') !== '' && $n('VENTIL_TOKEN') !== '' && $n('VENTIL_TOKEN') !== $j('VENTIL_TOKEN')) {
        $h[] = gardena_t('EINST.SICH_VTOKEN_ANDERS');
    }
    if ($j('MQTT_TOPIC') !== $n('MQTT_TOPIC') || $j('MQTT_ENABLED') !== $n('MQTT_ENABLED')) {
        gardena_status_schreiben($lbpconfigdir, array('signatur' => ''));
    }
    return $h;
}

/** 1.2.29: Die eine Protokollzeile des Moduls (nur Zahlen und Namen, nie Werte) ins Protokoll gardena.log. */
function gardena_sicherung_log($z)
{
    gardena_log('INF', (string) $z);
}

/* ==================================================================
 * Sprachausgabe (1.2.15, Nr. 36 b Stufe 2; ab Werk aus)
 * ==================================================================
 *
 * Das Plugin sagt selbst an, ueber die gemeinsame Sprachausgabe der Plugins
 * dieses Hauses (sprachausgabe.php, byte-gleiche Abschrift neben der
 * Oberflaeche in webfrontend/htmlauth/). Drei Anlaesse, je ein Haken:
 * Bewaesserung beendet, Ventilstoerung, Batterie schwach/leer. Erkannt wird im
 * Abruf (gardenaMain.php) als FLANKE gegen den vorigen Abruf - eine anhaltende
 * Stoerung spricht einmal, nicht bei jedem Lauf.
 *
 * Ablage: der Block tts steht als EIN Schluessel TTS in der gardena.cfg (JSON).
 * Der INI-Zerleger schneidet einen Wert am Semikolon ab und nimmt
 * Anfuehrungszeichen am Rand weg (gemessen unter 7.4 und 8.5, BAUBERICHT);
 * JSON beginnt mit '{' und endet mit '}', und ';' wird als \u003b geschrieben.
 * Damit reisen Konfiguration, Zweitschrift und Upgrade-Sicherung den Block
 * ohne eigenen Weg mit. Die Sprechtoken stehen dort wie Secret und Token (0600);
 * in die Sicherungsdatei kommen sie nie (gardena_sicherung_beschreibung(): 'sichern' des Blocks tts).
 */

/** Wo die Abschrift gesucht wird - in dieser Reihenfolge (Regeln/03, Abschnitt 2). */
function gardena_ansage_kandidaten()
{
    $k = array();
    $home = isset($GLOBALS['lbhomedir']) ? (string) $GLOBALS['lbhomedir'] : '';
    if ($home === '' && defined('LBHOMEDIR')) { $home = (string) LBHOMEDIR; }
    $ordner = isset($GLOBALS['lbpplugindir']) ? (string) $GLOBALS['lbpplugindir'] : '';
    if ($ordner === '' && defined('LBPPLUGINDIR')) { $ordner = (string) LBPPLUGINDIR; }
    if (rtrim($home, '/') !== '' && $ordner !== '') {
        $k[] = rtrim($home, '/') . '/webfrontend/htmlauth/plugins/' . $ordner . '/sprachausgabe.php';
    }
    // installiert: <Wurzel>/bin/plugins/<ordner> -> <Wurzel>/webfrontend/htmlauth/plugins/<ordner>
    $k[] = dirname(dirname(dirname(__DIR__))) . '/webfrontend/htmlauth/plugins/' . basename(__DIR__) . '/sprachausgabe.php';
    // ausgepacktes Archiv: <archiv>/bin -> <archiv>/webfrontend/htmlauth
    $k[] = dirname(__DIR__) . '/webfrontend/htmlauth/sprachausgabe.php';
    return array_values(array_unique($k));
}

/** Der Datenordner der Sprachansagen. */
function gardena_ansage_ordner()
{
    return isset($GLOBALS['lbpdatadir']) ? (string) $GLOBALS['lbpdatadir'] : '';
}

/** Eine Protokollzeile der Sprachansagen. */
function gardena_ansage_zeile($t)
{
    gardena_log('INF', $t);
}

/** Der Block tts: aus dem gelesenen Stand oder der INI-Zeile. */
function gardena_ansage_tts($c)
{
    return (is_array($c) && isset($c['tts']) && is_array($c['tts'])) ? ansage_block_oder_aus($c['tts'], gardena_ansage_modi()) : gardena_tts_aus_cfg($c);
}

/** Die Konfiguration fuer die Sprachansagen: die INI-Zeilen als Felder. */
function gardena_ansage_conf()
{
    $c = gardena_config();
    $c['tts'] = gardena_tts_aus_cfg($c);
    $r = isset($c['ANSAGE_REGELN']) ? json_decode((string) $c['ANSAGE_REGELN'], true) : null;
    if (is_array($r)) { $c['ansage_regeln'] = $r; }
    $h = isset($c['ANSAGE_HERKUNFT']) ? json_decode((string) $c['ANSAGE_HERKUNFT'], true) : null;
    $c['ansage_token_herkunft'] = is_array($h) ? $h : array();
    /* 1.2.37: der Block der Meldungen an SignalBot als Zeile MELDUNG (JSON); eine unlesbare Zeile bleibt als Text stehen
     * (meld_block() nennt sie ungueltig und behandelt die Meldung als aus), eine fehlende = die Vorgabe (aus). */
    $m = isset($c['MELDUNG']) ? json_decode((string) $c['MELDUNG'], true) : null;
    $c['meldung'] = isset($c['MELDUNG']) ? (is_array($m) ? $m : (string) $c['MELDUNG'])
        : (function_exists('meld_vorgaben') ? meld_vorgaben(gardena_meld_anlaesse(), gardena_meld_haken_vorgabe()) : null);
    return $c;
}

/** Zurueck in die INI-Zeilen. Felder werden kodiert, Zeichenketten bleiben. */
function gardena_ansage_conf_schreiben(array $c)
{
    if (isset($c['tts']) && is_array($c['tts'])) { $c['TTS'] = gardena_tts_kodieren($c['tts']); }
    if (isset($c['ansage_regeln']) && is_array($c['ansage_regeln'])) { $c['ANSAGE_REGELN'] = gardena_tts_kodieren($c['ansage_regeln']); }
    if (isset($c['ansage_token_herkunft']) && is_array($c['ansage_token_herkunft'])) { $c['ANSAGE_HERKUNFT'] = gardena_herkunft_kodieren($c['ansage_token_herkunft']); }     // 1.2.30: leer = {}
    if (isset($c['meldung']) && is_array($c['meldung'])) { $c['MELDUNG'] = gardena_tts_kodieren($c['meldung']); }     // 1.2.37
    unset($c['tts'], $c['ansage_regeln'], $c['ansage_token_herkunft'], $c['meldung']);
    return (bool) gardena_cfg_write(gardena_konfigdatei(), $c);
}

/* ---------------- Sprachansagen: Regeln aus dem Stamm (1.2.23, Welle S2, Stamm sprachausgabe.php 1.3.2) ----------------
 *
 * Nachtruhe, Sperre und Schalter "Ansagen aus" stehen im Stamm. Ab Werk EIN: ansage_werk_block() in den Vorgaben, also nur fuer einen
 * nie gespeicherten Block; ein gespeicherter bleibt, auch 'aus'. Ein Minutenlauf und ein Dienst sprechen nie selbst: Sie legen den Anlass
 * in <Daten>/ansage_warte.json, ein abgekoppelter Sender (php -r, eigene Sperre) spricht und wartet auf die Lautsprecher.
 */

/** So alt darf ein wartender Anlass werden (nach einem Update oder Hang wird nichts Aufgestautes angesagt). */
if (!defined('GARDENA_ANSAGE_HOECHSTALTER')) { define('GARDENA_ANSAGE_HOECHSTALTER', 600); }

/** Die Regeln: gespeichert und gueltig, sonst aus einer alten Einstellung dieser Linie, sonst die Vorgabe (mit Nachtruhe). */
function gardena_ansage_regeln($cfg = null)
{
    if ($cfg === null) { $cfg = gardena_ansage_conf(); }
    $g = '';
    if (!empty($cfg['ansage_regeln'])) {
        $r = ansage_regeln_wert($cfg['ansage_regeln'], $g);
        return $r === null ? ansage_regeln_vorgaben() : $r;
    }
    $r = ansage_regeln_vorgaben();
    $p = ansage_regeln_wert($r, $g);
    return $p === null ? ansage_regeln_vorgaben() : $p;
}

/** Die Warteliste unter einer Dateisperre aendern: $fn(Liste) -> array(neue Liste, Ergebnis). */
function gardena_ansage_warte($fn)
{
    $d = gardena_ansage_ordner();
    if (!is_dir($d)) { @mkdir($d, 0775, true); }
    $h = meld_auf($d . '/ansage_warte.json');
    if ($h === null) { return null; }
    $alt = json_decode((string) stream_get_contents($h), true);
    list($neu, $erg) = call_user_func($fn, is_array($alt) ? $alt : array());
    meld_fuellen($h, $neu);
    fclose($h);
    return $erg;
}

/**
 * Anlaesse hinlegen und den Sender starten; wartet auf nichts. $l: Eintraege fuer ansage_regel_sprechen() (schluessel, text, dringend,
 * sperre_min, nur_nach). Die Schale schliesst vor dem exec jede Deskriptor-Nummer ueber 2, sonst erbte der Sender die Sperren des Rufers.
 */
function gardena_ansage_legen(array $l, $jetzt = null)
{
    if (!$l) { return 'nichts'; }
    $jetzt = $jetzt === null ? time() : (int) $jetzt;
    gardena_ansage_warte(function ($alt) use ($l, $jetzt) {
        foreach ($l as $e) { $alt[] = $e + array('zeit' => $jetzt); }
        return array(array_slice($alt, -50), null);
    });
    $php = (defined('PHP_BINARY') && PHP_BINARY !== '' && is_executable(PHP_BINARY) && stripos(basename(PHP_BINARY), 'php') === 0 && stripos(basename(PHP_BINARY), 'fpm') === false) ? PHP_BINARY : 'php';
    $befehl = 'for f in /proc/$$/fd/*; do n=${f##*/}; [ "$n" -gt 2 ] 2>/dev/null && eval "exec $n>&-"; done; '
            . 'exec ' . escapeshellarg($php) . ' -r ' . escapeshellarg('chdir(dirname($argv[1])); $_SERVER["SCRIPT_FILENAME"] = $_SERVER["PHP_SELF"] = $argv[1]; require $argv[1]; gardena_ansage_senden();') . ' -- ' . escapeshellarg(__DIR__ . '/header.inc.php');
    $aus = array();
    $rc = 1;
    @exec('bash -c ' . escapeshellarg($befehl) . ' </dev/null >/dev/null 2>&1 &', $aus, $rc);
    return $rc === 0 ? 'gestartet' : 'kein_start';
}

/** Das Sprechtoken aus Alexa-NG und Chromecast4lox uebernehmen (Stamm 1.3.1). Schreibt NUR bei einer Aenderung, nennt nie das Token. */
function gardena_ansage_token_pflegen($cfg = null)
{
    if ($cfg === null) { $cfg = gardena_ansage_conf(); }
    list($neu, $her2, $g) = ansage_token_abgleich(gardena_ansage_tts($cfg), isset($cfg['ansage_token_herkunft']) ? $cfg['ansage_token_herkunft'] : array(), gardena_ansage_k());
    if (!$g) { return false; }
    $cfg = gardena_ansage_conf();
    $cfg['tts'] = $neu;
    $cfg['ansage_token_herkunft'] = $her2;
    if (!gardena_ansage_conf_schreiben($cfg)) { return false; }
    gardena_ansage_zeile('Ansage: Sprechtoken uebernommen (' . implode(', ', $g) . ').');
    return true;
}

/** Der Block fuer Testansage und Pruefzeile: uebernommene Token aufgeloest. Nur im Speicher. */
function gardena_ansage_vor_ort($cfg = null)
{
    if ($cfg === null) { $cfg = gardena_ansage_conf(); }
    return ansage_tafel_einreihen(ansage_token_fuer_lauf(gardena_ansage_tts($cfg), isset($cfg['ansage_token_herkunft']) ? $cfg['ansage_token_herkunft'] : array(), gardena_ansage_k()), gardena_ansage_regeln($cfg), gardena_ansage_k(), true);     // Stamm 1.4.0: die Tafel, wenn sie bereitsteht
}

/** Der Block fuer die Pruefzeile: nur die eingerichteten Ziele; ist keines eingerichtet, sagt die Zeile "aus" statt eines Kreuzes. */
function gardena_ansage_pruefblock($cfg = null)
{
    if ($cfg === null) { $cfg = gardena_ansage_conf(); }
    $t = gardena_ansage_tts($cfg);
    if ($t['mode'] === 'aus') { return $t; }
    list($b) = ansage_ziele_bereit(gardena_ansage_vor_ort($cfg), gardena_ansage_k());
    if ($b === null) { $t['mode'] = 'aus'; return $t; }
    return $b;
}

/** Die Lage im Reiter Test: Ziele, Nachtruhe, Schalter. Nur im geoeffneten Reiter (der Schalter fragt den Broker). */
function gardena_ansage_lage_html($cfg = null)
{
    if ($cfg === null) { $cfg = gardena_ansage_conf(); }
    $k = gardena_ansage_k();
    $o = array();
    foreach (ansage_regel_lage(gardena_ansage_tts($cfg), gardena_ansage_regeln($cfg), $k, true) as $z) {
        $o[] = '<div class="sm-hilfe">' . htmlspecialchars((string) $z[1], ENT_QUOTES, 'UTF-8') . '</div>';
    }
    return implode("\n", $o) . "\n";
}

/** Die Felder der Regeln fuer die Einmalmeldung (X-2). */
function gardena_ansage_regel_felder(array $anlaesse = array())
{
    return ansage_regeln_x2_felder($anlaesse);
}

/**
 * Im Vorgang sprechen, wo der Rufer das Ergebnis braucht (Antwort an Loxone, Befehl): Regeln aus dem Stamm mit "dringend, ohne Sperre" - es zaehlt nur der Schalter.
 * Schalter gesetzt: stand -1, Kennung SCHALTER. Nichts bereit oder Original-Audioserver: wie bisher ansage_sprechen(), damit die Antwort sagt, was fehlt.
 */
function gardena_ansage_direkt($text, array $e = array(), $tts = null)
{
    $conf = gardena_ansage_conf();
    $k = gardena_ansage_k();
    $t = $tts === null ? gardena_ansage_tts($conf) : $tts;
    $a = ansage_regel_sprechen(array($e + array('schluessel' => 'direkt', 'text' => (string) $text, 'dringend' => true, 'sperre_min' => 0)), $t, gardena_ansage_regeln($conf), $k);
    if ($a['r'] !== null) { return $a['r']; }
    if ($a['regel'] === 'SCHALTER') {
        return array('stand' => -1, 'kennung' => 'SCHALTER', 'art' => isset($t['mode']) ? (string) $t['mode'] : '-', 'http' => 0, 'zeile' => '', 'zeichen' => 0);
    }
    return ansage_sprechen((string) $text, $t, $k);
}

/**
 * Der Sender: eigene Sperre, nimmt die Warteliste und spricht nach den Regeln. "aus" und "kein Ziel eingerichtet" hinterlassen keine Zeile;
 * ein gescheitertes Ziel genau eine je Aenderung (ab Werk EIN darf kein Protokoll vollaufen). Text und Token stehen nie im Protokoll.
 */
function gardena_ansage_senden($jetzt = null, $noch = 20)
{
    $d = gardena_ansage_ordner();
    if (!is_dir($d)) { @mkdir($d, 0775, true); }
    $fh = @fopen(meld_ort($d . '/ansage_senden.lock'), 'c');
    if ($fh === false || !flock($fh, LOCK_EX | LOCK_NB)) { return 'laeuft'; }
    $erg = 'nichts';
    $l = gardena_ansage_warte(function ($alt) { return array(array(), $alt); });
    $jetzt = $jetzt === null ? time() : (int) $jetzt;
    $frisch = array();
    foreach (is_array($l) ? $l : array() as $e) {
        if (is_array($e) && isset($e['zeit']) && $jetzt - (int) $e['zeit'] <= GARDENA_ANSAGE_HOECHSTALTER) { $frisch[] = $e; }
    }
    $frisch = meld_ueberholt($frisch);
    if ($frisch) {
        $conf = gardena_ansage_conf();
        gardena_ansage_token_pflegen($conf);
        $conf = gardena_ansage_conf();
        gardena_meld_senden($frisch, $conf);     // 1.2.37: dieselben Anlaesse an SignalBot (eigene Haken)
        $frisch = gardena_meld_nur_ansage($frisch, $conf);     // die Ansage nur mit ihrem eigenen Haken
        $a = ansage_regel_sprechen($frisch, gardena_ansage_tts($conf), gardena_ansage_regeln($conf), gardena_ansage_k());
        $erg = $a['regel'] !== '' ? $a['regel'] : 'gesprochen';
        if ($a['r'] !== null) {
            $merk = $d . '/ansage_lage.txt';
            $lage = $a['r']['stand'] === 1 ? 'gesprochen' : ansage_kurz($a['r']);
            if ($a['r']['stand'] === 1 || (string) @file_get_contents($merk) !== $lage) { gardena_ansage_zeile('Ansage: ' . ansage_regel_kurz($a)); }
            @file_put_contents($merk, $lage);
        } elseif (!in_array($a['regel'], array('AUS', 'KEIN_ZIEL', 'KEIN_TEXT'), true)) {     // KEIN_TEXT: alles war nur fuer SignalBot
            gardena_ansage_zeile('Ansage entfaellt: ' . ansage_regel_kurz($a));
        }
    }
    flock($fh, LOCK_UN);
    fclose($fh);
    // was waehrend des Sendens dazukam, traf auf die Sperre
    if ($noch > 0 && gardena_ansage_warte(function ($alt) { return array($alt, count($alt)); })) { gardena_ansage_senden($jetzt, $noch - 1); }
    return $erg;
}

/** Die Orte, an denen vergeblich gesucht wurde (leer, wenn die Abschrift geladen ist). */
function gardena_ansage_gesucht()
{
    return function_exists('ansage_sprechen') ? array() : gardena_ansage_kandidaten();
}

/** Erlaubte Ausgabearten: alle des Moduls ausser 'audioserver' (kein Antwortweg, auf dem Loxone den Text abholt). */
function gardena_ansage_modi()
{
    /* Nachtwelle N6 (1.2.22, Pflegewelle 22): dazu Sonos4Lox und, ab Modul 1.1.4, SonoX (ungemessen, kein Sonos im
     * Haus; das Modul prueft Installation und Zone bzw. Raum). Weitere Ausgabeziele (Tabelle, 'ziele') seit 1.2.22
     * mit Stamm 1.2.1 - ga_mit_zielen() unten; ohne Tabelle wie 1.1.4. Die Fassungspruefung schuetzt vor einer zuerst
     * geladenen aelteren Abschrift (Modul 1.1.4, Kopf "Wer 'sonox' anbietet"). */
    $m = array('aus', 'musicserver', 'ms4h', 'custom', 'alexang', 'cc4lox', 'sonos4lox');
    if (defined('ANSAGE_FASSUNG') && version_compare(ANSAGE_FASSUNG, '1.1.4', '>=')) { $m[] = 'sonox'; }
    return $m;
}

/** Welle Mehrfach-Ziele (Sprachmodul 1.2.1): bietet diese Linie die Tabelle der weiteren Ausgabeziele an? Nur, wenn die
 *  geladene Abschrift sie kann - laden zwei Abschriften im selben Prozess, gilt die zuerst geladene. */
function ga_mit_zielen() {
    return version_compare(ANSAGE_FASSUNG, '1.2.0', '>=') && function_exists('ansage_ziele_html')
        && function_exists('ansage_ziele_pruefen') && function_exists('ansage_testknoepfe_html');
}

/** Welle Mehrfach-Ziele (Sprachmodul 1.2.1), X-2 mit flachen Schluesseln (name.N): die Felder der Tabelle heissen im
 *  Formular name[N] (N = 2..6, ansage_ziel_feldnamen()). ga_ziele_x2_name() macht daraus name.N (Beanstandung und
 *  Markierung), ga_ziele_x2_post() aus den gesammelten Eingaben wieder das POST der Tabelle (ziele_post). */
function ga_ziele_x2_name($n) {
    return is_string($n) ? (string) preg_replace('/^(tts_ziel_[a-z]+)\[([2-9])\]\z/', '$1.$2', $n) : $n;
}
function ga_ziele_x2_post(array $werte) {
    $p = array();
    foreach ($werte as $k => $v) {
        if (is_string($v) && preg_match('/^(tts_ziel_[a-z]+)\.([2-9])\z/', (string) $k, $m)) { $p[$m[1]][(int) $m[2]] = $v; }
    }
    return isset($p['tts_ziel_art']) ? $p : null;
}

/** Welle Mehrfach-Ziele (1.2.22): die gemeinsamen Stuecke rufen <px>_ansage_k() und <px>_log($text) mit dem Praefix ga -
 *  zwei Einzeiler auf die Funktionen der Linie (gardena_log() nimmt Stufe und Text). */
function ga_ansage_k() { return gardena_ansage_k(); }
function ga_log($text) { gardena_log('INF', $text); }

/** Optionen fuer Formular-Baustein und Formular-Lesen. */
function gardena_ansage_opt()
{
    return array('modi' => gardena_ansage_modi());
}

/** Die Anlaesse: Formularfeld => Schluessel der gardena.cfg. */
function gardena_ansage_anlaesse()
{
    return array('ansage_beendet' => 'ANSAGE_BEENDET', 'ansage_stoerung' => 'ANSAGE_STOERUNG',
                 'ansage_batterie' => 'ANSAGE_BATTERIE');
}

/** Den Block tts fuer die gardena.cfg kodieren: JSON, ohne Semikolon (siehe oben). */
function gardena_tts_kodieren($tts)
{
    $js = json_encode(is_array($tts) ? $tts : array(), JSON_UNESCAPED_SLASHES);
    return is_string($js) ? str_replace(';', '\u003b', $js) : '';
}

/**
 * 1.2.30: Den Vermerk ansage_token_herkunft fuer die Zeile ANSAGE_HERKUNFT kodieren. Ein leerer Vermerk wird "{}",
 * nicht "[]": gardena_ini_wert() nimmt ein fuehrendes '[' weg (sonst eroeffnete die Zeile einen Abschnitt), und bis
 * 1.2.29 stand nach jedem Speichern der Sprachausgabe ohne uebernommenes Token "ANSAGE_HERKUNFT=]" in der Datei -
 * kein JSON; das Plugin las es als leeren Vermerk (gemessen 15.11.2026 an 1.2.29 unter PHP 7.4 und 8.4,
 * Pruefung-GardenaSmartSystem-1.2.30/proben/herkunft_leer_1.2.29.txt). Gelesen wird "{}" wie bisher als leeres Feld.
 */
function gardena_herkunft_kodieren($h)
{
    return (is_array($h) && $h) ? gardena_tts_kodieren($h) : '{}';
}

/**
 * Den Block tts aus einer gelesenen Konfiguration, vervollstaendigt (ab Werk
 * 'aus'). $kaputt: der Schluessel TTS ist da, aber kein JSON-Objekt - dann gilt
 * 'aus' (ein Schutz faellt geschlossen aus), und der Reiter Test sagt es.
 */
function gardena_tts_aus_cfg($cfg, &$kaputt = null)
{
    $kaputt = false;
    $roh = (is_array($cfg) && isset($cfg['TTS']) && !is_array($cfg['TTS'])) ? trim((string) $cfg['TTS']) : '';
    $d = array();
    if ($roh !== '') {
        $d = json_decode($roh, true);
        if (!is_array($d)) { $d = array(); $kaputt = true; }
    }
    if (!function_exists('ansage_vervollstaendigen')) { return $d; }
    if ($roh === '') { $d = ansage_werk_block(); }     // 1.2.23: nie gesetzt = ab Werk EIN
    list($t) = ansage_vervollstaendigen($d, 'aus');
    return $t;
}

/** Der Block tts der geltenden Konfiguration. */
function gardena_tts()
{
    return gardena_tts_aus_cfg(gardena_config());
}

/** Ist eine Ausgabeart gewaehlt? */
function gardena_ansage_an($tts)
{
    return is_array($tts) && isset($tts['mode']) && is_string($tts['mode']) && $tts['mode'] !== 'aus'
        && in_array($tts['mode'], gardena_ansage_modi(), true);
}

/** Der Kontext des Moduls: Webport, Kopfzeile, Ordner fuer <art>_letzte.json, Texte aus der Sprachdatei. */
function gardena_ansage_k()
{
    $home = gardena_lbhome();
    $d = isset($GLOBALS['lbpdatadir']) ? (string) $GLOBALS['lbpdatadir'] : '';
    return array(
        'werk' => ansage_werk_modus(),
        'port' => ansage_webport($home !== '' ? $home . '/config/system/general.json' : ''),
        'kopf' => array('User-Agent: LoxBerry GardenaSmartSystem'),
        'ordner' => ($d !== '' && gardena_lage() !== '' && @is_dir($d)) ? $d : '',
        't' => function ($s) { return gardena_t($s); },
        /* K_TTS_EINTRAG: den Satz bringt das Modul seit 1.1.2 selbst mit; die Umlenkung auf
         * EINST.SICH_TTS_EINTRAG ist seit 1.2.18 gestrichen (X-10). Ab Werk aus - kein 'werk'. */
    );
}

/** Der Merker der Anlaesse im Datenordner; '' = nicht installiert oder kein Datenordner bekannt. */
function gardena_ansage_merker_datei()
{
    $d = isset($GLOBALS['lbpdatadir']) ? (string) $GLOBALS['lbpdatadir'] : '';
    if ($d === '' || gardena_lage() === '') { return ''; }
    return rtrim($d, '/') . '/ansage_ereignisse.json';
}

/** Den Merker lesen: array('t', 'geraete' => id => Zustand, 'gesagt' => "anlass|id" => Zeit, 'letzte'). */
function gardena_ansage_merker_lesen()
{
    $f = gardena_ansage_merker_datei();
    $m = ($f !== '' && function_exists('meld_merker_lesen')) ? json_decode(meld_merker_lesen($f), true) : null;
    if (!is_array($m)) { $m = array(); }
    $m += array('t' => 0, 'geraete' => array(), 'gesagt' => array(), 'letzte' => array());
    foreach (array('geraete', 'gesagt', 'letzte') as $s) { if (!is_array($m[$s])) { $m[$s] = array(); } }
    return $m;
}

/** Den Merker schreiben. Rueckgabe wie meld_merker_schreiben(). */
function gardena_ansage_merker_schreiben(array $m)
{
    return meld_merker_schreiben(gardena_ansage_merker_datei(),
        (string) json_encode($m, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE), 0600);
}

/** Ausgeschaltet: die Zustaende der Geraete vergessen; wann zuletzt gemeldet wurde, bleibt stehen. */
function gardena_ansage_vergessen()
{
    $m = gardena_ansage_merker_lesen();
    if (!$m['geraete']) { return; }
    $m['geraete'] = array();
    gardena_ansage_merker_schreiben($m);
}

/** Ist der Haken gesetzt und die Stoerung dieses Geraets seit $seit wirklich angesagt worden? */
function gardena_ansage_schon($anlass, $id, $seit, $cfg)
{
    $anl = gardena_ansage_anlaesse(); $f = $anl['ansage_' . $anlass];
    return isset($cfg[$f]) && (string) $cfg[$f] === '1' && ansage_gesprochen($anlass . '|' . $id, $seit, gardena_ansage_tts($cfg), gardena_ansage_k());
}

/** Ein Wert eines Dienstes in Grossbuchstaben, sonst ''. */
function gardena_ansage_wert($dev, $dienst, $attr)
{
    return (is_array($dev) && isset($dev['services'][$dienst][$attr]['value'])
            && is_scalar($dev['services'][$dienst][$attr]['value']))
        ? strtoupper(trim((string) $dev['services'][$dienst][$attr]['value'])) : '';
}

/**
 * Die Anlaesse eines Abrufs erkennen und ansagen. Gerufen von gardenaMain.php
 * nach dem Senden, mit dem frischen Abbild ($cache wie devices_cache.json) und
 * der Konfiguration $g. Ab Werk (Ausgabeart aus) kehrt die Funktion sofort
 * zurueck: kein Merker, keine Anfrage, keine Protokollzeile.
 *
 *   beendet   VALVE.activity war MANUAL_WATERING/SCHEDULED_WATERING, ist CLOSED.
 *             Der Vorzustand muss aus dem letzten Lauf stammen (hoechstens
 *             3 x Takt, mindestens 30 min alt) - nach einer Abrufsperre waere
 *             "beendet" Stunden spaeter keine Nachricht mehr.
 *   stoerung  VALVE.state wird ERROR (vorher nicht ERROR oder unbekannt).
 *   batterie  COMMON.batteryState wird LOW oder REPLACE_NOW, nicht am Maeher;
 *             hoechstens einmal je 24 h und Geraet; haelt sie an, danach.
 * Was in die Sperre von Ansage oder Meldung fiel und anhaelt, wird danach nachgeholt (gardena_meld_nachholen()).
 * Ausgeschaltetes (alles, ein Anlass, ein Geraet) wird nicht gemerkt.
 * Geraete mit mehreren Ventilen (Entscheidung 10) sagen kein Ventilereignis an:
 * welches Ventil der Wert meint, ist nicht gemessen. Ausgenommene Geraete sagen
 * nichts an. Alle Saetze eines Laufs gehen als EINE Ansage hinaus; ins
 * Protokoll kommen nur die Zahlen und das Ergebnis, nie Text oder Geraetename.
 */
function gardena_ansage_lauf($cache, $g)
{
    if (!function_exists('ansage_sprechen') || !function_exists('meld_merker_lesen')) { return; }       // beim Laden gemeldet
    $tts = gardena_tts_aus_cfg($g);
    if (!gardena_ansage_an($tts) && !gardena_meld_aktiv(gardena_ansage_conf())) {     // 1.2.37: auch fuer die Meldung an SignalBot
        gardena_ansage_vergessen();
        return;
    }
    $datei = gardena_ansage_merker_datei();
    if ($datei === '') {
        gardena_log_gebremst('ansage_merker', 'ERR', 'Sprachausgabe: kein Datenordner bekannt - ohne Merker '
            . 'keine Flankenerkennung, es wird nichts angesagt.');
        return;
    }
    $alt = gardena_ansage_merker_lesen();
    $neu = $alt;
    $jetzt = time();
    $frisch = ((int) $alt['t'] > 0 && $jetzt - (int) $alt['t'] <= max(1800, 3 * 60 * gardena_intervall($g)));
    $aus = gardena_ausgenommen($g);
    $haken = array();
    $ga_mc = gardena_ansage_conf();     // 1.2.37: Ansage (Ausgabeart und Haken) oder Meldung an SignalBot
    foreach (gardena_ansage_anlaesse() as $feld => $schl) {
        $haken[substr($feld, 7)] = gardena_meld_will(substr($feld, 7), $ga_mc);
    }
    $saetze = array();
    $zahl = array('beendet' => 0, 'stoerung' => 0, 'batterie' => 0);
    $abgewaehlt = 0;
    $gesperrt = 0;
    $von_bewaesserung = 0;
    $quellen = gardena_ansage_quelle_lesen();
    $locs = (is_array($cache) && isset($cache['locations']) && is_array($cache['locations'])) ? $cache['locations'] : array();
    foreach ($locs as $loc) {
        if (!is_array($loc) || !isset($loc['devices']) || !is_array($loc['devices'])) { continue; }
        foreach ($loc['devices'] as $id => $dev) {
            if (!is_array($dev)) { continue; }
            $id = (string) $id;
            $name = (isset($dev['name']) && is_scalar($dev['name']) && (string) $dev['name'] !== '') ? (string) $dev['name'] : $id;
            if (in_array($name, $aus, true) || in_array($id, $aus, true)) { unset($neu['geraete'][$id]); continue; }
            $sprech = trim((string) preg_replace('/[\x00-\x1F\x7F<>]+/', ' ', $name));
            if ($sprech === '' || preg_match('//u', $sprech) !== 1) { $sprech = $id; }
            $mehr = (isset($dev['mehrfach']['VALVE']) && is_numeric($dev['mehrfach']['VALVE']) && (int) $dev['mehrfach']['VALVE'] > 1);
            $akt = gardena_ansage_wert($dev, 'VALVE', 'activity');
            $bs = gardena_ansage_wert($dev, 'COMMON', 'batteryState');
            $v = (isset($alt['geraete'][$id]) && is_array($alt['geraete'][$id])) ? $alt['geraete'][$id] : null;
            $v_akt = ($v !== null && isset($v['akt'])) ? (string) $v['akt'] : '';
            $v_stoer = ($v !== null && !empty($v['stoer'])) ? 1 : 0;
            $v_batt = ($v !== null && isset($v['batt'])) ? (string) $v['batt'] : '';
            // Ein Zustand ohne Aussage (UNAVAILABLE, UNKNOWN, kein Wert) laesst den Stand stehen; ebenso, wenn schon angesagt ist und gerade niemand hoert.
            $gilt = function ($a, $war) use ($haken, $alt, $id, $ga_mc) {
                return $haken[$a] || ($war && gardena_ansage_schon($a, $id, isset($alt['gesagt'][$a . '|' . $id]) ? $alt['gesagt'][$a . '|' . $id] : 0, $ga_mc));
            };
            $zu = gardena_ansage_wert($dev, 'VALVE', 'state');
            $stoer = (!$mehr && ($zu === 'ERROR' || ($v_stoer && !in_array($zu, array('OK', 'WARNING'), true))) && $gilt('stoerung', $v_stoer)) ? 1 : 0;
            if (in_array($bs, array('', 'UNKNOWN'), true)) { $bs = $v_batt; }
            $batt = (!isset($dev['services']['MOWER']) && in_array($bs, array('LOW', 'REPLACE_NOW'), true) && $gilt('batterie', $v_batt !== '')) ? $bs : '';
            $flanken = array();
            if (!$mehr && $frisch && $akt === 'CLOSED'
                && in_array($v_akt, array('MANUAL_WATERING', 'SCHEDULED_WATERING'), true)) {
                /* 1.2.16 (Doppelansage, Frage 1 des Baus): ein Lauf, den das Plugin
                 * Bewaesserung ueber die Ventil-Schnittstelle geoeffnet oder
                 * geschlossen hat (quelle=bewaesserung), sagt hier nicht "beendet" -
                 * das sagt die Bewaesserung selbst. Erkannt am Merker des Endpunkts
                 * je Ventil-Dienst: Befehl der Bewaesserung, dessen Dauer zuzueglich
                 * der Abrufspanne noch nicht verstrichen ist. */
                $dienst = (isset($dev['services']['VALVE']['_service_id']['value'])
                           && is_scalar($dev['services']['VALVE']['_service_id']['value']))
                    ? (string) $dev['services']['VALVE']['_service_id']['value'] : '';
                $q = ($dienst !== '' && isset($quellen[$dienst])) ? $quellen[$dienst] : null;
                if ($q !== null && (int) $q['t'] <= $jetzt
                    && $jetzt - (int) $q['t'] <= (int) $q['sek'] + max(1800, 3 * 60 * gardena_intervall($g))) {
                    $von_bewaesserung++;
                } else {
                    $flanken['beendet'] = sprintf(gardena_t('ANSAGETEXT.BEENDET'), $sprech);
                }
            }
            $b_zuletzt = isset($alt['gesagt']['batterie|' . $id]) ? (int) $alt['gesagt']['batterie|' . $id] : 0;
            if ($batt !== '' && $v_batt === '' && $b_zuletzt > 0 && $jetzt - $b_zuletzt < 86400 && $b_zuletzt <= $jetzt) {
                $gesperrt++;
                $batt = '';     // der naechste Lauf prueft wieder
            }
            $wege = array();
            foreach (array('stoerung' => array($stoer === 1, $v_stoer === 1, 'STOERUNG'),
                           'batterie' => array($batt !== '', $v_batt !== '', $batt === 'LOW' ? 'BATTERIE' : 'BATTERIE_LEER')) as $anlass => $x) {
                $stand = !$x[0] ? 0 : ($x[1] ? 1 : 2);
                $wege[$anlass] = gardena_meld_nachholen($anlass . '|' . $id, $stand, $jetzt);
                if ($stand === 2 || $wege[$anlass] !== '') { $flanken[$anlass] = sprintf(gardena_t('ANSAGETEXT.' . $x[2]), $sprech); }
            }
            foreach ($flanken as $anlass => $satz) {
                if (!$haken[$anlass]) { $abgewaehlt++; continue; }
                $saetze[] = array('schluessel' => $anlass . '|' . $id, 'text' => $satz)     // 1.2.23: je Anlass und Geraet (Sperre, Nachtruhe aus dem Stamm)
                          + (empty($wege[$anlass]) ? array() : array('weg' => $wege[$anlass]));
                $zahl[$anlass]++;
                $neu['gesagt'][$anlass . '|' . $id] = $jetzt;
            }
            $neu['geraete'][$id] = array('akt' => $akt, 'stoer' => $stoer, 'batt' => $batt);
        }
    }
    $neu['t'] = $jetzt;
    /* 1.2.23: Regeln aus dem Stamm, gesprochen wird in einem eigenen Vorgang. Nichts hiervon ist dringend. */
    $r = null;
    if ($saetze) {
        gardena_ansage_token_pflegen();
        gardena_ansage_legen($saetze, $jetzt);
        $r = 1;
        $neu['letzte'] = array('t' => $jetzt, 'stand' => 1,
                               'anlaesse' => implode(',', array_keys(array_filter($zahl))));
    }
    if (gardena_ansage_merker_schreiben($neu) === '') {
        gardena_log_gebremst('ansage_merker_schreiben', 'ERR', 'Sprachausgabe: der Merker ' . $datei
            . ' liess sich nicht schreiben - dieselben Ereignisse koennen erneut angesagt werden.');
    }
    if ($r !== null) {
        gardena_log('INF', 'Ansage hingelegt (beendet ' . $zahl['beendet'] . ', Stoerung ' . $zahl['stoerung'] . ', Batterie ' . $zahl['batterie'] . ').');
    }
    if ($abgewaehlt > 0) {
        gardena_log('INF', 'Sprachausgabe: ' . $abgewaehlt . ' Ereignis(se) mit abgewaehltem Haken - nicht angesagt.');
    }
    if ($gesperrt > 0) {
        gardena_log_gebremst('ansage_batterie', 'INF', 'Sprachausgabe: ' . $gesperrt . ' Batteriemeldung(en) innerhalb von 24 h - '
            . 'kommt danach, wenn die Batterie dann noch schwach ist.', 86400);
    }
    if ($von_bewaesserung > 0) {
        gardena_log('INF', 'Sprachausgabe: ' . $von_bewaesserung . ' Bewaesserungsende(n) aus einem Lauf des Plugins '
            . 'Bewaesserung (quelle=bewaesserung) - hier nicht angesagt, das sagt die Bewaesserung selbst.');
    }
}

/* ------------------------------------------------------------------
 * Doppelansage mit dem Plugin Bewaesserung (1.2.16)
 * ------------------------------------------------------------------
 * Der Endpunkt (POST action=ventil) merkt sich je Ventil-Dienst den letzten
 * angenommenen Befehl mit quelle=bewaesserung: Zeit, Befehl, Dauer in Sekunden.
 * gardena_ansage_lauf() sagt "Bewaesserung beendet" fuer einen solchen Lauf
 * nicht an. Merker im Protokollordner (RAM-Scheibe; nach einem Neustart leer -
 * dann kommt hoechstens eine Ansage zu viel), Eintraege aelter als 24 h fallen weg.
 */
function gardena_ansage_quelle_datei()
{
    return gardena_log_datei('gardena_ansage_quelle.merker');
}

/** Einen angenommenen Befehl der Bewaesserung merken. Rueckgabe: geschrieben? */
function gardena_ansage_quelle_merken($dienst, $befehl, $sek)
{
    $f = gardena_ansage_quelle_datei();
    if ($f === '' || (string) $dienst === '') { return false; }
    $fh = @fopen($f, 'c+');
    if ($fh === false) { return false; }
    if (!flock($fh, LOCK_EX)) { fclose($fh); return false; }
    $d = json_decode((string) stream_get_contents($fh), true);
    if (!is_array($d)) { $d = array(); }
    $jetzt = time();
    foreach ($d as $k => $e) {
        if (!is_array($e) || !isset($e['t']) || (int) $e['t'] < $jetzt - 86400 || (int) $e['t'] > $jetzt + 5) { unset($d[$k]); }
    }
    $d[(string) $dienst] = array('t' => $jetzt, 'befehl' => (string) $befehl, 'sek' => max(0, (int) $sek));
    $js = (string) json_encode($d);
    $ok = ftruncate($fh, 0) && rewind($fh) && @fwrite($fh, $js) === strlen($js) && fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    return $ok;
}

/** Die gemerkten Befehle der Bewaesserung: Dienst => array('t', 'befehl', 'sek'). */
function gardena_ansage_quelle_lesen()
{
    $f = gardena_ansage_quelle_datei();
    if ($f === '' || !is_file($f)) { return array(); }
    $d = json_decode((string) @file_get_contents($f), true);
    $aus = array();
    foreach (is_array($d) ? $d : array() as $k => $e) {
        if (is_array($e) && isset($e['t'], $e['sek'])) {
            $aus[(string) $k] = array('t' => (int) $e['t'], 'befehl' => isset($e['befehl']) ? (string) $e['befehl'] : '',
                                      'sek' => (int) $e['sek']);
        }
    }
    return $aus;
}

/* Die Abschrift laden (seit 1.2.22 Stamm 1.2.1 mit weiteren Ausgabezielen, ga_mit_zielen(), Welle Mehrfach-Ziele).
 * Fehlt sie, laeuft alles andere unveraendert weiter;
 * die Zeile steht einmal je Stunde im Protokoll, Oberflaeche und Reiter Test
 * nennen die gesuchten Orte. */
if (!function_exists('ansage_sprechen')) {
    foreach (gardena_ansage_kandidaten() as $gak) {
        if (is_file($gak)) { require_once $gak; break; }
    }
    unset($gak);
    if (!function_exists('ansage_sprechen')) {
        gardena_log_gebremst('ansage_fehlt', 'ERR', 'Die gemeinsame Sprachausgabe (sprachausgabe.php) wurde nicht '
            . 'gefunden, gesucht in: ' . implode(', ', gardena_ansage_kandidaten()) . ' - es gibt keine Ansage, '
            . 'alles andere laeuft weiter.');
    }
}
/* 1.2.37: Statusmeldungen an SignalBot - das gemeinsame Modul meldung.php liegt neben sprachausgabe.php (dieselbe
 * Suchliste). Fehlt es, gibt es weder Ansage noch Meldung; alles andere laeuft weiter. */
if (!function_exists('meld_fassung')) {
    foreach (gardena_ansage_kandidaten() as $gak) {
        $gak = dirname($gak) . '/meldung.php';
        if (is_file($gak)) { require_once $gak; break; }
    }
    unset($gak);
    if (!function_exists('meld_fassung')) {
        gardena_log_gebremst('meldung_fehlt', 'ERR', 'Das Modul meldung.php wurde neben sprachausgabe.php nicht gefunden - '
            . 'es gibt weder Ansage noch Meldung, alles andere laeuft weiter.');
    }
}


/* ==================================================================
 * Gruppe 5 / MQTT (1.2.21): Fehlwerte, Namenstabelle und Hakenliste, Befehle ueber die Befehlsbruecke
 *
 * Grundlage: Musterprojekt/entwurf_gruppe5_ga.txt (E1-E18 nach Empfehlung bzw. nach
 * ENTSCHEIDUNGEN_GRUPPE5_MQTT.md), Bauvorschrift wz_bild/GRUPPE5_BAUVORSCHRIFT.md. Fuer Werte ueber das
 * MQTT-Gateway gibt es KEINE Importvorlage mehr: je Wert ein einfacher Virtueller Eingang, Name genau so,
 * wie das Gateway ihn vergibt (Gruppe 1 Nachtrag 2). Namen, Hakenliste und Pruefzeile kommen aus EINER
 * Funktion (gardena_mqtt_namen()); die Befehle aus Loxone gehen ueber die gemeinsame Befehlsbruecke
 * (bin/befehlsbruecke.php, Stammfassung) an DIESELBE Funktion wie der HTTP-Endpunkt
 * (gardena_befehl_ausfuehren(), gardena_abruf_starten()). Der UDP-Weg und die HTTP-Befehle bleiben fuer
 * bestehende Anlagen.
 * ================================================================== */

/**
 * Der Fehlwert eines Attributs, das die Wolke ohne Wert liefert (Entwurf ga 2.3, E4/E5; ENTSCHEIDUNGEN
 * Gruppe 5 Punkt 3): die zweiwertigen Zahlenfelder (online, maeht, station, offen, an, stoerung) 0 - sie
 * heissen seit 1.2.19 "1 bei bekanntem Wert, sonst 0", ihre Verbraucher sind Digitaleingaenge -; Boden- und
 * Lufttemperatur -999 (-1 Grad ist ein echter Wert); die uebrigen Zahlen der Grenzen-Tabelle -1. Gelesen aus
 * gardena_vorlage_grenzen(): MinVal traegt dort den Fehlwert, Vorlage und Sender laufen nicht auseinander.
 * Texte und unbekannte Attribute behalten "-" (ein Text "-" ist eine sichtbare Aussage; ohne Bereich kein
 * sicherer Fehlwert). Rueckgabe int oder '-'.
 */
function gardena_fehlwert($attribut)
{
    $a = (string) $attribut;
    if (in_array($a, gardena_zahlen_felder(), true)) { return 0; }
    $g = gardena_vorlage_grenzen();
    if (isset($g[$a]) && is_numeric($g[$a][0]) && (int) $g[$a][0] < 0) { return (int) $g[$a][0]; }
    return '-';
}

/** Das Basisthema, wie der Sender es bildet (gardenaMain.php: rtrim('/'), gardena_mqtt_thema()). */
function gardena_mqtt_basis($cfg)
{
    $t = gardena_mqtt_thema(is_array($cfg) && isset($cfg['MQTT_TOPIC']) && !is_array($cfg['MQTT_TOPIC'])
        ? rtrim((string) $cfg['MQTT_TOPIC'], '/') : '');
    return ($t !== '') ? $t : 'gardena';
}

/** Die Geraete des Abbilds: Liste array(Kennung, Name, Geraet). Ein Abbild aus einem Lauf fuehrt
 *  'locations' als Liste oder als Feld mit Schluesseln - beides wird gelesen. */
function gardena_abbild_geraete($cache)
{
    $aus = array();
    if (!is_array($cache) || empty($cache['locations']) || !is_array($cache['locations'])) { return $aus; }
    foreach ($cache['locations'] as $loc) {
        if (!is_array($loc) || empty($loc['devices']) || !is_array($loc['devices'])) { continue; }
        foreach ($loc['devices'] as $id => $dev) {
            if (!is_array($dev)) { continue; }
            $name = (isset($dev['name']) && !is_array($dev['name']) && (string) $dev['name'] !== '')
                ? (string) $dev['name'] : (string) $id;
            $aus[] = array((string) $id, $name, $dev);
        }
    }
    return $aus;
}

/** Das Lebenszeichen unter <basis>/Plugin/STATUS (Entwurf ga E6: bleibt dort): Name => array(Sprachschluessel,
 *  Zahl, V2-Haken). zeitstempel und ts gehen hinaus, die Musterseiten nehmen sie nicht (kein Alter, Regeln/07). */
function gardena_mqtt_lz_themen()
{
    return array('zaehler' => array('MQTT.Z_ZAEHLER', true, true), 'ok' => array('MQTT.Z_OK', true, true),
                 'werte' => array('MQTT.Z_WERTE', true, true), 'fehler' => array('MQTT.Z_FEHLER', false, true),
                 'zeitstempel' => array('MQTT.Z_ZEIT', true, false), 'ts' => array('MQTT.Z_TS', true, false));
}

/** Die V2-Haken je Dienst = die Attribute der vier Musterseiten (Entwurf ga 2.4). */
function gardena_v2_haken()
{
    return array('COMMON' => array('online', 'batteryLevel', 'rfLinkLevel'),
                 'MOWER' => array('maeht', 'station', 'stoerung', 'operatingHours', 'activity', 'lastErrorCode'),
                 'VALVE' => array('offen', 'stoerung', 'activity'),
                 'POWER_SOCKET' => array('an', 'stoerung', 'activity'),
                 'SENSOR' => array('soilHumidity', 'soilTemperature', 'ambientTemperature', 'lightIntensity'));
}

/** Bedeutung eines Attributs fuer die Namenstabelle (LOX.N_<ATTRIBUT>, sonst LOX.N_SONST) - Klartext, die
 *  Oberflaeche maskiert bei der Ausgabe. */
function gardena_mqtt_bedeutung($attr)
{
    $k = 'LOX.N_' . strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', (string) $attr));
    $t = gardena_t($k);
    return ($t === $k) ? sprintf(gardena_t('LOX.N_SONST'), (string) $attr) : $t;
}

/** Einheit ohne Formatzeichen: "<v.1> Grad C" -> "Grad C". */
function gardena_mqtt_einheit_text($e)
{
    return trim(preg_replace('/<v(\.\d)?>/', '', (string) $e));
}

/** Noncached unter Gateway V2 (Nachtwelle N6, Nachtrag 29.10.): das Lebenszeichen Plugin/STATUS/ok und status/befehle
 *  unter der Basis - V2 reicht einen gleichbleibenden Wert nach einem Neustart des Miniservers sonst nicht neu weiter.
 *  EINE Quelle fuer Namenstabelle, Hakenliste (Spalte Noncached) und Selbsttest. Volle Themen. */
function gardena_mqtt_noncached($basis)
{
    return array(gardena_wert_thema($basis, 'Plugin', 'STATUS', 'ok'), $basis . '/status/befehle');
}

/**
 * Die Namenstabelle (Reiter "Einbindung in Loxone", Schritt 3) - EINE Liste fuer Tabelle, Hakenliste und
 * Pruefzeile (Entwurf ga 2.4). Dieselbe Schleife wie die Themenliste im Reiter MQTT: ausgenommene Geraete
 * fehlen, die Zahlenfelder ueber gardena_mit_zahlen(); dazu das Lebenszeichen und status/befehle (sendet die
 * Befehlsbruecke). Je Zeile: thema, name (Gateway-Name), geraet, dienst, attribut, zahl, bedeutung (Text),
 * bereich, fehlwert (null = keiner), retained, haken (V2), im_muster, noncached (seit 1.2.22).
 */
function gardena_mqtt_namen($cache, $cfg)
{
    $basis = gardena_mqtt_basis($cfg);
    $nc = gardena_mqtt_noncached($basis);
    $grenzen = gardena_vorlage_grenzen();
    $haken = gardena_v2_haken();
    $ausg = gardena_ausgenommen($cfg);
    $aus = array();
    foreach (gardena_abbild_geraete($cache) as $g) {
        list($id, $name, $dev) = $g;
        if (in_array($name, $ausg, true) || in_array($id, $ausg, true)) { continue; }
        if (empty($dev['services']) || !is_array($dev['services'])) { continue; }
        foreach ($dev['services'] as $typ => $attrs) {
            if (!is_array($attrs)) { continue; }
            foreach (gardena_mit_zahlen($typ, $attrs) as $a => $v) {
                if ($a === '_service_id' || !is_array($v) || !array_key_exists('value', $v)) { continue; }
                $a = (string) $a;
                $bekannt = isset($grenzen[$a]);
                $zahl = $bekannt || (!gardena_wert_fehlt($v['value']) && is_numeric(gardena_wert_flach($v['value'])));
                $fw = $bekannt ? gardena_fehlwert($a) : null;
                if ($bekannt) {
                    $min = ($fw !== '-' && (int) $fw < (int) $grenzen[$a][0]) ? (int) $fw : (int) $grenzen[$a][0];
                    $u = gardena_mqtt_einheit_text($grenzen[$a][2]);
                    $bereich = $min . " \u{2026} " . $grenzen[$a][1] . ($u !== '' ? ' ' . $u : '');
                } else {
                    $bereich = $zahl ? gardena_t('LOX.M_ZAHL') : gardena_t('LOX.M_TEXT');
                }
                $h = isset($haken[(string) $typ]) && in_array($a, $haken[(string) $typ], true);
                $aus[] = array('thema' => gardena_wert_thema($basis, $name, $typ, $a),
                               'name' => gardena_wert_eingang($basis, $name, $typ, $a),
                               'geraet' => $name, 'dienst' => (string) $typ, 'attribut' => $a, 'zahl' => $zahl,
                               'bedeutung' => gardena_mqtt_bedeutung($a), 'bereich' => $bereich,
                               'fehlwert' => ($fw === '-' ? null : $fw), 'retained' => gardena_retain($name, $typ, $a),
                               'haken' => $h, 'im_muster' => $h,
                               'noncached' => in_array(gardena_wert_thema($basis, $name, $typ, $a), $nc, true));
            }
        }
    }
    $lz = gardena_lz_vorlage();
    foreach (gardena_mqtt_lz_themen() as $a => $d) {
        $bereich = isset($lz[$a]) ? $lz[$a][0] . " \u{2026} " . $lz[$a][1] : gardena_t('LOX.M_TEXT');
        $aus[] = array('thema' => gardena_wert_thema($basis, 'Plugin', 'STATUS', $a),
                       'name' => gardena_wert_eingang($basis, 'Plugin', 'STATUS', $a),
                       'geraet' => 'Plugin', 'dienst' => 'STATUS', 'attribut' => $a, 'zahl' => $d[1],
                       'bedeutung' => gardena_t($d[0]), 'bereich' => $bereich, 'fehlwert' => null, 'retained' => false,
                       'haken' => $d[2], 'im_muster' => $d[2],
                       'noncached' => in_array(gardena_wert_thema($basis, 'Plugin', 'STATUS', $a), $nc, true));
    }
    $aus[] = array('thema' => $basis . '/status/befehle', 'name' => str_replace('/', '_', $basis . '/status/befehle'),
                   'geraet' => 'Plugin', 'dienst' => 'status', 'attribut' => 'befehle', 'zahl' => true,
                   'bedeutung' => gardena_t('BEFEHL.TH_STATUS'), 'bereich' => "-1 \u{2026} 1", 'fehlwert' => null,
                   'retained' => false, 'haken' => true, 'im_muster' => false,
                   'noncached' => in_array($basis . '/status/befehle', $nc, true));
    return $aus;
}

/** Hakenliste fuer Gateway V2 (Entwurf ga 2.4): die Werte der Musterseiten je vorhandenem Geraet und
 *  status/befehle - mit den vier Beispielgeraeten 26 Zahlen + 5 Texte (alle mit Texteingang auf den Musterseiten)
 *  + status/befehle = 32 Haken. Noncached seit 1.2.22: Plugin/STATUS/ok und status/befehle
 *  (gardena_mqtt_noncached()). */
function gardena_mqtt_hakenliste($cache, $cfg)
{
    $aus = array();
    foreach (gardena_mqtt_namen($cache, $cfg) as $z) {
        if ($z['haken']) { $aus[] = $z; }
    }
    return $aus;
}

/* ---------------- Gateway V2: Selbsttest der Haken (Nachtwelle N6, 1.2.22) ---------------- */

/** Die angehakten Themen des MQTT-Gateways V2 (gesund.php): Thema => Noncached, null = nicht lesbar. */
function gardena_v2_abos($daten)
{
    return gesund_abos($daten);
}

/** Soll gegen Ist (gesund.php): array(1|0, fehlt, noncached_fehlt, noncached_zu_viel, angehakt, soll). */
function gardena_v2_haken_abgleich(array $soll, array $abo)
{
    return gesund_haken_abgleich($soll, $abo);
}

/**
 * Das Soll fuer den Selbsttest: gardena_mqtt_hakenliste() - DIESELBE Funktion wie die Hakenliste im Reiter "Einbindung in Loxone"
 * (Regeln/07), mit ihren Textthemen (die Musterseiten haben dafuer Texteingaenge) und Noncached aus gardena_mqtt_noncached().
 */
function gardena_v2_haken_soll($cache, $cfg)
{
    $aus = array();
    foreach (gardena_mqtt_hakenliste($cache, $cfg) as $z) {
        $aus[] = array('thema' => $z['thema'], 'name' => $z['name'], 'noncached' => !empty($z['noncached']));
    }
    return $aus;
}

/**
 * Selbsttestzeile "Gateway V2: sind alle Datenpunkte der Hakenliste angehakt?" (Nachtwelle N6, Vorschrift Punkt 4):
 * array(1|0|2, Text ohne Markup). 1 alle Haken da und Noncached wie in der Hakenliste; 0 es fehlt ein Haken oder
 * Noncached stimmt nicht (mit Namen); 2 trifft nicht zu (MQTT dieses Plugins aus, Gateway V1) oder nicht
 * feststellbar (Fassung 0, keine Wurzel, subscriptions.json nicht lesbar). Liest nur.
 */
function gardena_v2_haken_lage($cache, $cfg)
{
    if ((string) $cfg['MQTT_ENABLED'] !== '1') {
        return array(2, gardena_t('TEST.V2_AUS'));
    }
    $fassung = (int) gardena_gateway_fassung();
    $home = rtrim((string) gardena_lbhome(), '/');
    if ($fassung === 0 || $home === '') {
        return array(2, gardena_t('TEST.V2_UNKLAR'));
    }
    if ($fassung < 2) {
        return array(2, gardena_t('TEST.V2_V1'));
    }
    $abo = gardena_v2_abos(@json_decode((string) @file_get_contents($home . '/config/system/subscriptions.json'), true));
    if ($abo === null) {
        return array(2, gardena_t('TEST.V2_UNKLAR'));
    }
    $liste = gardena_v2_haken_soll($cache, $cfg);
    if (!$liste) {
        return array(2, gardena_t('TEST.V2_LEER'));   // leere Hakenliste: kein Urteil (Hausform wie N7)
    }
    list($ok, $fehlt, $nc_fehlt, $nc_zuviel, $da, $soll) = gardena_v2_haken_abgleich($liste, $abo);
    $txt = sprintf(gardena_t('TEST.V2_ZAHL'), $da, $soll);
    if ($fehlt) {
        $txt .= ' ' . sprintf(gardena_t('TEST.V2_FEHLT'), implode(', ', array_slice($fehlt, 0, 12))
            . (count($fehlt) > 12 ? ' …' : ''));
    }
    if ($nc_fehlt) {
        $txt .= ' ' . sprintf(gardena_t('TEST.V2_NC_FEHLT'), implode(', ', $nc_fehlt));
    }
    if ($nc_zuviel) {
        $txt .= ' ' . sprintf(gardena_t('TEST.V2_NC_ZUVIEL'), implode(', ', $nc_zuviel));
    }
    return array($ok, $txt);
}

/** Ab diesem Alter gilt der letzte Erfolg als ueberfaellig (Reiter Test und Healthcheck): vier Abstaende, in s. */
function gardena_frist($cfg) { return 4 * 60 * gardena_intervall($cfg); }

/** Wie gesund_b_alter(), aber nach dem Speichern und nach dem Ende einer Abrufsperre ($seit Sekunden her) zaehlt die Frist neu. */
function gardena_gesund_alter($was, $alter, $grenze, $warn, $seit)
{
    $l = gesund_b_alter($was, $alter, $grenze, $warn);
    if ($l === null || $seit < 0) { return $l; }
    $jung = gesund_b_alter($was, $alter < 0 ? $seit : min($alter, $seit), $grenze, $warn);
    return array($jung === null ? 6 : max($l[0], $jung[0]), $l[1]);
}

/** Die Fakten fuer den Healthcheck (gesund.php); schreibt nichts, kein Netz. */
function gardena_gesund_lage()
{
    $datei = gardena_konfigdatei();
    $ordner = dirname($datei);
    $zweit = gardena_ini_lesen(gardena_sicherung_zweitschrift()[1]);
    $c = gardena_config();
    // Bewusst geloeschte Zugangsdaten gehen auch in die Zweitschrift, siehe gardena_cfg_write().
    $verloren = gardena_cfg_verloren($datei) !== '';
    $kaputt = $verloren || gardena_cfg_zustand($datei) === 'unlesbar'
        || (trim((string) $c['CLIENT_ID']) === '' && gardena_ini_feld($zweit, 'CLIENT_ID') !== '');
    $an = !$kaputt && (string) $c['ENABLED'] === '1';
    $mqtt = (string) $c['MQTT_ENABLED'] === '1';
    $udp = (string) $c['UDP_ENABLED'] !== '0';
    $fehlt = array();
    foreach (array('CLIENT_ID', 'CLIENT_SECRET') as $k) {
        if (trim((string) $c[$k]) === '') { $fehlt[] = gardena_t('EINST.' . $k); }
    }
    $st = gardena_status_lesen($ordner);
    $jetzt = time();
    $alter = $st['letzter_erfolg'] > 0 ? max(0, $jetzt - (int) $st['letzter_erfolg']) : -1;
    $cache = $an ? gesund_json($ordner . '/devices_cache.json') : null;
    $b = array($verloren ? array(3, gesund_t('KONFIG_FEHLT')) : gesund_b_konfig($kaputt));
    if ($kaputt) {
        $alter = -1;
    } elseif (!$an) {
        $b[] = count($fehlt) === 2 ? gesund_b_einrichten() : gesund_b_aus();
    } elseif ($fehlt) {
        $b[] = gesund_b_fehlt($fehlt);
    } elseif (!$mqtt && !$udp) {
        $b[] = array(6, gardena_t('GESUND.KEIN_WEG'));
    } else {
        $general = gesund_json(gardena_lbhome() . '/config/system/general.json');
        $ms = isset($general['Miniserver'][(string) $c['MINISERVER']]) ? $general['Miniserver'][(string) $c['MINISERVER']] : array();
        if ($udp && empty($ms['Ipaddress']) && empty($ms['Cloudurl'])) {
            $b[] = array($mqtt ? 4 : 3, gesund_b_miniserver(false, empty($general['Miniserver']) ? '' : $c['MINISERVER'])[1]);
        }
        $frist = gardena_frist($c);
        $sperre = gardena_sperre_bis($ordner);
        $seit = gesund_dateialter($datei);
        if ($st['sperre_bis'] > 0) { $seit = min($seit, max(0, $jetzt - (int) $st['sperre_bis'])); }
        if ($sperre) { $b[] = array(4, sprintf(gardena_t('GESUND.KONTINGENT'), gesund_dauer($sperre - $jetzt))); }
        if (!empty($st['konto_leer'])) {
            $b[] = array(4, gardena_t('ALLG.KEINE_GERAETE'));
            $b[] = gardena_gesund_alter('LAUF', $jetzt - (int) $st['letzter_lauf'], max(3600, 3 * $frist), $frist, $seit);
        } else {
            $b[] = gardena_gesund_alter('ABRUF', $alter, $sperre ? 86400 + $frist : max(3600, 3 * $frist), $sperre ? null : $frist,
                $sperre ? -1 : $seit);
        }
        if (($alter < 0 || $alter > $frist) && preg_match('/^Anmeldung fehlgeschlagen: OAuth2: HTTP 40[013]/', (string) $st['fehler'])) {
            $b[] = array(4, gardena_t('GESUND.ANMELDUNG'));
        }
        $still = array();
        $leer = array();
        $n = 0;
        $aus = gardena_ausgenommen($c);
        foreach (empty($st['konto_leer']) ? gardena_abbild_geraete($cache) : array() as $g) {
            list($id, $name, $dev) = $g;
            if (in_array($name, $aus, true) || in_array($id, $aus, true)) { continue; }
            $n++;
            $funk = isset($dev['services']['COMMON']) ? gardena_zahlen_ableiten('COMMON', $dev['services']['COMMON']) : array();
            if (isset($funk['online']) && $funk['online'] === 0) { $still[] = $name; }
            if (!isset($dev['services']['MOWER']) && in_array(gardena_ansage_wert($dev, 'COMMON', 'batteryState'), array('LOW', 'REPLACE_NOW'), true)) { $leer[] = $name; }
        }
        $stumm = gesund_b_stumm($still);
        $b[] = $n > 1 && count($still) === $n ? array($stumm[0], gardena_t('GESUND.ALLE_STUMM')) : $stumm;
        if ($leer) { $b[] = array(6, sprintf(gardena_t('GESUND.BATTERIE'), gesund_aufzaehlung($leer))); }
    }
    return array('bereit' => $an, 'befunde' => $b, 'gut' => gesund_gut('ABRUF', $alter), 'mqtt' => $an && $mqtt ? 'udp' : '',
        'haken' => $an && $mqtt && $cache ? gardena_v2_haken_soll($cache, $c) : null);
}

/**
 * Pruefzeile "Namenstabelle" (Entwurf ga 2.4): jeder Name der Tabelle ist ein Thema, das der Sender bildet, und
 * jedes Thema steht in der Tabelle. Die Gegenseite wird wie in gardenaMain.php aus dem Abbild gebildet (ohne
 * gardena_mqtt_namen() und gardena_wert_eingang()). $namen: fuer die Gegenprobe (ein falsch geschriebener Name
 * muss rot werden). Rueckgabe array(1|0, Text).
 */
function gardena_mqtt_namen_probe($cache, $cfg, $namen = null)
{
    $basis = gardena_mqtt_basis($cfg);
    if ($namen === null) {
        $namen = array();
        foreach (gardena_mqtt_namen($cache, $cfg) as $z) { $namen[] = $z['name']; }
    }
    $soll = array();
    $ausg = gardena_ausgenommen($cfg);
    foreach (gardena_abbild_geraete($cache) as $g) {
        if (in_array($g[1], $ausg, true) || in_array($g[0], $ausg, true)) { continue; }
        if (empty($g[2]['services']) || !is_array($g[2]['services'])) { continue; }
        foreach ($g[2]['services'] as $typ => $attrs) {
            if (!is_array($attrs)) { continue; }
            foreach (gardena_mit_zahlen($typ, $attrs) as $a => $v) {
                if ($a === '_service_id' || !is_array($v) || !array_key_exists('value', $v)) { continue; }
                $soll[] = strtr(gardena_wert_thema($basis, $g[1], $typ, $a), '/', '_');
            }
        }
    }
    foreach (array_keys(gardena_mqtt_lz_themen()) as $a) {
        $soll[] = strtr(gardena_wert_thema($basis, 'Plugin', 'STATUS', $a), '/', '_');
    }
    $soll[] = strtr($basis . '/status/befehle', '/', '_');
    $nur_tabelle = array_values(array_diff($namen, $soll));
    $nur_themen = array_values(array_diff($soll, $namen));
    if ($nur_tabelle || $nur_themen) {
        return array(0, sprintf(gardena_t('TEST.A_NAMENSTABELLE_NEIN'),
            $nur_tabelle ? implode(', ', $nur_tabelle) : '-', $nur_themen ? implode(', ', $nur_themen) : '-'));
    }
    return array(1, sprintf(gardena_t('TEST.A_NAMENSTABELLE_JA'), count($namen),
                            count(gardena_mqtt_hakenliste($cache, $cfg))));
}

/**
 * Das Abo fuer Gateway V1 (Entwurf ga E8): config/mqtt_subscriptions.cfg im Konfigurationsordner traegt
 * "<basis>/#"; das Gateway liest die Plugin-Abos selbst. Mitgeliefert mit "gardena/#", nachgefuehrt beim
 * Speichern des Reiters MQTT und in jedem Cron-Lauf (ein Update spielt die alte Konfiguration zurueck).
 * Bauart ev_abo_datei() (EVCC 0.9.45). Rueckgabe array(Pfad, liegt richtig).
 */
function gardena_abo_datei($cfg, $schreiben = false)
{
    $dir = isset($GLOBALS['lbpconfigdir']) ? rtrim((string) $GLOBALS['lbpconfigdir'], '/') : '';
    if ($dir === '' || !is_dir($dir)) { return array('', false); }
    $pfad = $dir . '/mqtt_subscriptions.cfg';
    $soll = gardena_mqtt_basis($cfg) . '/#';
    clearstatcache(true, $pfad);
    $roh = is_readable($pfad) ? (string) @file_get_contents($pfad) : '';
    $da = in_array($soll, array_map('trim', preg_split('/\r?\n/', $roh)), true);
    if ($schreiben && $roh !== $soll . "\n") {
        $tmp = $pfad . '.tmp.' . getmypid();
        if (gardena_nebendatei_schreiben($tmp, $soll . "\n", 0644) && @rename($tmp, $pfad)) {
            gardena_log('INF', 'Gateway-Abo (mqtt_subscriptions.cfg) gesetzt: ' . $soll);
            $da = true;
        } else {
            @unlink($tmp);
            gardena_log_gebremst('abo_datei', 'ERR', 'Das Gateway-Abo ' . $pfad . ' liess sich nicht schreiben - '
                . 'unter Gateway V1 das Abo ' . $soll . ' von Hand eintragen.');
        }
    }
    return array($pfad, $da);
}

/* ---------------- Befehle: EINE Funktion fuer Endpunkt und Befehlsbruecke ----------------
 * Bis 1.2.20 stand diese Pruefung in webfrontend/html/index.php (?action=command, ?action=refresh). Seit 1.2.21
 * rufen der HTTP-Endpunkt (Quelle 'http', Antwort, Code und Protokoll unveraendert - Wirkungstest Quelle gegen Bau)
 * und die Befehlsbruecke (Quelle 'mqtt', bin/befehle_zuordnung.php) dieselben Funktionen: type gegen cmd, seconds
 * (Vielfaches von 60, Grenzen je Dienst), Abbild, Mehrventil, Gleichwert-Unterdrueckung (X-7), Abrufsperre,
 * 30 Befehle je Stunde, Anmeldung, sendCommand. Das Token prueft weiter nur der Endpunkt; auf dem MQTT-Weg ersetzen
 * es die Anmeldung am Broker und beide Haken (Entwurf gemeinsam E13). Zugangsdaten und "Plugin aktiv" prueft der
 * Endpunkt VOR dem Befehlsteil fuer jede Aktion; hier stehen dieselben Tore noch einmal fuer den MQTT-Weg (ueber
 * den Endpunkt werden sie nie erreicht). Rueckgabe array(HTTP-Code, Antworttext, Protokollzeile, Grund): Text und
 * Protokollzeile wortgleich wie bis 1.2.20, Grund ASCII fuer die Quittung der Bruecke. */

/** Gemeinsamer Ausgang: auf dem MQTT-Weg ins Plugin-Protokoll (der Endpunkt schreibt sein eigenes). */
/**
 * 1.2.26 (GA-1): Befehle, die etwas ANHALTEN: Ventil und Steckdose aus, Maeher parken. Bis 1.2.25 hingen sie hinter denselben
 * Bremsen wie das Oeffnen: nach einem 429 auf einen Abruf oder bei 30 Befehlen in der Stunde kam auf STOP "503, NICHT gesendet",
 * und das Wasser lief bis zu 3 h. Regeln/05 "ein Schutz faellt geschlossen aus" meint den Schutz vor dem Schalten, nicht
 * das Abschalten. Antwortet die Wolke selbst mit 429, kostet der Versuch nichts, und die Antwort sagt es.
 */
function gardena_befehl_haelt_an($cmd)
{
    return in_array((string) $cmd, array('STOP_UNTIL_NEXT_TASK', 'PARK_UNTIL_NEXT_TASK', 'PARK_UNTIL_FURTHER_NOTICE'), true);
}

function gardena_befehl_ende($quelle, $code, $text, $protokoll, $grund)
{
    if ($quelle === 'mqtt') {
        gardena_log($code === 200 ? 'INF' : 'ERR', 'Befehl ueber MQTT: ' . $protokoll);
    }
    return array($code, $text, $protokoll, $grund);
}

function gardena_befehl_ausfuehren($type_roh, $cmd_roh, $device_roh, $seconds_roh, $quelle = 'http')
{
    global $lbpconfigdir;
    $g = gardena_cfg_read($lbpconfigdir . '/gardena.cfg');
    if (empty($g['CLIENT_ID']) || empty($g['CLIENT_SECRET'])) {
        return gardena_befehl_ende($quelle, 409,
            "FEHLER: Application Key/Secret nicht konfiguriert (Plugin-Oberflaeche oeffnen).\n",
            'ABGEWIESEN command: keine Zugangsdaten hinterlegt', 'KEINE_ZUGANGSDATEN');
    }
    if ((string) $g['ENABLED'] !== '1') {
        return gardena_befehl_ende($quelle, 409,
            "FEHLER: Plugin ist ausgeschaltet (Plugin aktiv: Nein) - es wird nichts abgerufen und nichts geschaltet.\n",
            'ABGEWIESEN command: Plugin ist ausgeschaltet (ENABLED=0)', 'PLUGIN_AUS');
    }
    $devQuery = trim((string) $device_roh);
    $cmd = strtoupper(trim((string) $cmd_roh));

    /*
     * type wird NICHT mehr geraten.
     *
     * Bis 1.2.5 galt ohne Angabe MOWER_CONTROL - sechs Zeilen weiter wird ein
     * fehlendes 'device' ausdruecklich abgewiesen, mit der Begruendung, eine
     * fehlende Angabe werde nicht geraten. Ein Virtueller Ausgang, bei dem
     * '&type=' beim Abschreiben verlorenging, startete damit den MAEHER,
     * statt ein Ventil zu oeffnen - und wertete die Antwort nicht aus.
     */
    $type = strtoupper(trim((string) $type_roh));
    if ($type === '') {
        return gardena_befehl_ende($quelle, 400,
            "FEHLER: Es fehlt die Angabe type=. Erlaubt: MOWER_CONTROL, VALVE_CONTROL,"
            . " POWER_SOCKET_CONTROL.\n",
            'command abgewiesen: type fehlt', 'TYPE_FEHLT');
    }

    /*
     * seconds: ein GESETZTER, aber unlesbarer Wert wird abgewiesen.
     *
     * Bis 1.2.5 liefen "nicht angegeben" und "Unsinn angegeben" in denselben
     * Wert: 'abc', '-60', '99999999' und '1800.0' wurden alle zu null und
     * damit wortlos zu 3600 - der Maeher lief eine Stunde. Fuer die
     * 60er-Regel wurde dagegen sauber abgewiesen: dieselbe Fehlerklasse,
     * zwei verschiedene Antworten. Gemessen unter 7.4.33 und 8.4.24.
     */
    $seconds = null;
    if ((string) $seconds_roh !== '') {
        if (preg_match('/^[0-9]{1,7}$/', (string) $seconds_roh) !== 1) {
            return gardena_befehl_ende($quelle, 400,
                "FEHLER: seconds muss eine ganze Zahl aus Ziffern sein (hoechstens 7 Stellen).\n",
                'command abgewiesen: seconds unlesbar (' . strlen((string) $seconds_roh) . ' Zeichen)', 'SEKUNDEN_UNGUELTIG');
        }
        $seconds = (int) $seconds_roh;
        if ($seconds < 60) {
            return gardena_befehl_ende($quelle, 400,
                "FEHLER: seconds muss mindestens 60 betragen (angegeben: " . $seconds . ").\n",
                'command abgewiesen: seconds zu klein', 'SEKUNDEN_UNGUELTIG');
        }
    }

    /*
     * Ohne device wurde bis 1.2.0 das ERSTE Geraet mit passendem Dienst
     * geschaltet - bei mehreren Maehern oder Ventilen also irgendeines. Eine
     * fehlende Angabe wird abgewiesen, nicht geraten.
     */
    if ($devQuery === '') {
        return gardena_befehl_ende($quelle, 400,
            "FEHLER: Es fehlt die Angabe device=NAME. Die Geraetenamen zeigt ?action=list.\n",
            'command abgewiesen: device fehlt', 'GERAET_FEHLT');
    }
    /*
     * Die Oberflaeche sagt seit jeher, seconds sei ein Vielfaches von 60 -
     * geprueft wurde es nie. Ein Satz in der Anleitung, den der Code nicht
     * einhaelt, ist eine der beiden Stellen falsch; hier ist es der Code.
     */
    if ($seconds !== null && $seconds % 60 !== 0) {
        return gardena_befehl_ende($quelle, 400,
            "FEHLER: seconds muss ein Vielfaches von 60 sein (angegeben: " . $seconds . ").\n",
            'command abgewiesen: seconds kein Vielfaches von 60', 'SEKUNDEN_UNGUELTIG');
    }

    /*
     * type und cmd werden GEGENEINANDER geprueft, nicht gegen zwei getrennte
     * flache Listen. Bis 1.2.5 bestand 'type=MOWER_CONTROL&cmd=PAUSE' die
     * Pruefung, kostete einen Abruf des Husqvarna-Kontingents und scheiterte
     * erst in der Wolke - das Plugin konnte es ohne jeden Netzzugriff wissen.
     */
    $gbefehle = gardena_befehle();
    if (!isset($gbefehle[$type])) {
        return gardena_befehl_ende($quelle, 400,
            "FEHLER: Ungueltiger type. Erlaubt: " . implode(', ', array_keys($gbefehle)) . "\n",
            'command abgewiesen: type unbekannt', 'TYPE_UNBEKANNT');
    }
    if (!in_array($cmd, $gbefehle[$type], true)) {
        return gardena_befehl_ende($quelle, 400,
            "FEHLER: cmd '" . $cmd . "' gibt es fuer type " . $type . " nicht. Erlaubt: "
            . implode(', ', $gbefehle[$type]) . "\n",
            'command abgewiesen: cmd passt nicht zu type ' . $type, 'CMD_UNGUELTIG');
    }
    // Die Vorgabe greift nur, wenn seconds WIRKLICH fehlt (siehe oben).
    if ($cmd === 'START_SECONDS_TO_OVERRIDE' && $seconds === null) { $seconds = 3600; }

    /*
     * Obergrenze je Dienst (1.2.11, C1; Entscheidung 10): Ventil 3 h, Maeher und
     * Steckdose 24 h je Befehl - gardena_sekunden_grenzen(). Bis 1.2.10 ging
     * seconds=9999960 (115 Tage) an die Wolke (in WSL gemessen, code Befund 1).
     */
    $ggrenze = gardena_sekunden_grenze($type);
    if ($seconds !== null && $ggrenze > 0 && $seconds > $ggrenze) {
        return gardena_befehl_ende($quelle, 400,
            "FEHLER: seconds ist fuer " . $type . " hoechstens " . $ggrenze . " (" . ($ggrenze / 3600)
            . " h je Befehl), angegeben: " . $seconds . ". Der Befehl wurde NICHT gesendet.\n",
            'command abgewiesen: seconds ueber der Grenze ' . $ggrenze . ' fuer ' . $type, 'GRENZE');
    }

    // Service-ID im Cache suchen (Geraetename oder Geraete-ID)
    $gcache = $lbpconfigdir . '/devices_cache.json';
    $cache = is_file($gcache)
        ? json_decode((string) @file_get_contents($gcache), true) : null;
    $serviceMap = array('MOWER_CONTROL' => 'MOWER', 'VALVE_CONTROL' => 'VALVE', 'POWER_SOCKET_CONTROL' => 'POWER_SOCKET');
    $svcType = $serviceMap[$type];
    $serviceId = '';
    $gmehrfach = 1;
    if (is_array($cache) && !empty($cache['locations']) && is_array($cache['locations'])) {
        foreach ($cache['locations'] as $loc) {
            // Ohne diese Pruefung waere ein Zwischenspeicher ohne 'devices'
            // unter PHP 8 ein toedlicher Fehler (foreach ueber null), und der
            // Miniserver bekaeme eine leere Antwort statt einer Fehlermeldung.
            if (!is_array($loc) || !isset($loc['devices']) || !is_array($loc['devices'])) { continue; }
            foreach ($loc['devices'] as $devId => $dev) {
                if (!is_array($dev)) { continue; }
                $devName = isset($dev['name']) ? (string) $dev['name'] : '';
                if ($devQuery !== '' && strcasecmp($devName, $devQuery) !== 0 && strcasecmp((string) $devId, $devQuery) !== 0) { continue; }
                if (isset($dev['services'][$svcType]['_service_id']['value'])) {
                    $serviceId = $dev['services'][$svcType]['_service_id']['value'];
                    if (isset($dev['mehrfach'][$svcType]) && is_numeric($dev['mehrfach'][$svcType])) {
                        $gmehrfach = (int) $dev['mehrfach'][$svcType];
                    }
                    break 2;
                }
            }
        }
    }
    if (!is_array($cache)) {
        // Noch kein Abbild: das ist fehlende Datenlage, kein unbekanntes
        // Geraet (Regeln/07). Bis 1.2.7 kam hier 404 "Kein passendes Geraet".
        return gardena_befehl_ende($quelle, 503,
            "FEHLER: Es gibt noch kein Geraete-Abbild - erst muss ein Abruf gelingen (?action=refresh).\n",
            'command abgewiesen: noch kein Geraete-Abbild', 'KEIN_ABBILD');
    }
    /*
     * Mehrere Dienste gleichen Typs an einem Geraet (1.2.11, C10; Entscheidung
     * 10): Befehle werden abgewiesen, bis an echter Hardware gemessen ist, wie
     * die Wolke ein Mehrventil-Geraet liefert.
     */
    if ($serviceId !== '' && $gmehrfach > 1) {
        return gardena_befehl_ende($quelle, 409,
            "FEHLER: Das Geraet '" . $devQuery . "' hat " . $gmehrfach . " Dienste vom Typ " . $svcType
            . " (etwa mehrere Ventile). Befehle an ein solches Geraet werden abgewiesen, bis an echter"
            . " Hardware gemessen ist, welches Ventil die Wolke unter welcher Kennung fuehrt."
            . " Der Befehl wurde NICHT gesendet.\n",
            'command abgewiesen: Geraet mit ' . $gmehrfach . ' Diensten vom Typ ' . $svcType, 'MEHRVENTIL');
    }
    if ($serviceId === '') {
        return gardena_befehl_ende($quelle, 404,
            "FEHLER: Kein passendes Geraet/Service gefunden (device='" . $devQuery . "', type=" . $type . "). Erst ?action=refresh ausfuehren; Geraetenamen zeigt ?action=list.\n",
            'command: kein passendes Geraet (device ' . strlen($devQuery) . ' Zeichen, type ' . $type . ')', 'GERAET_UNBEKANNT');
    }

    /*
     * Gleichwert-Unterdrueckung fuer Ventil- und Steckdosenbefehle (1.2.13,
     * X-7; Entscheidung 19 vom 01.10.2026; Steckdose seit 1.2.14): derselbe
     * Befehl mit derselben Dauer an dasselbe Ventil bzw. dieselbe Steckdose
     * innerhalb von 60 s geht nicht erneut hinaus - Antwort 200 mit
     * UNVERAENDERT=1. Sie steht VOR der Abrufsperre und der Stundengrenze:
     * ein unterdrueckter Befehl zaehlt nicht mit. Der Maeher ist nicht betroffen
     * (gardena_gleichwert_gilt()). Die Sperre des Merkers wird vor jedem
     * Rueckgabeweg freigegeben (bis 1.2.20: in gardena_ende() des Endpunkts).
     */
    $ggw = null;
    $gw_wert = '';
    if (gardena_gleichwert_gilt($type)) {
        $gw_wert = gardena_gleichwert_wert($cmd, $seconds);
        $ggw = gardena_gleichwert_oeffnen();
        if ($ggw === null && !gardena_befehl_haelt_an($cmd)) {
            gardena_log_gebremst('gleichwert_merker', 'ERR', 'Der Merker der Gleichwert-Unterdrueckung ('
                . gardena_log_datei('gardena_gleichwert.merker') . ') laesst sich nicht oeffnen - Ventil- und '
                . 'Steckdosenbefehle werden abgewiesen, bis das behoben ist (Platz und Rechte im Protokollordner).');
            return gardena_befehl_ende($quelle, 503, "FEHLER: Der Merker der Gleichwert-Unterdrueckung ist nicht nutzbar (Merkerdatei im "
                . "Protokollordner) - der Befehl wurde NICHT gesendet.\n",
                'command abgewiesen: Merker der Gleichwert-Unterdrueckung nicht nutzbar', 'BREMSE_MERKER');
        }
        $gw_seit = ($ggw === null) ? -1 : gardena_gleichwert_seit($ggw, $serviceId, $gw_wert);     // 1.2.26: STOP ohne Merker
        if ($gw_seit >= 0) {
            gardena_gleichwert_schliessen($ggw);
            return gardena_befehl_ende($quelle, 200, 'OK: ' . $cmd . ' an ' . $serviceId . ' nicht erneut gesendet - derselbe Befehl wurde vor '
                . $gw_seit . " s angenommen (UNVERAENDERT=1).\n",
                'command ' . $type . '/' . $cmd . ' unveraendert (vor ' . $gw_seit . ' s angenommen), nichts gesendet', 'UNVERAENDERT');
        }
    }
    $frei = function () use (&$ggw) {
        if (is_array($ggw)) { gardena_gleichwert_schliessen($ggw); }
        $ggw = null;
    };

    /*
     * Bremsen VOR dem Netzzugriff (seit 1.2.8, Regeln/03).
     */
    $ghalt = gardena_befehl_haelt_an($cmd);     // 1.2.26 (GA-1): vorbei an Abrufsperre und Stundengrenze
    $gsperre_bis = $ghalt ? 0 : gardena_sperre_bis($lbpconfigdir);
    if ($gsperre_bis > 0) {
        $frei();
        return gardena_befehl_ende($quelle, 503, "FEHLER: Abrufsperre nach HTTP 429 bis " . date('H:i', $gsperre_bis)
            . " - der Befehl wurde NICHT gesendet.\n",
            'command abgewiesen: Abrufsperre bis ' . date('H:i', $gsperre_bis), 'ABRUFSPERRE');
    }
    $gzuviel = $ghalt ? 0 : gardena_bremse_befehl();
    if ($gzuviel < 0) {
        // Die Bremse faellt geschlossen aus (1.2.11, C2).
        gardena_log_gebremst('bremse_merker', 'ERR', 'Der Merker der Befehlsbremse ('
            . gardena_log_datei('gardena_befehle.merker') . ') laesst sich nicht oeffnen oder schreiben - '
            . 'Befehle werden abgewiesen, bis das behoben ist (Platz und Rechte im Protokollordner).');
        $frei();
        return gardena_befehl_ende($quelle, 503, "FEHLER: Die Befehlsbremse ist nicht nutzbar (Merkerdatei im Protokollordner) - "
            . "der Befehl wurde NICHT gesendet.\n",
            'command abgewiesen: Merker der Befehlsbremse nicht nutzbar', 'BREMSE_MERKER');
    }
    if ($gzuviel > 0) {
        $frei();
        return gardena_befehl_ende($quelle, 429, "FEHLER: Mehr als " . gardena_bremse_befehle_h() . " Befehle in der letzten Stunde"
            . " - der Befehl wurde NICHT gesendet. Flattert ein Baustein am Virtuellen Ausgang?\n",
            'command abgewiesen: Obergrenze ' . gardena_bremse_befehle_h() . ' je Stunde erreicht', 'BREMSE');
    }

    $gardena = new gardena($g['CLIENT_ID'], $g['CLIENT_SECRET'], $lbpconfigdir);
    if (!$gardena->authenticate()) {
        if ($gardena->last_http === 429) { gardena_kontingent_vermerken($lbpconfigdir, $gardena->retry_after); }
        $frei();
        return gardena_befehl_ende($quelle, 502, 'FEHLER: Anmeldung fehlgeschlagen: ' . $gardena->last_error . "\n",
            'command: Anmeldung an der Wolke fehlgeschlagen (HTTP ' . (int) $gardena->last_http . ')',
            $gardena->last_http === 429 ? 'KONTINGENT' : 'ANMELDUNG');
    }
    if ($gardena->sendCommand($serviceId, $type, $cmd, $seconds)) {
        // Gemerkt wird nur, was die Wolke angenommen hat (X-7).
        if ($ggw !== null) {
            gardena_gleichwert_schliessen($ggw, $serviceId, $gw_wert);
            $ggw = null;
        }
        return gardena_befehl_ende($quelle, 200, 'OK: ' . $cmd . ' an ' . $serviceId . " gesendet.\n",
            'command ' . $type . '/' . $cmd . ' abgesetzt', '');
    }
    if ($gardena->last_http === 429) { gardena_kontingent_vermerken($lbpconfigdir, $gardena->retry_after); }
    $frei();
    return gardena_befehl_ende($quelle, 502, 'FEHLER: ' . $gardena->last_error . "\n",
        'command ' . $type . '/' . $cmd . ' gescheitert (HTTP ' . (int) $gardena->last_http . ')',
        $gardena->last_http === 429 ? 'KONTINGENT' : 'WOLKE');
}

/**
 * Sofortabruf (bis 1.2.20 der Zweig ?action=refresh des Endpunkts): Abrufsperre, 60-s-Bremse, Sperrprobe,
 * gardenaMain.php --sofort im Hintergrund, Rueckmeldung binnen 5 s. Rueckgabe wie gardena_befehl_ausfuehren().
 */
function gardena_abruf_starten($quelle = 'http')
{
    global $lbpconfigdir;
    if ($quelle === 'mqtt') {
        $g = gardena_cfg_read($lbpconfigdir . '/gardena.cfg');
        if (empty($g['CLIENT_ID']) || empty($g['CLIENT_SECRET'])) {
            return gardena_befehl_ende($quelle, 409,
                "FEHLER: Application Key/Secret nicht konfiguriert (Plugin-Oberflaeche oeffnen).\n",
                'ABGEWIESEN refresh: keine Zugangsdaten hinterlegt', 'KEINE_ZUGANGSDATEN');
        }
        if ((string) $g['ENABLED'] !== '1') {
            return gardena_befehl_ende($quelle, 409,
                "FEHLER: Plugin ist ausgeschaltet (Plugin aktiv: Nein) - es wird nichts abgerufen und nichts geschaltet.\n",
                'ABGEWIESEN refresh: Plugin ist ausgeschaltet (ENABLED=0)', 'PLUGIN_AUS');
        }
    }
    // gardenaMain liegt seit 1.1.0 in bin/ - neben dieser Bibliothek.
    $skript = dirname(__FILE__) . '/gardenaMain.php';
    if (!is_file($skript)) {
        return gardena_befehl_ende($quelle, 500, "FEHLER: " . $skript . " nicht gefunden - Plugin neu installieren.\n",
            'refresh: gardenaMain.php nicht gefunden', 'DIENST_FEHLT');
    }
    /*
     * Bremsen (seit 1.2.8, Regeln/03). Bis 1.2.7 loeste ein flatternder
     * Virtueller Ausgang mit jeder Flanke einen vollstaendigen Abruf aus.
     * Abgewiesen wird ausdruecklich und mit Grund.
     */
    $gsperre_bis = gardena_sperre_bis($lbpconfigdir);
    if ($gsperre_bis > 0) {
        return gardena_befehl_ende($quelle, 503, "FEHLER: Abrufsperre nach HTTP 429 bis " . date('H:i', $gsperre_bis)
            . " - vorher wird nicht abgerufen.\n",
            'refresh abgewiesen: Abrufsperre bis ' . date('H:i', $gsperre_bis), 'ABRUFSPERRE');
    }
    $gst = gardena_status_lesen($lbpconfigdir);
    $gseit = time() - (int) $gst['letzter_lauf'];
    if ((int) $gst['letzter_lauf'] > 0 && $gseit >= 0 && $gseit < gardena_bremse_abruf_s()) {
        return gardena_befehl_ende($quelle, 429, "FEHLER: Der letzte Abruf liegt erst " . $gseit . " Sekunden zurueck. "
            . "Ein Sofortabruf ist fruehestens " . gardena_bremse_abruf_s() . " Sekunden nach dem letzten Lauf moeglich.\n",
            'refresh abgewiesen: zu frueh (' . $gseit . ' s nach dem letzten Lauf)', 'ZU_FRUEH');
    }
    /*
     * Die Sperre wird einmal probeweise genommen und gleich wieder freigegeben:
     * laesst sie sich nicht nehmen, laeuft schon einer (Begruendung seit 1.2.0).
     */
    $gprobe = gardena_sperre('main', $gprobe_grund);
    if ($gprobe === false && $gprobe_grund === 'nicht_zu_oeffnen') {
        // Nicht "laeuft bereits" (1.2.11, I6): die Sperrdatei ist nicht nutzbar.
        return gardena_befehl_ende($quelle, 500, "FEHLER: Die Sperrdatei des Abrufs laesst sich nicht oeffnen - es wurde kein Abruf "
            . "gestartet. Rechte im Protokollordner pruefen.\n",
            'refresh: Sperrdatei nicht zu oeffnen, kein Abruf gestartet', 'SPERRDATEI');
    }
    if ($gprobe === false) {
        return gardena_befehl_ende($quelle, 200, "OK: Es laeuft bereits ein Abruf - dieser Aufruf startet keinen zweiten.\n",
            'refresh: laeuft bereits, kein zweiter Lauf gestartet', '');
    }
    flock($gprobe, LOCK_UN);
    fclose($gprobe);
    $php = defined('PHP_BINARY') && PHP_BINARY !== '' ? PHP_BINARY : '/usr/bin/php';
    /*
     * --sofort (1.2.11, C3): der Lauf ueberspringt den eingestellten Abstand.
     * "Abruf gestartet" steht erst da, wenn der Lauf seine Sperre wirklich hat
     * (gardena_sofort_warten()); meldet er sich binnen 5 s nicht, ist das ein
     * Fehler, keine Erfolgsmeldung.
     */
    gardena_sofort_vergessen();
    shell_exec(escapeshellarg($php) . ' ' . escapeshellarg($skript) . ' --sofort > /dev/null 2>&1 &');
    $gsofort = gardena_sofort_warten(5.0);
    if ($gsofort === 'gestartet') {
        return gardena_befehl_ende($quelle, 200, "OK: Abruf gestartet (Ergebnis im Protokoll und unter ?action=list).\n",
            'refresh: Abruf gestartet', '');
    }
    if ($gsofort === 'belegt') {
        return gardena_befehl_ende($quelle, 200, "OK: Es laeuft bereits ein Abruf - dieser Aufruf startet keinen zweiten.\n",
            'refresh: laeuft bereits (der gestartete Lauf fand die Sperre belegt)', '');
    }
    return gardena_befehl_ende($quelle, 503, "FEHLER: Der Abruf ist nicht angelaufen (binnen 5 Sekunden keine Rueckmeldung) - "
        . "Grund im Protokoll (Reiter Logdateien, Fehler des Cron-Rahmens).\n",
        'refresh: Abruf nicht angelaufen (keine Rueckmeldung binnen 5 s)', 'NICHT_ANGELAUFEN');
}

/* ---------------- Befehle ueber die Befehlsbruecke (Entwurf ga 3.2) ---------------- */

/** Der Teil <geraet> im Befehlsthema (Entwurf ga E1): Geraetename bzw. Kennung klein, "_" statt "-" und "/"
 *  (nach gardena_mqtt_thema(), dieselbe Umschreibung wie in den Werte-Themen). */
function gardena_befehl_teil($name)
{
    return strtolower(str_replace(array('-', '/'), '_', gardena_mqtt_thema((string) $name)));
}

/** Die Befehle je Dienst (Entwurf ga 3.2 und 6): array(Aktion, Wert der Musterseite bzw. der Vorlage, fester
 *  deutscher Titel wie im Musterprojekt). Dieselbe Tabelle fuer Reiter, Vorlage und Baustein-Liste. */
function gardena_mq_befehle()
{
    return array(
        'MOWER' => array(
            array('maehen', '60', "m\u{e4}hen (1 h)"),
            array('betrieb', 'parken', "parken bis n\u{e4}chste Zeit"),
            array('betrieb', 'parken_dauerhaft', 'parken bis auf Widerruf'),
            array('betrieb', 'zeitplan', 'Zeitplan folgen')),
        'VALVE' => array(
            array('bewaessern', '30', "bew\u{e4}ssern (30 min)"),
            array('stoppen', '1', "stoppen bis n\u{e4}chste Zeit"),
            array('zeitplan', 'aussetzen', 'Zeitplan aussetzen'),
            array('zeitplan', 'fortsetzen', 'Zeitplan fortsetzen')),
        'POWER_SOCKET' => array(
            array('einschalten', '60', 'einschalten (1 h)'),
            array('schalten', 'dauerhaft', 'einschalten (dauerhaft)'),
            array('schalten', 'aus', 'ausschalten')),
    );
}

/** Der Befehl, wie Loxone ihn sendet: "publish <basis>/befehl/<geraet>/<aktion> <wert>". */
function gardena_befehl_loxone($cfg, $geraet, $aktion, $wert)
{
    return 'publish ' . gardena_mqtt_basis($cfg) . '/befehl/' . gardena_befehl_teil($geraet) . '/' . $aktion . ' ' . $wert;
}

/**
 * Das Geraet zum Teil <geraet> im Abbild (Entwurf ga 3.2): gleich ist der Teil des Namens oder der Kennung.
 * Rueckgabe array(Kennung oder '', Grund): KEIN_ABBILD, GERAET_UNBEKANNT, MEHRDEUTIG (zwei Geraete ergeben
 * denselben Teil - dann ueber die Kennung ansprechen).
 */
function gardena_befehl_geraet($teil)
{
    global $lbpconfigdir;
    $f = $lbpconfigdir . '/devices_cache.json';
    $cache = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
    if (!is_array($cache)) { return array('', 'KEIN_ABBILD'); }
    $treffer = array();
    foreach (gardena_abbild_geraete($cache) as $g) {
        if (gardena_befehl_teil($g[1]) === (string) $teil || gardena_befehl_teil($g[0]) === (string) $teil) {
            $treffer[$g[0]] = true;
        }
    }
    if (!$treffer) { return array('', 'GERAET_UNBEKANNT'); }
    if (count($treffer) > 1) { return array('', 'MEHRDEUTIG'); }
    return array((string) key($treffer), '');
}

/** Ein Befehl der Bruecke: Geraet aufloesen, dann gardena_befehl_ausfuehren() mit Quelle 'mqtt'.
 *  $sekunden: Minuten x 60 als Text oder ''. Rueckgabe fuer tun(): array(bool, Grund). */
function gardena_befehl_bruecke($teil, $type, $cmd, $sekunden)
{
    list($id, $grund) = gardena_befehl_geraet($teil);
    if ($id === '') {
        gardena_log('ERR', 'Befehl ueber MQTT an ' . $teil . ' abgewiesen: ' . $grund);
        return array(false, $grund);
    }
    $r = gardena_befehl_ausfuehren($type, $cmd, $id, (string) $sekunden, 'mqtt');
    return array((int) $r[0] === 200, (int) $r[0] === 200 ? '' : (string) $r[3]);
}

/** Einstellungen fuer die Zuordnung (Entwurf ga 3.2): Praefix aus MQTT_TOPIC, annehmen = Haken "Befehle ueber
 *  MQTT annehmen" UND MQTT an, eingreifend = zweiter Haken "Geraete ueber MQTT schalten". Liest nur. */
function gardena_befehle_einstellungen()
{
    $c = gardena_config();
    $mqtt = ((string) $c['MQTT_ENABLED'] === '1');
    return array('praefix' => gardena_mqtt_basis($c),
                 'annehmen' => $mqtt && (string) $c['BEFEHLE_MQTT_EIN'] === '1',
                 'eingreifend' => (string) $c['BEFEHLE_MQTT_STEUERN'] === '1', 'mqtt_ein' => $mqtt);
}

/* ---------------- Befehlsbruecke (bin/befehlsbruecke.php, Stammfassung Werkzeuge/gemeinsam) ---------------- */

/** Die Bruecke als Bibliothek laden (BB_NUR_LADEN: kein Hauptteil). Sie liegt neben dieser Datei. */
function gardena_bruecke_laden()
{
    if (function_exists('bb_waechter')) { return true; }
    $f = dirname(__FILE__) . '/befehlsbruecke.php';
    if (!is_file($f)) { return false; }
    if (!defined('BB_NUR_LADEN')) { define('BB_NUR_LADEN', true); }
    require_once $f;
    return function_exists('bb_waechter');
}

/**
 * Direktstart bzw. -stopp beim Speichern des Reiters MQTT (Bauart wp_bruecke_schalten()): der Waechter in
 * cron.01min startet nach einem Start hoechstens alle 600 s neu. befehlsbruecke.sh start startet nur nach --soll,
 * nie als root, nie waehrend eines Updates, nie doppelt. Rueckgabe array(''|'ein'|'aus'|'start_fehl'|'stop_fehl',
 * Ausgabe).
 */
function gardena_bruecke_schalten()
{
    if (!gardena_bruecke_laden()) { return array('', ''); }
    $p = bb_pfade();
    if (!$p) { return array('', ''); }
    $e = gardena_befehle_einstellungen();
    $laeuft = (bool) bb_dienste();
    if ($e['annehmen']) {
        if ($laeuft) { return array('', ''); }
        list($rc, $aus) = bb_sh($p, 'start');
        if ($rc === 0 && bb_dienste()) {
            gardena_log('INF', 'Befehlsbruecke beim Speichern gestartet.');
            return array('ein', $aus);
        }
        gardena_log('ERR', 'Befehlsbruecke: Start beim Speichern gescheitert (Rueckgabe ' . (int) $rc . '): ' . substr($aus, 0, 200));
        return array('start_fehl', $aus);
    }
    if (!$laeuft) { return array('', ''); }
    list($rc, $aus) = bb_sh($p, 'stop');
    if ($rc === 0 && !bb_dienste()) {
        gardena_log('INF', 'Befehlsbruecke beim Speichern angehalten.');
        return array('aus', $aus);
    }
    return array('stop_fehl', $aus);
}

/** Die Befehlsliste der Bruecke (bb_liste(): EINE Quelle fuer Reiter und Vorlage) oder null. */
function gardena_befehle_liste()
{
    if (!gardena_bruecke_laden()) { return null; }
    list($z) = bb_zuordnung_laden();
    if ($z === null) { return null; }
    list($f) = bb_zuordnung_pruefen($z);
    if ($f) { return null; }
    return bb_liste($z, bb_einstellungen($z));
}

/**
 * Die Befehlstabelle im Reiter (Schritt 4): je Geraet des Abbilds und je Dienst die Befehle (gardena_mq_befehle()),
 * mit dem Teil <geraet>, Thema und Befehl; ohne Abbild die Beispielgeraete des Musterprojekts. Zeilen mit einem
 * Teil, den ein zweites Geraet ebenfalls ergibt oder der laenger als 40 Zeichen ist, tragen 'kennung' = true (dann
 * gilt der Befehl ueber die Kennung). Rueckgabe array('zeilen' => ..., 'beispiel' => bool).
 */
function gardena_befehle_tabelle($cache, $cfg)
{
    $geraete = gardena_abbild_geraete($cache);
    $beispiel = false;
    if (!$geraete) {
        $beispiel = true;
        foreach (array('Maehroboter' => 'MOWER', 'Ventil Beet' => 'VALVE', 'Steckdose Teich' => 'POWER_SOCKET') as $n => $d) {
            $geraete[] = array($n, $n, array('services' => array($d => array())));
        }
    }
    $zahl = array();
    foreach ($geraete as $g) {
        $t = gardena_befehl_teil($g[1]);
        $zahl[$t] = isset($zahl[$t]) ? $zahl[$t] + 1 : 1;
    }
    $art = gardena_mq_befehle();
    $sperre = array('MOWER' => 10, 'VALVE' => 0, 'POWER_SOCKET' => 0);
    $zeilen = array();
    foreach ($geraete as $g) {
        if (empty($g[2]['services']) || !is_array($g[2]['services'])) { continue; }
        $t = gardena_befehl_teil($g[1]);
        $ueber_kennung = ($zahl[$t] > 1 || strlen($t) > 40 || $t === '');
        $teil = $ueber_kennung ? gardena_befehl_teil($g[0]) : $t;
        foreach ($art as $dienst => $liste) {
            if (!array_key_exists($dienst, $g[2]['services'])) { continue; }
            foreach ($liste as $b) {
                $zeilen[] = array('geraet' => $g[1], 'teil' => $teil, 'kennung' => $ueber_kennung, 'dienst' => $dienst,
                                  'aktion' => $b[0], 'wert' => $b[1], 'titel' => $b[2],
                                  'thema' => gardena_mqtt_basis($cfg) . '/befehl/' . $teil . '/' . $b[0],
                                  'loxone' => 'publish ' . gardena_mqtt_basis($cfg) . '/befehl/' . $teil . '/' . $b[0] . ' ' . $b[1],
                                  'sperre' => $sperre[$dienst]);
            }
        }
    }
    return array('zeilen' => $zeilen, 'beispiel' => $beispiel);
}

/**
 * Vorlage "Gardena MQTT-Befehle" (Entwurf ga 3.3): die Bruecke legt fuer Muster keine Befehle an
 * (bb_vorlage() ueberspringt sie) - die Linie baut die Vorlage selbst aus dem Abbild (Bauart Govee): eigener
 * Virtueller Ausgang an den UDP-Eingang des Gateways, je Geraet und Dienst die Befehle mit fester Dauer wie bisher
 * (maehen 60, bewaessern 30, einschalten 60 Minuten), Titel "Gardena <Geraet> <Aktion> (MQTT)", nie retain.
 * Seit 1.2.22 (Nachtwelle N6) mit Windows-Zeilenenden (CRLF) wie bb_vorlage() der Bruecke 1.0.2 und die Ausfuhren
 * der Loxone Config (Regeln/07); Inhalt sonst unveraendert.
 * Rueckgabe array(Dateiname, Inhalt) oder null (keine Bruecke, kein Abbild).
 */
function gardena_befehle_vorlage($cache, $cfg, $host, $port)
{
    if (!gardena_bruecke_laden() || !function_exists('bb_vorlage_befehl')) { return null; }
    $t = gardena_befehle_tabelle($cache, $cfg);
    if ($t['beispiel']) { return null; }
    $z = array('<?xml version="1.0" encoding="utf-8"?>');
    $z[] = '<VirtualOut HintText="" Title="Gardena MQTT-Befehle" Comment="'
         . bb_xml('UDP-Eingang des MQTT-Gateways auf dem LoxBerry; wirkt nur mit den Haken "Befehle ueber MQTT annehmen" '
                  . 'und "Geraete ueber MQTT schalten"')
         . '" Address="' . bb_xml('/dev/udp/' . $host . '/' . (int) $port) . '" CmdInit="" CloseAfterSend="true" CmdSep="">';
    $z[] = "\t" . '<Info templateType="3" minVersion="17010727"/>';
    foreach ($t['zeilen'] as $b) {
        $z[] = bb_vorlage_befehl('Gardena ' . $b['geraet'] . ' ' . $b['titel'] . ' (MQTT)',
                                 $b['aktion'] . ' ' . $b['wert'] . ', eingreifend, nie retain', $b['loxone'], '', false);
    }
    $z[] = '</VirtualOut>';
    return array('VQ_gardena_mqtt.xml', implode("\r\n", $z) . "\r\n");
}

/** Zeile "Laeuft die Befehlsbruecke?" (Entwurf gemeinsam 2.11): array(1|0|-1, Text). Gemessen wird das Erzeugnis
 *  (zustand.json: ts, abo, Zaehler) und ob ein Dienst argumentweise laeuft - wie der Waechter. */
function gardena_pruef_bruecke($cfg)
{
    if (!gardena_bruecke_laden()) { return array(-1, gardena_t('BEFEHL.P_FEHLT')); }
    list($z, $fehler) = bb_zuordnung_laden();
    if ($z === null) { return array(-1, sprintf(gardena_t('BEFEHL.P_DEFEKT'), $fehler)); }
    list($f) = bb_zuordnung_pruefen($z);
    if ($f) { return array(-1, sprintf(gardena_t('BEFEHL.P_DEFEKT'), $f[0])); }
    if ((string) $cfg['BEFEHLE_MQTT_EIN'] !== '1') { return array(0, gardena_t('BEFEHL.P_AUS')); }
    if ((string) $cfg['MQTT_ENABLED'] !== '1') { return array(0, gardena_t('BEFEHL.P_MQTT_AUS')); }
    if (!bb_pfade()) { return array(0, gardena_t('BEFEHL.P_ARCHIV')); }
    $zu = bb_zustand_lesen();
    $alter = ($zu && isset($zu['ts'])) ? time() - (int) $zu['ts'] : null;
    if (!bb_dienste()) { return array(-1, gardena_t('BEFEHL.P_STEHT')); }
    if ($alter === null || $alter > BB_WACHE_GRENZE) { return array(-1, sprintf(gardena_t('BEFEHL.P_HAENGT'), (int) $alter)); }
    if (empty($zu['abo'])) {
        return array(-1, sprintf(gardena_t('BEFEHL.P_OHNE_ABO'), isset($zu['fehler']) ? (string) $zu['fehler'] : ''));
    }
    $zl = (isset($zu['zaehler']) && is_array($zu['zaehler'])) ? $zu['zaehler'] : array();
    $t = sprintf(gardena_t('BEFEHL.P_LAEUFT'), date('d.m.Y H:i', isset($zu['start']) ? (int) $zu['start'] : time()),
                 isset($zl['angenommen']) ? (int) $zl['angenommen'] : 0, isset($zl['abgelehnt']) ? (int) $zl['abgelehnt'] : 0,
                 isset($zl['verworfen']) ? (int) $zl['verworfen'] : 0);
    if (!empty($zu['letzter']) && is_array($zu['letzter'])) {
        $t .= ' ' . sprintf(gardena_t('BEFEHL.P_LETZTER'), (string) $zu['letzter']['name'],
                            (string) $zu['letzter']['ergebnis'], max(0, time() - (int) $zu['letzter']['zeit']));
    }
    if (!empty($zl['verworfen'])) { $t .= ' ' . gardena_t('BEFEHL.P_VERWORFEN'); }
    return array(1, $t);
}

/** Die Zeilen von "befehlsbruecke.php --pruefen" (bb_pruefen()) fuer den Reiter Test; leer ohne Bruecke. */
function gardena_bruecke_pruefzeilen()
{
    if (!gardena_bruecke_laden()) { return array(); }
    ob_start();
    bb_pruefen();
    $aus = (string) ob_get_clean();
    return array_values(array_filter(explode("\n", $aus), 'strlen'));
}

/**
 * 1.2.37 (Entscheidung des Hausherrn 23.11.2026 "Nur gemeinsame Bereiche", Regeln/07): Zeile im Reiter Test -
 * faellt das gespeicherte Themen-Praefix auf einen gemeinsamen Bereich unter haus/? Speichern und Zurueckspielen
 * weisen ein solches Praefix ab; ein schon gespeichertes bleibt in Betrieb und ist hier rot, grau bei ausgeschaltetem MQTT.
 * Liste und Pruefung aus dem gemeinsamen Modul haus_bereiche.php. Rueckgabe array(stand, html).
 */
function gardena_pruef_praefix_haus($cfg)
{
    $p = gardena_mqtt_basis($cfg);
    $b = hb_bereich($p);
    if ($b !== '') {
        if (!((string) (isset($cfg['MQTT_ENABLED']) ? $cfg['MQTT_ENABLED'] : '0') === '1')) {
            return array(-1, sprintf(gardena_t('HAUSBEREICH.A_AUS'), strval($p), strval($b)));
        }
        return array(0, sprintf(gardena_t('HAUSBEREICH.A_NEIN'), strval($p), strval($b)));
    }
    return array(1, sprintf(gardena_t('HAUSBEREICH.A_JA'), strval($p)));
}

/**
 * 1.2.37: einmal je Aenderung eine Protokollzeile, solange das Praefix auf einen gemeinsamen Bereich faellt; der
 * Versand bleibt, wie er ist. Gemerkt in praefix_haus_gemeldet.txt im Datenordner. Rueckgabe der Bereich oder ''.
 */
function gardena_praefix_haus_melden($cfg, $merk = null)
{
    $p = gardena_mqtt_basis($cfg);
    if ($merk === null) {
        $merk = ((isset($GLOBALS['lbpdatadir']) && (string) $GLOBALS['lbpdatadir'] !== '') ? (string) $GLOBALS['lbpdatadir'] : (defined('LBPDATADIR') ? (string) LBPDATADIR : '.')) . '/praefix_haus_gemeldet.txt';
    }
    $b = hb_melden_faellig($p, $merk);
    if ($b !== '') {
        gardena_log('ERR', hb_logtext($p, $b));
    }
    return $b;
}

if (!function_exists('gardena_meld_block')) {

/* ---------------- Statusmeldungen an SignalBot (1.2.37, gemeinsames Modul meldung.php) ----------------
 *
 * Auftrag des Hausherrn 23.11.2026, Entscheidungen 23./24.11.2026: dieselben Anlaesse wie die Ansage, eigener Haken je
 * Anlass, ab Werk aus; Sperre, Bremse und Versand im Modul. Die Erkennung laeuft auch ohne Ausgabeart, wenn eine Meldung
 * eingeschaltet ist (gardena_meld_aktiv()), und legt einen Anlass hin, wenn Ansage ODER Meldung ihn will
 * (gardena_meld_will()); der Sender trennt die Wege wieder (gardena_meld_nur_ansage()).
 */

/** Die meldbaren Anlaesse: Name => Beschriftung (dieselben wie die Ansage). */
function gardena_meld_anlaesse()
{
    return array('beendet' => gardena_t('EINST.ANSAGE_BEENDET'), 'stoerung' => gardena_t('EINST.ANSAGE_STOERUNG'), 'batterie' => gardena_t('EINST.ANSAGE_BATTERIE'));
}

/** Die ab-Werk-Haken der Ansage dieser Linie: so stehen auch die Haken der Meldung, solange der Block nie gespeichert ist. */
function gardena_meld_haken_vorgabe()
{
    return array('beendet' => 1, 'stoerung' => 1, 'batterie' => 1);
}

/** Ist der Haken dieses Anlasses fuer die ANSAGE gesetzt? */
function gardena_ansage_anlass_sprache($a, $cfg = null)
{
    if ($cfg === null) { $cfg = gardena_ansage_conf(); }
    $anl = gardena_ansage_anlaesse(); $f = 'ansage_' . $a;
    return isset($anl[$f]) && is_array($cfg) && isset($cfg[$anl[$f]]) && (string) $cfg[$anl[$f]] === '1'
        && ansage_hoerbar(gardena_ansage_tts($cfg), gardena_ansage_regeln($cfg), gardena_ansage_k());
}

/** Der wirksame Block 'meldung' fuer den Betrieb (ungueltig gespeichert gilt als aus und wird im Formular genannt). */
function gardena_meld_block($cfg = null)
{
    if ($cfg === null) { $cfg = gardena_ansage_conf(); }
    list($b) = meld_block(is_array($cfg) && array_key_exists('meldung', $cfg) ? $cfg['meldung'] : null, gardena_meld_anlaesse(), gardena_meld_haken_vorgabe());
    return $b;
}

/** Die Beanstandungen eines gespeicherten Blocks (leer = gueltig). */
function gardena_meld_bean($cfg = null)
{
    if ($cfg === null) { $cfg = gardena_ansage_conf(); }
    list(, $f) = meld_block(is_array($cfg) && array_key_exists('meldung', $cfg) ? $cfg['meldung'] : null, gardena_meld_anlaesse(), gardena_meld_haken_vorgabe());
    return $f;
}

/** Ist irgendein Anlass zur Meldung eingeschaltet? Dann laeuft die Erkennung auch ohne Ausgabeart. */
function gardena_meld_aktiv($cfg = null)
{
    return meld_irgendein_an(gardena_meld_block($cfg));
}

/** Will die Ansage ODER die Meldung diesen Anlass? */
function gardena_meld_will($a, $cfg = null)
{
    if ($cfg === null) { $cfg = gardena_ansage_conf(); }
    return gardena_ansage_anlass_sprache($a, $cfg) || meld_anlass_an(gardena_meld_block($cfg), (string) $a);
}

/** Der Kontext des Moduls: Datenordner (data/plugins/<ordner>, daraus der Absender) und Texte - wie bei der Ansage. */
function gardena_meld_k()
{
    return gardena_ansage_k();
}

/** Fiel eine Stoerung in die Sperre und haelt sie an: die Wege, auf denen sie jetzt noch einmal zu legen ist (meld_nachholen()). */
function gardena_meld_nachholen($s, $stand, $jetzt)
{
    if (!function_exists('meld_nachholen')) { return ''; }
    $d = gardena_ansage_ordner();
    return meld_nachholen($s, $stand, $jetzt, $d, function () use ($d, $s) {
        $c = gardena_ansage_conf();
        $a = strtok($s, '|');
        return array('block' => gardena_meld_block($c), 'm' => gardena_meld_block($c)['sperre_min'], 'a' => gardena_ansage_regeln($c)['sperre_min'], 'ordner' => $d,
            'ansage' => gardena_ansage_anlass_sprache($a, $c));
    });
}

/** Fuer die Ansage nur Eintraege, deren Ansage-Haken gesetzt ist; ein Eintrag ohne bekannten Anlass bleibt wie bisher. */
function gardena_meld_nur_ansage(array $l, $cfg = null)
{
    if ($cfg === null) { $cfg = gardena_ansage_conf(); }
    $anl = gardena_meld_anlaesse();
    $aus = array();
    foreach ($l as $e) {
        if (is_array($e) && array_key_exists(meld_anlass_von($e), $anl) && !gardena_ansage_anlass_sprache(meld_anlass_von($e), $cfg)) { continue; }
        $aus[] = $e;
    }
    return $aus;
}

/** Die Eintraege an SignalBot melden. Protokoll: eine Zeile, wenn gesendet oder gescheitert (nie der Text). */
function gardena_meld_senden(array $l, $cfg = null)
{
    if ($cfg === null) { $cfg = gardena_ansage_conf(); }
    $b = gardena_meld_block($cfg);
    if (empty($b['ein']) || !$l) { return null; }
    $a = meld_regel_senden($l, $b, gardena_meld_k());
    if ($a['regel'] === '' || in_array($a['regel'], array('BREMSE', 'STAND', 'ORDNER'), true)) {
        gardena_ansage_zeile(meld_regel_kurz($a));
    }
    return $a;
}

/** Der Knopf "Testmeldung senden": array(angenommen, Satz). Geht an Haken, Sperre und Bremse vorbei. */
function gardena_meld_test()
{
    $r = meld_testmeldung(gardena_meld_k());
    gardena_ansage_zeile('Testmeldung an SignalBot: ' . ($r[0] ? 'angenommen' : 'nicht angenommen'));
    return $r;
}

/** Der Block im Einstellungsformular (unter den Ansage-Regeln, im selben Formular), mit Lage und Knopf. */
function gardena_meld_form_html($cfg = null)
{
    if ($cfg === null) { $cfg = gardena_ansage_conf(); }
    $e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
    $k = gardena_meld_k();
    $o = array();
    /* 1.2.37: unsichtbarer Doppel des Speicherknopfs VOR dem Knopf Testmeldung - die Eingabetaste in einem Textfeld
     * loest den ersten Absendeknopf des Formulars aus; sie soll speichern wie bisher, nicht die Testmeldung senden. */
    $o[] = '<button data-role="none" type="submit" tabindex="-1" aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden"></button>';
    $o[] = '<h3>' . $e(meld_t('TITEL', $k)) . '</h3>';
    $o[] = meld_formular_html(gardena_meld_block($cfg), gardena_meld_anlaesse(), array(), $k);
    list(, $lage) = meld_pruefzeile(gardena_meld_block($cfg), gardena_meld_bean($cfg), $k);
    $o[] = '<div class="sm-hilfe">' . $e(meld_t('F_TEST', $k) . ' ' . $lage) . '</div>';
    $o[] = '<div class="sm-knopfreihe"><button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="meld_test" value="1">'
         . $e(meld_t('K_TEST', $k)) . '</button></div>';
    return implode("\n", $o) . "\n";
}
}
