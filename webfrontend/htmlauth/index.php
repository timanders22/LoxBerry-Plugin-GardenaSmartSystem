<?php
/**
 * GARDENA smart system - Admin-Oberflaeche (LoxBerry 3/4, PHP 7.4+/8.x)
 *
 * Neu ab 1.1.0: Reiter nach Hausstandard, zweisprachig (de/en mit Englisch
 * als Rueckfallebene), und die Konfiguration wird beim Speichern
 * ZUSAMMENGEFUEHRT statt ueberschrieben.
 *
 * WICHTIG: LBWeb::lbheader() setzt SDK-Globalvariablen (u.a. $cfg aus der
 * general.json als stdClass) und wuerde gleichnamige Plugin-Variablen
 * ueberschreiben - deshalb tragen hier ALLE Variablen ein g-Praefix.
 */

require_once __DIR__ . '/eingaben.php';
eingaben_pruefen(array('ausgenommen' => 1, 'tts_ziel_art' => 1, 'tts_ziel_ein' => 1, 'tts_ziel_laut' => 1,
    'tts_ziel_loeschen' => 1, 'tts_ziel_sprache' => 1, 'tts_ziel_wo' => 1));
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
ini_set('display_errors', '0');

require_once 'loxberry_system.php';
require_once 'loxberry_log.php';
require_once 'loxberry_web.php';

global $lbpconfigdir, $lbpplugindir, $lbplogdir, $lbpbindir;

// Die Bibliotheken liegen seit 1.1.0 in bin/. loxberry_log.php wird hier
// mitgeladen, damit gardena_log() auch aus der Oberflaeche heraus wirklich
// schreibt - bis 1.0.2 fehlte es, und jede Meldung verschwand still.
//
// Welcher bin/-Ordner gilt, entscheidet der eigene Ablageort: installiert
// <Wurzel>/webfrontend/htmlauth/plugins/<ordner> -> <Wurzel>/bin/plugins/<ordner>,
// im ausgepackten Archiv <archiv>/webfrontend/htmlauth -> <archiv>/bin. Bis
// 1.2.9 stand hier $lbpbindir, und aus einem Archiv heraus, in dem das SDK
// keinen Pluginordner erkennt, zeigte er auf bin/plugins/ der Anlage ohne
// Ordnernamen - die Seite brach beim Einbinden ab (in WSL gemessen,
// Pruefung-GardenaSmartSystem-1.2.10, Fall L5).
if (basename(dirname(__DIR__)) === 'plugins' && basename(dirname(dirname(__DIR__))) === 'htmlauth') {
    $gbindir = dirname(dirname(dirname(dirname(__DIR__)))) . '/bin/plugins/' . basename(__DIR__);
} else {
    $gbindir = dirname(dirname(__DIR__)) . '/bin';
}
if (!is_file($gbindir . '/functions.inc.php') || !is_file($gbindir . '/gardena.class.inc.php')) {
    http_response_code(500);
    echo 'GARDENA smart system: die Bibliothek des Plugins fehlt unter '
        . htmlspecialchars($gbindir, ENT_QUOTES, 'UTF-8') . ' - Plugin neu installieren.';
    exit;
}
require_once $gbindir . '/functions.inc.php';
require_once $gbindir . '/gardena.class.inc.php';
// 1.2.29: das gemeinsame Sicherungsmodul - byte-gleiche Abschrift der Stammfassung
// Werkzeuge/gemeinsam/sicherung.php neben dieser Datei (Regeln/05).
require_once __DIR__ . '/sicherung.php';

/*
 * Kein Protokollobjekt des SDK mehr (bis 1.2.7: LBLog::newLog 'GardenaUI').
 *
 * Es legte bei jedem Seitenaufruf, der etwas protokollierte, eine neue Datei
 * mit Zeitstempel an, und wegen loglevel -1 in der Plugin-Datenbank stand
 * darin trotzdem keine Meldung. Seit 1.2.8 schreibt gardena_log() fuer
 * Dienst, Endpunkt und Oberflaeche in EINE Datei: gardena.log.
 */

/*
 * Der Ordnername des Plugins - EINE Quelle fuer alles, was eine Adresse
 * baut: die angezeigten Adressen, die Knoepfe im Reiter Test und die
 * Vorlage der Steuerbefehle.
 *
 * $lbpplugindir setzt das SDK. Fehlt es wider Erwarten, wird der Name aus
 * dem Konfigurationspfad abgeleitet - den kennt das SDK ebenfalls, und er
 * traegt denselben Ordnernamen. Erst danach die Umgebungsvariable. Kein
 * fester Name als Rueckfall: LoxBerry haengt bei einer Namenskollision eine
 * Nummer an (gardenasmartsystem01), ein geratener Name waere dann falsch.
 */
$gordner = (string) $lbpplugindir;
if ($gordner === '') { $gordner = basename((string) $lbpconfigdir); }
if ($gordner === '' || $gordner === '.') { $gordner = (string) getenv('LBPPLUGINDIR'); }

$gconfigfile = $lbpconfigdir . '/gardena.cfg';
$gcachefile = $lbpconfigdir . '/devices_cache.json';
$glogfile = $lbplogdir . '/gardena.log';   // seit 1.2.8 das eine Protokoll des Plugins

/* Die Kurzformen gt()/ge() sind seit 1.1.6 aufgeloest (Sprachmechanik-
 * Vereinheitlichung 13.08.2026): ueberall stehen die vollen Namen
 * gardena_t() und gardena_e() - BEIDE seit 1.2.6 aus bin/functions.inc.php.
 * Der Escape-Helfer stand bis dahin hier, und damit konnte keine
 * Bibliotheksfunktion ihn benutzen: die Lesefunktion der Sicherung maskierte
 * deshalb selbst, die Oberflaeche ein zweites Mal, und der Anwender las
 * "A&amp;B" statt "A&B". Die Hausform sieht ihn in der Bibliothek vor. */

/* ==================================================================
 * Selbstpruefung (Reiter Test)
 *
 * Beantwortet OHNE Loxone und ohne etwas auszuloesen: traegt die
 * Einrichtung? Je Zeile eine Frage mit Haekchen, Hinweis oder Kreuz.
 *
 * Zwei Regeln, an denen sich diese Seite messen lassen muss:
 *
 *   Die Ursache steht VOR der Wirkung. "Ist die Erweiterung sockets da?"
 *   kommt vor "Sind Werte angekommen?", weil die erste die zweite erklaert.
 *   Wer die Reihenfolge umdreht, schickt den Leser in die falsche Ecke.
 *
 *   Ein Hinweis ist fuer "geht mich nichts an" da, nicht fuer "ich weiss es
 *   nicht". Eine unklare Lage ist ein Kreuz. Die Zusammenfassung darf nicht
 *   besser aussehen als ihr schlechtester Punkt - sonst beruhigt sie genau
 *   dort, wo jemand hinsieht, weil etwas nicht stimmt.
 * ================================================================== */

/* ==================================================================
 * Schutz gegen fremde Absender (Muster aus dem Abfahrts-Assistenten)
 *
 * Der angemeldete Bereich ist durch die Anmeldung des LoxBerry geschuetzt -
 * gegen eine fremde Seite schuetzt das nicht: der Browser schickt die
 * hinterlegten Zugangsdaten bei einer Anfrage von aussen mit. Ein
 * untergeschobenes Formular haette damit "Neues Token erzeugen" ausloesen
 * koennen; danach beantwortet der Endpunkt jeden Virtuellen Ausgang in
 * Loxone mit 403 - und ein Virtueller Ausgang wertet die Antwort nicht aus,
 * der Ausfall bliebe still.
 *
 * Der Wert wird aus dem Zugriffstoken abgeleitet. Eine fremde Seite kann ihn
 * wegen der Gleiche-Herkunft-Regel nicht lesen und deshalb nicht mitschicken.
 * Geprueft wird EINMAL zentral, nicht in jedem Handler - einen Handler kann
 * man vergessen.
 * ================================================================== */
function gardena_formtoken($cfg)
{
    return hash_hmac('sha256', 'formular-v1', (string) $cfg['TOKEN']);
}

/*
 * Merkmal fuer den Zustand "unlesbar" (1.2.11, O4).
 *
 * Ist die gardena.cfg unlesbar, gibt es kein Token, aus dem sich das Merkmal
 * ableiten liesse - bis 1.2.10 wurde dann JEDER POST abgewiesen, auch das
 * Zurueckspielen der eigenen Sicherung, und die Meldung erhob einen Verdacht
 * auf einen fremden Absender (oberflaeche Befund B7). In diesem Zustand traegt
 * jedes Formular ein Merkmal aus einem eigenen Geheimnis im Datenordner (0600),
 * und angenommen wird damit NUR das Zurueckspielen - der Heilweg.
 */
function gardena_formgeheimnis()
{
    global $lbpdatadir;
    $d = (string) $lbpdatadir;
    if ($d === '' || gardena_lage() === '') { return ''; }
    $f = rtrim($d, '/') . '/formgeheimnis';
    $w = is_file($f) ? trim((string) @file_get_contents($f)) : '';
    if (preg_match('/^[0-9a-f]{32}$/', $w) === 1) { return $w; }
    try {
        $w = bin2hex(random_bytes(16));
    } catch (Exception $e) {
        return '';
    } catch (Error $e) {
        return '';
    }
    if (!is_dir($d)) { @mkdir($d, 0775, true); }
    $tmp = $f . '.' . getmypid() . '.tmp';
    if (!gardena_nebendatei_schreiben($tmp, $w, 0600)) { return ''; }
    if (!@rename($tmp, $f)) { @unlink($tmp); return ''; }
    return $w;
}

function gardena_formtoken_notfall()
{
    $s = gardena_formgeheimnis();
    return ($s === '') ? '' : hash_hmac('sha256', 'formular-notfall-v1', $s);
}

function gardena_formtoken_notfall_ok()
{
    $ist = isset($_POST['formtoken']) && is_string($_POST['formtoken']) ? $_POST['formtoken'] : '';
    $soll = gardena_formtoken_notfall();
    if ($ist === '' || $soll === '') { return false; }
    return hash_equals($soll, $ist);
}

function gardena_formtoken_ok($cfg)
{
    $ist = isset($_POST['formtoken']) && is_string($_POST['formtoken'])
        ? $_POST['formtoken'] : '';
    // Fail closed: ohne hinterlegtes Token gibt es nichts zu vergleichen,
    // und hash_equals('', '') waere wahr.
    if ($ist === '' || (string) $cfg['TOKEN'] === '') { return false; }
    return hash_equals(gardena_formtoken($cfg), $ist);
}

/**
 * Steht das MQTT-Gateway auf Autostart?
 * true = ja, false = nein, null = nicht feststellbar.
 *
 * Stand bis 1.1.9 mitten in der Markup-Zeile des MQTT-Reiters. Damit war sie
 * erst ab dort definiert - die Selbstpruefung im Reiter Test haette sich
 * darauf verlassen muessen, dass die Reiter in einer bestimmten Reihenfolge
 * gerendert werden. Der Schluessel heisst Gatewayautostart, nicht
 * Mqtt.Autostart.
 */
function gard_hs_autostart()
{
    // Kein fester Systempfad als Rueckfall (bis 1.2.7 stand hier der feste
    // Installationspfad, Regeln/06): dieselbe Reihenfolge wie gardena_gateway_fassung().
    $h = getenv('LBHOMEDIR');
    if (!$h && defined('LBHOMEDIR')) { $h = LBHOMEDIR; }
    if (!$h) { $h = lb_wurzel_ermitteln(); }
    if (!$h) { return null; }
    $g = $h . '/config/system/general.json';
    if (!is_file($g)) { return null; }
    $j = json_decode((string) @file_get_contents($g), true);
    if (!is_array($j) || !isset($j['Mqtt'])) { return null; }
    return gesund_autostart(isset($j['Mqtt']['Gatewayautostart']) ? $j['Mqtt']['Gatewayautostart'] : null);
}

/** $stand: 1 = Haekchen, 0 = Hinweis, -1 = Kreuz */
function gardena_pruefzeile($stand, $frage, $antwort)
{
    return array('stand' => (int) $stand, 'frage' => (string) $frage, 'antwort' => (string) $antwort);
}

/** Lesbare Altersangabe in Sekunden -> "vor 3 Minuten" */
function gardena_alter_text($sekunden)
{
    $sekunden = (int) $sekunden;
    if ($sekunden < 90) { return sprintf(gardena_t('TEST.ALTER_S'), $sekunden); }
    if ($sekunden < 5400) { return sprintf(gardena_t('TEST.ALTER_M'), (int) round($sekunden / 60)); }
    return sprintf(gardena_t('TEST.ALTER_H'), (int) round($sekunden / 3600));
}

/**
 * Alle Pruefzeilen. Liest nur - kein API-Aufruf, kein Versand, kein
 * Schreiben (ausgenommen seit 1.2.30 die Probedatei der Zeile "Vervollstaendigen"
 * in einem eigenen Ordner unter dem temporaeren Verzeichnis, danach entfernt). Rueckgabe: array('zeilen' => …, 'gut' => n, 'gesamt' => m,
 * 'kreuze' => k)
 */
/**
 * Den eigenen Endpunkt wirklich aufrufen - serverseitig ueber 127.0.0.1, mit
 * drei Ausgaengen (1.2.11, O5; Regeln/04): array(HTTP-Code, Rumpf); Code 0 heisst
 * "keine Antwort / nicht feststellbar". Nur der Selbsttest (?selftest=1), der
 * nichts ausloest; 3 s Zeitgrenze. Kopfzeilen ueber stream_get_meta_data().
 */
function gardena_endpunkt_probe($ordner, $token)
{
    $url = 'http://127.0.0.1/plugins/' . rawurlencode((string) $ordner)
         . '/index.php?selftest=1&token=' . rawurlencode((string) $token);
    if (function_exists('curl_init') && function_exists('curl_exec')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        $r = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (PHP_VERSION_ID < 80000) { curl_close($ch); }
        return array($r === false ? 0 : $code, (string) $r);
    }
    if (!ini_get('allow_url_fopen')) { return array(0, ''); }
    $ctx = stream_context_create(array('http' => array('timeout' => 3, 'ignore_errors' => true,
                                                       'follow_location' => 0)));
    $fh = @fopen($url, 'rb', false, $ctx);
    if ($fh === false) { return array(0, ''); }
    $meta = stream_get_meta_data($fh);
    $rumpf = (string) @stream_get_contents($fh);
    fclose($fh);
    $code = 0;
    foreach ((isset($meta['wrapper_data']) && is_array($meta['wrapper_data'])) ? $meta['wrapper_data'] : array() as $h) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', (string) $h, $m)) { $code = (int) $m[1]; }
    }
    return array($code, $rumpf);
}

/**
 * Sprachausgabe im Reiter Test (1.2.15, Nr. 36 b): die Zeile des Moduls und die
 * Zeile der Anlaesse. Alexa-NG/Chromecast werden nur bei geoeffnetem Reiter Test
 * gefragt (selftest=1, spricht nicht); der Music Server nie.
 * Stand des Moduls 1 Haken, 0 Kreuz, -1 Hinweis, -2 grau -> hier 1, -1, 0, 0.
 */
function gardena_ansage_pruefzeilen($cfg, $netz)
{
    $z = array();
    if (!function_exists('ansage_pruefzeile')) {
        $z[] = gardena_pruefzeile(-1, gardena_t('TEST.F_ANSAGE'),
            sprintf(gardena_t('TEST.A_ANSAGE_FEHLT'), implode(', ', gardena_ansage_gesucht())));
        return $z;
    }
    $kaputt = false;
    $tts = gardena_tts_aus_cfg($cfg, $kaputt);
    $k = gardena_ansage_k();
    $k['e'] = function ($s) { return (string) $s; };      // die Tabelle maskiert selbst
    list($st, $text) = ansage_pruefzeile(gardena_ansage_pruefblock(), (bool) $netz, $k);
    $stand = ($st === 1) ? 1 : (($st === 0) ? -1 : 0);
    if ($kaputt) {
        $stand = -1;
        $text = gardena_t('TEST.A_ANSAGE_KAPUTT') . ' ' . $text;
    }
    $z[] = gardena_pruefzeile($stand, gardena_t('TEST.F_ANSAGE'), $text);
    if (!gardena_ansage_an($tts)) {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_ANSAGE_ANLAESSE'), gardena_t('TEST.A_ANSAGE_ANLAESSE_AUS'));
        return $z;
    }
    $gewaehlt = array();
    foreach (gardena_ansage_anlaesse() as $feld => $schl) {
        if (isset($cfg[$schl]) && (string) $cfg[$schl] === '1') {
            $gewaehlt[] = gardena_t('EINST.ANSAGE_' . strtoupper(substr($feld, 7)));
        }
    }
    $m = gardena_ansage_merker_lesen();
    $l = $m['letzte'];
    $letzte = (isset($l['t']) && (int) $l['t'] > 0)
        ? sprintf(gardena_t('TEST.A_ANSAGE_LETZTE'), gardena_alter_text(max(0, time() - (int) $l['t'])),
                  (isset($l['stand']) && (int) $l['stand'] === 1) ? gardena_t('TEST.A_ANSAGE_GESENDET')
                                                                  : gardena_t('TEST.A_ANSAGE_NICHT_GESENDET'))
        : gardena_t('TEST.A_ANSAGE_NIE');
    if (!$gewaehlt) {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_ANSAGE_ANLAESSE'), gardena_t('TEST.A_ANSAGE_KEINER'));
    } elseif ((string) $cfg['ENABLED'] !== '1') {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_ANSAGE_ANLAESSE'), gardena_t('TEST.A_ANSAGE_PLUGIN_AUS'));
    } else {
        $t = sprintf(gardena_t('TEST.A_ANSAGE_ANLAESSE'), implode(', ', $gewaehlt)) . ' ' . $letzte;
        $s = 1;
        if ((string) $cfg['VENTIL_SCHNITTSTELLE'] === '1' && (string) $cfg['ANSAGE_BEENDET'] === '1') {
            $t .= ' ' . gardena_t('TEST.A_ANSAGE_DOPPELT');
        }
        $z[] = gardena_pruefzeile($s, gardena_t('TEST.F_ANSAGE_ANLAESSE'), $t);
    }
    return $z;
}

function gardena_selbstpruefung($cfg, $cfgdatei, $cachedatei, $cache, $bindir, $cfgdir, $ordner, $netz = false)
{
    $z = array();

    // ---- Voraussetzungen (die Ursachen) ----
    // Ausgeschaltet ist eine Entscheidung, kein Fehler (1.2.11, O5): ein
    // Hinweis statt eines Kreuzes, und die Zeilen, die einen Abruf erwarten,
    // stehen dann ebenfalls als Hinweis da (Regeln/04, BatterieBMS 0.9.17).
    $aus = ((string) $cfg['ENABLED'] !== '1');
    $z[] = gardena_pruefzeile(
        ($cfg['ENABLED'] == '1') ? 1 : 0,
        gardena_t('TEST.F_AKTIV'),
        ($cfg['ENABLED'] == '1') ? gardena_t('TEST.A_AKTIV_JA') : gardena_t('TEST.A_AKTIV_NEIN'));

    $zugang = ($cfg['CLIENT_ID'] !== '' && $cfg['CLIENT_SECRET'] !== '');
    $z[] = gardena_pruefzeile($zugang ? 1 : -1, gardena_t('TEST.F_ZUGANG'),
        $zugang ? gardena_t('TEST.A_ZUGANG_JA') : gardena_t('TEST.A_ZUGANG_NEIN'));

    $z[] = gardena_pruefzeile(($cfg['TOKEN'] !== '') ? 1 : -1, gardena_t('TEST.F_TOKEN'),
        ($cfg['TOKEN'] !== '') ? gardena_t('TEST.A_TOKEN_JA') : gardena_t('TEST.A_TOKEN_NEIN'));

    // Ohne sockets geht WEDER UDP NOCH MQTT - das Gateway wird ebenfalls
    // ueber UDP beschickt. Deshalb steht die Zeile vor allem, was sendet.
    $sock = gardena_udp_moeglich();
    $z[] = gardena_pruefzeile($sock ? 1 : -1, gardena_t('TEST.F_SOCKETS'),
        $sock ? gardena_t('TEST.A_SOCKETS_JA') : gardena_t('TEST.A_SOCKETS_NEIN'));

    // cURL ist ein Hinweis, kein Kreuz: es gibt den Ersatzweg ueber Streams.
    $z[] = gardena_pruefzeile(gardena::hasCurl() ? 1 : 0, gardena_t('TEST.F_CURL'),
        gardena::hasCurl() ? gardena_t('TEST.A_CURL_JA') : gardena_t('TEST.A_CURL_NEIN'));

    $z[] = gardena_pruefzeile(is_file($bindir . '/gardenaMain.php') ? 1 : -1,
        gardena_t('TEST.F_DIENST'),
        is_file($bindir . '/gardenaMain.php') ? gardena_t('TEST.A_DIENST_JA')
                                              : gardena_t('TEST.A_DIENST_NEIN'));

    /* ---- Steht der Cron-Eintrag? (1.2.11, O5; Regeln/04, Raumklima 0.11.8) ----
     * An ALLEN Cron-Orten gesucht (glob cron.*min): das findet den Eintrag
     * unabhaengig vom Takt und zeigt Reste an einem anderen Takt. Ein
     * Verzeichnis statt einer Datei laeuft nicht (Regeln/06, MarstekVenus).
     * Bis 1.2.10 fehlte die Zeile: mit geloeschtem Cron-Eintrag war der Reiter
     * byteweise gleich (oberflaeche Befund B8). */
    $home = gardena_lbhome();
    $cron = ($home !== '' && (string) $ordner !== '') ? glob($home . '/system/cron/cron.*min/' . $ordner) : array();
    if (!is_array($cron)) { $cron = array(); }
    $cron_datei = array();
    $cron_ordner = array();
    foreach ($cron as $c) {
        if (is_dir($c)) { $cron_ordner[] = basename(dirname($c)); } elseif (is_file($c)) { $cron_datei[] = basename(dirname($c)); }
    }
    if ($cron_ordner) {
        $z[] = gardena_pruefzeile(-1, gardena_t('TEST.F_CRON'),
            sprintf(gardena_t('TEST.A_CRON_ORDNER'), implode(', ', $cron_ordner)));
    } elseif (count($cron_datei) === 1 && $cron_datei[0] === 'cron.05min') {
        $z[] = gardena_pruefzeile(1, gardena_t('TEST.F_CRON'), sprintf(gardena_t('TEST.A_CRON_OK'), $cron_datei[0]));
    } elseif ($cron_datei) {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_CRON'),
            sprintf(gardena_t('TEST.A_CRON_ANDERS'), implode(', ', $cron_datei)));
    } elseif (gardena_lage() === 'installiert') {
        $z[] = gardena_pruefzeile(-1, gardena_t('TEST.F_CRON'), gardena_t('TEST.A_CRON_FEHLT'));
    } else {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_CRON'), gardena_t('TEST.A_CRON_NICHT_INSTALLIERT'));
    }

    /* ---- Antwortet der eigene Endpunkt? (1.2.11, O5; Regeln/04) ----
     * Ein echter Aufruf auf 127.0.0.1 - nur, wenn der Reiter Test der offene
     * ist (alle Reiter stehen in EINER Seite). Drei Ausgaenge: Haken bei
     * HTTP 200 mit SELFTEST;OK=1, Kreuz mit Code und Rumpfanfang, Hinweis bei
     * keiner Antwort (ein Webserver, der nur eine Anfrage zugleich
     * bearbeitet, kann sich nicht selbst aufrufen). */
    if (!$netz) {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_ENDPUNKT'), gardena_t('TEST.A_ENDPUNKT_NUR_TEST'));
    } elseif ((string) $cfg['TOKEN'] === '') {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_ENDPUNKT'), gardena_t('TEST.A_ENDPUNKT_KEIN_TOKEN'));
    } else {
        list($e_code, $e_rumpf) = gardena_endpunkt_probe($ordner, $cfg['TOKEN']);
        if ($e_code === 0) {
            $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_ENDPUNKT'), gardena_t('TEST.A_ENDPUNKT_KEINE_ANTWORT'));
        } elseif ($e_code === 200 && strpos($e_rumpf, 'SELFTEST;OK=1') === 0) {
            $z[] = gardena_pruefzeile(1, gardena_t('TEST.F_ENDPUNKT'), gardena_t('TEST.A_ENDPUNKT_OK'));
        } else {
            $z[] = gardena_pruefzeile(-1, gardena_t('TEST.F_ENDPUNKT'), sprintf(gardena_t('TEST.A_ENDPUNKT_FEHL'),
                $e_code, substr(trim(str_replace(array("\r", "\n"), ' ', $e_rumpf)), 0, 80)));
        }
    }

    // ---- Die Wege ----
    $udp = ($cfg['UDP_ENABLED'] != '0');
    $mqtt = ($cfg['MQTT_ENABLED'] == '1');
    $eigene = gardena_cfg_eigene_schluessel($cfgdatei);
    $quelle = array();
    foreach (array('UDP_ENABLED', 'MQTT_ENABLED') as $s) {
        if (!in_array($s, $eigene, true)) { $quelle[] = $s; }
    }
    $wege = array();
    if ($udp) { $wege[] = 'UDP'; }
    if ($mqtt) { $wege[] = 'MQTT'; }
    $wegtext = $wege ? implode(' + ', $wege) : gardena_t('TEST.A_WEGE_KEINER');
    if ($quelle) { $wegtext .= ' — ' . sprintf(gardena_t('TEST.A_WEGE_VORGABE'), implode(', ', $quelle)); }
    $z[] = gardena_pruefzeile($wege ? 1 : -1, gardena_t('TEST.F_WEGE'), $wegtext);

    // ---- MQTT-Gateway ----
    if ($mqtt) {
        $auto = gard_hs_autostart();
        $port = gardena_mqtt_udpport();
        if ($auto === false) {
            $z[] = gardena_pruefzeile(-1, gardena_t('TEST.F_GATEWAY'), gardena_t('TEST.A_GATEWAY_AUS'));
        } elseif (!$port) {
            $z[] = gardena_pruefzeile(-1, gardena_t('TEST.F_GATEWAY'), gardena_t('TEST.A_GATEWAY_KEINPORT'));
        } elseif ($auto === null) {
            // Unklar ist ein Kreuz, kein Hinweis.
            $z[] = gardena_pruefzeile(-1, gardena_t('TEST.F_GATEWAY'), gardena_t('TEST.A_GATEWAY_UNBEKANNT'));
        } else {
            $z[] = gardena_pruefzeile(1, gardena_t('TEST.F_GATEWAY'),
                sprintf(gardena_t('TEST.A_GATEWAY_OK'), (int) $port));
        }
    } else {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_GATEWAY'), gardena_t('TEST.A_GATEWAY_UNNOETIG'));
    }

    // ---- 1.2.37: faellt das Themen-Praefix auf einen gemeinsamen Bereich unter haus/ (Regeln/07)? ----
    $ghb = gardena_pruef_praefix_haus($cfg);
    $z[] = gardena_pruefzeile($ghb[0], gardena_t('HAUSBEREICH.F_TEST'), $ghb[1]);

    // ---- Takt und Ruecknahme ----
    $st = gardena_status_lesen($cfgdir);
    if (!empty($st['sperre_bis']) && time() < (int) $st['sperre_bis']) {
        // Das ist kein Fehler des Plugins, aber der Anwender bekommt bis
        // dahin keine neuen Werte - und genau danach sucht er.
        $z[] = gardena_pruefzeile(-1, gardena_t('TEST.F_TAKT'),
            sprintf(gardena_t('TEST.A_TAKT_SPERRE'), date('H:i', (int) $st['sperre_bis'])));
    } else {
        $z[] = gardena_pruefzeile(1, gardena_t('TEST.F_TAKT'),
            sprintf(gardena_t('TEST.A_TAKT'), gardena_intervall($cfg)));
    }

    // ---- Was wirklich passiert ist (die Wirkungen) ----
    $grenze = gardena_frist($cfg);
    if ($aus) {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_ERFOLG'), empty($st['letzter_erfolg'])
            ? gardena_t('TEST.A_ERFOLG_AUS_NIE')
            : sprintf(gardena_t('TEST.A_ERFOLG_AUS'), gardena_alter_text(time() - (int) $st['letzter_erfolg'])));
    } elseif (empty($st['letzter_erfolg'])) {
        $z[] = gardena_pruefzeile(-1, gardena_t('TEST.F_ERFOLG'), gardena_t('TEST.A_ERFOLG_NIE'));
    } else {
        $alter = time() - (int) $st['letzter_erfolg'];
        $z[] = gardena_pruefzeile($alter > $grenze ? -1 : 1, gardena_t('TEST.F_ERFOLG'),
            sprintf($alter > $grenze ? gardena_t('TEST.A_ERFOLG_ALT') : gardena_t('TEST.A_ERFOLG_OK'),
                    gardena_alter_text($alter)));
    }

    if ($aus) {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_ZUSTELLUNG'), gardena_t('TEST.A_ZUSTELLUNG_AUS'));
    } elseif (!empty($st['verloren'])) {
        $z[] = gardena_pruefzeile(-1, gardena_t('TEST.F_ZUSTELLUNG'),
            sprintf(gardena_t('TEST.A_ZUSTELLUNG_FEHL'), (int) $st['verloren'], (int) $st['werte']));
    } elseif (empty($st['werte'])) {
        $z[] = gardena_pruefzeile(-1, gardena_t('TEST.F_ZUSTELLUNG'), gardena_t('TEST.A_ZUSTELLUNG_NICHTS'));
    } else {
        $z[] = gardena_pruefzeile(1, gardena_t('TEST.F_ZUSTELLUNG'),
            sprintf(gardena_t('TEST.A_ZUSTELLUNG_OK'), (int) $st['werte']));
    }

    // Kein Kreuz: dass die Wolke ein Attribut ohne Wert liefert, ist nicht
    // der Fehler des Plugins. Es erklaert aber, warum ein virtueller Eingang
    // in Loxone nie einen Wert bekommt - und genau danach sucht man sonst
    // lange. Seit 1.2.0 wird so ein Attribut nicht mehr als leere Zeile
    // gesendet, die Loxone als 0 lesen wuerde.
    //
    // Ohne einen einzigen erfolgreichen Lauf gibt es keine Antwort, ueber die
    // sich urteilen liesse. Bis 1.2.7 stand dann ein Haekchen mit "jedes
    // Attribut der letzten Antwort trug einen Wert" - gemessen am frisch
    // installierten Geraet am 17.09.2026, das nie abgerufen hatte. Eine
    // Pruefung ueber eine leere Menge ist "nicht feststellbar", nicht "gut".
    if (empty($st['letzter_erfolg']) && empty($st['ohne_inhalt'])) {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_LEER'), gardena_t('TEST.A_LEER_NIE'));
    } else {
        $z[] = gardena_pruefzeile(empty($st['ohne_inhalt']) ? 1 : 0, gardena_t('TEST.F_LEER'),
            empty($st['ohne_inhalt']) ? gardena_t('TEST.A_LEER_KEINE')
                                      : sprintf(gardena_t('TEST.A_LEER'), (int) $st['ohne_inhalt']));
    }

    if (!empty($st['fehler'])) {
        $z[] = gardena_pruefzeile($aus ? 0 : -1, gardena_t('TEST.F_FEHLER'), (string) $st['fehler']);
    }

    // ---- Geraete und Namen ----
    $namen = array();
    $anzahl = 0;
    if (!empty($cache['locations']) && is_array($cache['locations'])) {
        foreach ($cache['locations'] as $loc) {
            if (empty($loc['devices']) || !is_array($loc['devices'])) { continue; }
            foreach ($loc['devices'] as $devid => $dev) {
                $anzahl++;
                $n = (is_array($dev) && isset($dev['name']) && $dev['name'] !== '')
                    ? (string) $dev['name'] : (string) $devid;
                if (gardena_name_umgeschrieben($n)) {
                    $namen[] = $n . ' → ' . gardena_mqtt_thema($n);
                }
            }
        }
    }
    $z[] = gardena_pruefzeile($anzahl > 0 ? 1 : ($aus ? 0 : -1), gardena_t('TEST.F_GERAETE'),
        $anzahl > 0 ? sprintf(gardena_t('TEST.A_GERAETE'), $anzahl) : gardena_t('TEST.A_GERAETE_KEINE'));

    // Kein Kreuz: umgeschriebene Namen sind zulaessig und funktionieren.
    // Der Anwender soll nur wissen, wonach er im Broker sucht.
    // Ohne ein einziges Geraet ist "alle Namen unveraendert" eine Aussage
    // ueber die leere Menge (bis 1.2.7 ein Haekchen) - jetzt ein Hinweis.
    if ($anzahl === 0) {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_NAMEN'), gardena_t('TEST.A_NAMEN_KEINE'));
    } else {
        $z[] = gardena_pruefzeile($namen ? 0 : 1, gardena_t('TEST.F_NAMEN'),
            $namen ? implode(' · ', $namen) : gardena_t('TEST.A_NAMEN_OK'));
    }

    /* ---- Gruppe 5 / MQTT (1.2.21): Namenstabelle, Abo fuer Gateway V1, Befehlsbruecke ----
     * Die Namen der Einbindung in Loxone gegen die Themen, die der Sender bildet (Entwurf ga 2.4); das Abo der
     * Datei mqtt_subscriptions.cfg (E8); die Bruecke gemessen am Erzeugnis wie im Waechter (Entwurf gemeinsam 2.11),
     * dazu ihre Einrichtungspruefung (--pruefen). Aus (Haken) ist ein Hinweis, kein Kreuz. */
    list($n_ok, $n_text) = gardena_mqtt_namen_probe($cache, $cfg);
    $z[] = gardena_pruefzeile($n_ok ? 1 : -1, gardena_t('TEST.F_NAMENSTABELLE'), $n_text);
    /* Nachtwelle N6 (1.2.22): stehen unter MQTT-Gateway V2 die Haken der Hakenliste mit dem richtigen Noncached?
     * Liest config/system/subscriptions.json. In dieser Tabelle ist 0 ein Hinweis und -1 ein Kreuz: trifft nicht zu
     * (MQTT aus, V1, nicht feststellbar) -> Hinweis, es fehlt etwas -> Kreuz. */
    list($g_v2s, $g_v2t) = gardena_v2_haken_lage($cache, $cfg);
    $z[] = gardena_pruefzeile($g_v2s === 1 ? 1 : ($g_v2s === 2 ? 0 : -1), gardena_t('TEST.F_V2_HAKEN'), $g_v2t);
    list($a_pfad, $a_da) = gardena_abo_datei($cfg);
    if ($a_pfad === '') {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_ABO'), gardena_t('TEST.A_ABO_NICHT_INSTALLIERT'));
    } elseif (!$a_da && ((string) $cfg['MQTT_ENABLED'] !== '1' || gardena_gateway_fassung() >= 2)) {
        // Unter Gateway V2 und mit MQTT aus braucht es die Datei nicht - ein Hinweis, kein Kreuz.
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_ABO'), sprintf(gardena_t('TEST.A_ABO_UNNOETIG'), $a_pfad));
    } else {
        $z[] = gardena_pruefzeile($a_da ? 1 : -1, gardena_t('TEST.F_ABO'),
            sprintf(gardena_t($a_da ? 'TEST.A_ABO_JA' : 'TEST.A_ABO_NEIN'), $a_pfad));
    }
    list($b_stand, $b_text) = gardena_pruef_bruecke($cfg);
    $z[] = gardena_pruefzeile($b_stand, gardena_t('TEST.F_BRUECKE'), $b_text);
    $b_pz = gardena_bruecke_pruefzeilen();
    if (!$b_pz) {
        $z[] = gardena_pruefzeile(-1, gardena_t('TEST.F_BRUECKE_PRUEFEN'), gardena_t('TEST.A_BRUECKE_PRUEFEN_KEINE'));
    } else {
        $b_fehl = count(preg_grep('/^\[FEHL\]/', $b_pz));
        $z[] = gardena_pruefzeile($b_fehl ? -1 : 1, gardena_t('TEST.F_BRUECKE_PRUEFEN'), implode(' | ', $b_pz));
    }

    // ---- Die Loxone-Vorlagen ----
    if (!is_file($cachedatei)) {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_VORLAGE'), gardena_t('TEST.A_VORLAGE_KEIN_ABBILD'));
    } elseif (!function_exists('simplexml_load_string')) {
        $z[] = gardena_pruefzeile(-1, gardena_t('TEST.F_VORLAGE'), gardena_t('TEST.A_VORLAGE_KEIN_XML'));
    } else {
        // Die erzeugte Datei wirklich durch den Zerleger schicken. Der
        // Anwender merkt eine kaputte Vorlage sonst erst in Loxone Config -
        // und sucht den Fehler dann bei sich.
        $kaputt = array();
        $vorher = libxml_use_internal_errors(true);
        $ausg = gardena_ausgenommen($cfg);
        /* Gruppe 5 / MQTT (1.2.21, E9): statt VI_gardena.xml (Knopf entfallen) die Vorlage der MQTT-Befehle. */
        $xa = gardena_befehle_vorlage(json_decode((string) @file_get_contents($cachedatei), true), $cfg, 'loxberry', 11884);
        if (!is_array($xa) || simplexml_load_string($xa[1]) === false) { $kaputt[] = 'VQ_gardena_mqtt.xml'; }
        list(, $xb) = gardena_vorlage_vo($cachedatei, $cfg['TOKEN'], $ordner);
        if (simplexml_load_string($xb) === false) { $kaputt[] = 'VQ_gardena_steuern.xml'; }
        list(, $xc) = gardena_vorlage_udp($cachedatei,
            !empty($cfg['UDPPORT']) ? (int) $cfg['UDPPORT'] : 5005, '', $ausg);
        if (simplexml_load_string($xc) === false) { $kaputt[] = 'VI_gardena_udp.xml'; }
        libxml_clear_errors();
        libxml_use_internal_errors($vorher);
        $z[] = gardena_pruefzeile($kaputt ? -1 : 1, gardena_t('TEST.F_VORLAGE'),
            $kaputt ? sprintf(gardena_t('TEST.A_VORLAGE_FEHL'), implode(', ', $kaputt))
                    : gardena_t('TEST.A_VORLAGE_OK'));
    }

    /* ---- Bauen Vorlage und Sender die UDP-Zeile GLEICH? ----
     *
     * Gemessen am Erzeugnis, nicht am Quelltext: fuer jedes Geraet des
     * Abbilds wird die Zeile gebildet, die der Dienst schicken WUERDE, und
     * geprueft, ob der Suchtext der Vorlage darin vorkommt. Bis 1.2.5 bauten
     * beide Seiten sie getrennt zusammen, und bei einem Geraetenamen mit zwei
     * Leerzeichen traf der Suchtext nie - der Eingang blieb auf DefVal="0".
     * Seit 1.2.20 zaehlen die abgeleiteten Zahlenfelder (online, maeht,
     * station, offen, an, stoerung; seit 1.2.19) mit: gelesen ueber
     * gardena_mit_zahlen(), wie die UDP-Vorlage sie anlegt. Ein Feld ohne
     * Wert ist nicht numerisch und zaehlt nicht - es geht auch nicht hinaus.
     */
    $u_ges = 0;
    $u_fehl = array();
    if (is_array($cache) && !empty($cache['locations'])) {
        foreach ($cache['locations'] as $u_loc) {
            if (empty($u_loc['devices']) || !is_array($u_loc['devices'])) { continue; }
            foreach ($u_loc['devices'] as $u_id => $u_dev) {
                $u_name = isset($u_dev['name']) && $u_dev['name'] !== '' ? $u_dev['name'] : $u_id;
                if (empty($u_dev['services']) || !is_array($u_dev['services'])) { continue; }
                foreach ($u_dev['services'] as $u_typ => $u_attrs) {
                    if (!is_array($u_attrs)) { continue; }
                    foreach (gardena_mit_zahlen($u_typ, $u_attrs) as $u_a => $u_v) {
                        if ($u_a === '_service_id' || !is_array($u_v)
                            || !array_key_exists('value', $u_v)) { continue; }
                        if (!is_numeric($u_v['value'])) { continue; }
                        $u_ges++;
                        $u_gesendet = gardena_udp_zeile($u_typ, $u_name, $u_a, $u_v['value']);
                        $u_muster = gardena_udp_zeile($u_typ, $u_name, $u_a);
                        $u_suchteil = substr($u_muster, 0, strrpos($u_muster, ':') + 1);
                        if (strpos($u_gesendet, $u_suchteil) !== 0) {
                            $u_fehl[] = $u_name . '.' . $u_a;
                        }
                    }
                }
            }
        }
    }
    if ($u_ges === 0) {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_UDPNAME'), gardena_t('TEST.A_UDPNAME_LEER'));
    } else {
        $z[] = gardena_pruefzeile($u_fehl ? -1 : 1, gardena_t('TEST.F_UDPNAME'),
            $u_fehl ? sprintf(gardena_t('TEST.A_UDPNAME_FEHL'), count($u_fehl), $u_ges,
                              implode(', ', array_slice($u_fehl, 0, 5)))
                    : sprintf(gardena_t('TEST.A_UDPNAME_OK'), $u_ges));
    }

    /* ---- Kennt der Endpunkt jeden Befehl, den die Vorlage erzeugt? ----
     * Gemessen an der ERZEUGTEN Vorlage der Virtuellen Ausgaenge, nicht an
     * der Tabelle daneben. Bis 1.2.5 pruefte der Endpunkt type und cmd gegen
     * zwei getrennte flache Listen und nie gegeneinander.
     */
    if (!is_file($cachedatei)) {
        // Die Zeile darf nicht VERSCHWINDEN, nur weil ihre Menge leer ist -
        // eine fehlende Zeile sieht aus wie eine bestandene.
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_BEFEHLE'),
                                  gardena_t('TEST.A_BEFEHLE_KEIN_ABBILD'));
    } else {
        list(, $b_xml) = gardena_vorlage_vo($cachedatei, $cfg['TOKEN'], $ordner);
        $b_erlaubt = gardena_befehle();
        $b_treffer = array();
        /* Im XML steht '&amp;', nicht '&' - die Adresse laeuft durch
         * htmlspecialchars(). Beim ersten Lauf dieser Zeile traf das Muster
         * deshalb NICHTS und meldete "kein Geraet zum Schalten erkannt": eine
         * gruene Zeile, die nichts gemessen hatte. Deshalb steht unten auch
         * die Zahl der gefundenen Stellen im Text - eine Null faellt dann auf. */
        preg_match_all('/type=([A-Z_]+)(?:&amp;|&)cmd=([A-Z_]+)/', $b_xml, $b_m, PREG_SET_ORDER);
        foreach ($b_m as $b_t) {
            if (!isset($b_erlaubt[$b_t[1]]) || !in_array($b_t[2], $b_erlaubt[$b_t[1]], true)) {
                $b_treffer[] = $b_t[1] . '/' . $b_t[2];
            }
        }
        if (!$b_m) {
            $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_BEFEHLE'), gardena_t('TEST.A_BEFEHLE_LEER'));
        } else {
            $z[] = gardena_pruefzeile($b_treffer ? -1 : 1, gardena_t('TEST.F_BEFEHLE'),
                $b_treffer ? sprintf(gardena_t('TEST.A_BEFEHLE_FEHL'),
                                     implode(', ', array_unique($b_treffer)))
                           : sprintf(gardena_t('TEST.A_BEFEHLE_OK'), count($b_m)));
        }
    }

    /* ---- Schnittstelle fuer die Bewaesserung (1.2.13, Gardena-1; ab Werk aus) ----
     * Gardena ist hier der Anbieter: die Zeile sagt, ob die Schnittstelle an
     * ist, ob sie ein Token hat, wie viele Ventile im Abbild stehen und wann
     * sie zuletzt angemeldet gerufen wurde (Merker ohne Token). */
    if ((string) $cfg['VENTIL_SCHNITTSTELLE'] !== '1') {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_VENTIL'), gardena_t('TEST.A_VENTIL_AUS'));
    } elseif ((string) $cfg['VENTIL_TOKEN'] === '') {
        $z[] = gardena_pruefzeile(-1, gardena_t('TEST.F_VENTIL'), gardena_t('TEST.A_VENTIL_KEIN_TOKEN'));
    } elseif (gardena_ventil_max_min($cfg) < 1) {
        $z[] = gardena_pruefzeile(-1, gardena_t('TEST.F_VENTIL'), gardena_t('TEST.A_VENTIL_MAX_KAPUTT'));
    } else {
        $v_zahl = gardena_ventile_zahl($cache);
        $v_l = gardena_ventil_letzter_lesen();
        $v_text = ($v_l === null) ? gardena_t('TEST.A_VENTIL_NIE')
            : sprintf(gardena_t('TEST.A_VENTIL_LETZTER'), gardena_alter_text(max(0, time() - $v_l['t'])),
                      $v_l['befehl'], $v_l['code']);
        if ($v_zahl < 1) {
            $z[] = gardena_pruefzeile(empty($cache) ? 0 : -1, gardena_t('TEST.F_VENTIL'),
                gardena_t('TEST.A_VENTIL_KEINE') . ' ' . $v_text);
        } else {
            $z[] = gardena_pruefzeile(1, gardena_t('TEST.F_VENTIL'),
                sprintf(gardena_t('TEST.A_VENTIL_AN'), $v_zahl, gardena_ventil_max_min($cfg)) . ' ' . $v_text);
        }
    }

    /* ---- Sprachausgabe (1.2.15, Nr. 36 b) ---- */
    foreach (gardena_ansage_pruefzeilen($cfg, $netz) as $ga_z) { $z[] = $ga_z; }

    list($sb_ok, $sb_satz) = schaubild_pruefzeile(gardena_schaubild_linie());
    $z[] = gardena_pruefzeile($sb_ok ? 1 : -1, gardena_t('SCHAUBILD.PRUEFUNG'), $sb_satz);

    /* ---- Ist jede benutzte CSS-Klasse auch definiert? ----
     * Die Klasse sm-warnung stand seit jeher im HTML und in keiner Regel des
     * Stilblocks - der Warnhinweis an der Sicherungsdatei war dadurch
     * gewoehnlicher Fliesstext. Kein Werkzeug der Pruefkette sah es, weil
     * ein Tippfehler in einem Selektor keine Fehlermeldung erzeugt, sondern
     * gar nichts. Diese Zeile liest ALLE Dateien der Oberflaeche.
     */
    $c_quelle = '';
    // array_unique: __FILE__ und __DIR__/index.php sind heute dieselbe
    // Datei. Sobald die Oberflaeche auf mehrere Dateien waechst (der
    // Normalfall, sobald die Selbstpruefung eine eigene bekommt), zaehlt
    // diese Zeile ohne Aenderung mit - eine Zahl, die nur die halbe
    // Grundmenge kennt, ist ein Nachweis, der nicht gilt.
    // realpath (1.2.11): unter Windows unterscheiden sich die beiden Namen im
    // Trennzeichen, und die Datei wurde zweimal gezaehlt (Formularzeile: 20 statt 10).
    foreach (array_unique(array_filter(array(realpath(__FILE__), realpath(__DIR__ . '/index.php')))) as $c_datei) {
        if (is_file($c_datei)) { $c_quelle .= (string) @file_get_contents($c_datei); }
    }
    $c_def = array();
    if (preg_match_all('#<style[^>]*>(.*?)</style>#s', $c_quelle, $c_s)) {
        preg_match_all('/\.(sm-[A-Za-z0-9_-]+)/', implode('', $c_s[1]), $c_d);
        $c_def = array_unique($c_d[1]);
    }
    $c_benutzt = array();
    if (preg_match_all('/class\s*=\s*"([^"]*)"/', $c_quelle, $c_b)) {
        foreach ($c_b[1] as $c_wert) {
            // PHP-Bloecke im Attributwert ausblenden: was dort steht, ist
            // zusammengesetzt und von hier aus nicht messbar.
            foreach (explode(' ', preg_replace('/<\?.*?\?>/s', ' ', $c_wert)) as $c_k) {
                if (strpos($c_k, 'sm-') === 0) { $c_benutzt[$c_k] = true; }
            }
        }
    }
    $c_fehlt = array_diff(array_keys($c_benutzt), $c_def);
    if (!$c_def || !$c_benutzt) {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_CSS'), gardena_t('TEST.A_CSS_LEER'));
    } else {
        $z[] = gardena_pruefzeile($c_fehlt ? -1 : 1, gardena_t('TEST.F_CSS'),
            $c_fehlt ? sprintf(gardena_t('TEST.A_CSS_FEHL'), implode(', ', $c_fehlt))
                     : sprintf(gardena_t('TEST.A_CSS_OK'), count($c_benutzt), count($c_def)));
    }

    /* ---- Tragen alle Formulare das Merkmal? (1.2.11, O5; Regeln/04) ----
     * Gezaehlt in derselben Quelle wie die CSS-Zeile: je Formularblock, ob
     * das versteckte Merkmalsfeld darin steht. Ein Formular vergisst man. */
    $f_zahl = 0;
    $f_ohne = 0;
    if (preg_match_all('#<form\s[^>]*>(.*?)</form>#s', $c_quelle, $f_m)) {
        foreach ($f_m[1] as $f_rumpf) {
            $f_zahl++;
            if (preg_match('/name="formtoken"/', $f_rumpf) !== 1) { $f_ohne++; }
        }
    }
    if ($f_zahl === 0) {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_FORMMERKMAL'), gardena_t('TEST.A_FORMMERKMAL_LEER'));
    } else {
        $z[] = gardena_pruefzeile($f_ohne ? -1 : 1, gardena_t('TEST.F_FORMMERKMAL'),
            sprintf(gardena_t($f_ohne ? 'TEST.A_FORMMERKMAL_FEHL' : 'TEST.A_FORMMERKMAL_OK'),
                    $f_zahl - $f_ohne, $f_zahl));
    }

    /* ---- Passen Reiterleiste, Bereiche und Positivliste zusammen? (O5) ----
     * Die Leiste ist ausgeschrieben (Regeln/04) und kann deshalb
     * auseinanderlaufen; gezaehlt wird in der eigenen Datei. */
    $r_leiste = preg_match_all('/data-pane="(tab-[a-z]+)"/', $c_quelle, $r_m1) ? array_unique($r_m1[1]) : array();
    $r_bereich = preg_match_all('/ id="(tab-[a-z]+)"/', $c_quelle, $r_m2) ? array_unique($r_m2[1]) : array();
    $r_liste = array();
    if (preg_match('/\$g_muster = \'\/\^tab-\(([a-z|]+)\)/', $c_quelle, $r_m3)) {
        foreach (explode('|', $r_m3[1]) as $r_n) { $r_liste[] = 'tab-' . $r_n; }
    }
    sort($r_leiste);
    sort($r_bereich);
    sort($r_liste);
    if (!$r_leiste || !$r_bereich || !$r_liste) {
        $z[] = gardena_pruefzeile(-1, gardena_t('TEST.F_REITER'), gardena_t('TEST.A_REITER_LEER'));
    } elseif ($r_leiste === $r_bereich && $r_bereich === $r_liste) {
        $z[] = gardena_pruefzeile(1, gardena_t('TEST.F_REITER'), sprintf(gardena_t('TEST.A_REITER_OK'), count($r_liste)));
    } else {
        $z[] = gardena_pruefzeile(-1, gardena_t('TEST.F_REITER'), sprintf(gardena_t('TEST.A_REITER_FEHL'),
            implode(', ', $r_leiste), implode(', ', $r_bereich), implode(', ', $r_liste)));
    }

    /* ---- Ist die Konfiguration heil? Jeder Zustand bekommt seinen Satz. ---- */
    $h_z = gardena_cfg_heilen() === 'geheilt' ? 'geheilt' : gardena_cfg_zustand($cfgdatei);
    $z[] = gardena_pruefzeile($h_z === 'unlesbar' || $h_z === 'geheilt' ? -1 : ($h_z === 'neu' ? 0 : 1),
        gardena_t('TEST.F_CFG_HEIL'),
        gardena_t('TEST.A_CFG_' . strtoupper($h_z)));

    /* ---- Konfiguration vollstaendig? Zwei Zahlen, im Fehlerfall die Namen. ---- */
    $k_soll = array_keys(gardena_vorgaben());
    $k_da = gardena_cfg_eigene_schluessel($cfgdatei);
    $k_fehlt = array_diff($k_soll, $k_da);
    if (!$k_da) {
        $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_VOLLST'), gardena_t('TEST.A_VOLLST_LEER'));
    } else {
        $z[] = gardena_pruefzeile($k_fehlt ? -1 : 1, gardena_t('TEST.F_VOLLST'),
            $k_fehlt ? sprintf(gardena_t('TEST.A_VOLLST_FEHL'),
                               count($k_soll) - count($k_fehlt), count($k_soll),
                               implode(', ', $k_fehlt))
                     : sprintf(gardena_t('TEST.A_VOLLST_OK'), count($k_soll), count($k_soll)));
        /* 1.2.30 (Regeln/05 "Die Konfigurationslage nennt fehlende und fremde Schluessel; Fremdes bleibt stehen"):
         * eine Einstellung, die diese Fassung nicht kennt, wird mit Namen genannt, nie mit Wert - als Hinweis, denn
         * sie stoert nichts und bleibt beim Vervollstaendigen stehen (beim Zurueckspielen faellt sie weg). */
        $k_fremd = gardena_cfg_fremde_schluessel($cfgdatei);
        if ($k_fremd) {
            $z[] = gardena_pruefzeile(0, gardena_t('TEST.F_FREMD'),
                sprintf(gardena_t('TEST.A_FREMD'), implode(', ', $k_fremd)));
        }
    }

    /* ---- 1.2.30: Vervollstaendigen an einer Probedatei (Entscheidung des Hausherrn 15.11.2026) ---- */
    list($v_stand, $v_text) = gardena_vervollstaendigen_probe();
    $z[] = gardena_pruefzeile($v_stand, gardena_t('TEST.F_VPROBE'), $v_text);

    /* Gemeinsames Uhrmodul (Frage 95): Systemuhr gegen die Kopfzeile Date der Cloud - nur melden (Stand 0 = Hinweis). */
    list($uhr_s, $uhr_t) = uhr_pruefzeile(array('ordner' => defined('LBPDATADIR') ? (string) LBPDATADIR : '',
        'dienst' => 'Gardena', 't' => 'gardena_t'));
    $uhr_z = gardena_pruefzeile($uhr_s === 1 ? 1 : 0, uhr_frage(array('t' => 'gardena_t')), $uhr_t);
    $uhr_z['uhr'] = $uhr_s;
    $z[] = $uhr_z;

    $gut = 0;
    $kreuze = 0;
    foreach ($z as $zeile) {
        if ($zeile['stand'] === 1) { $gut++; }
        if ($zeile['stand'] === -1) { $kreuze++; }
    }
    return array('zeilen' => $z, 'gut' => $gut, 'gesamt' => count($z), 'kreuze' => $kreuze);
}

/* ==================================================================
 * Reiter
 *
 * Wer einen Reiter hinzufuegt, muss DREI Stellen mitziehen: die
 * Reiterleiste, den Bereich (sm-seite mit gleicher id) und diese
 * Positivliste. Fehlt der Name hier, springt die Seite nach jedem Absenden
 * zurueck auf Einstellungen.
 * ================================================================== */
$g_muster = '/^tab-(settings|schaubild|mqtt|devices|loxone|test|log)\z/';
$g_tab = preg_match($g_muster, (string) (isset($_POST['activetab']) ? $_POST['activetab'] : ''))
    ? (string) $_POST['activetab'] : 'tab-settings';
// Die Reiter sind echte Verweise. Wer sie anklickt oder ein Lesezeichen
// darauf setzt, landet ueber ?form= im richtigen Bereich - auch dann, wenn
// im Browser kein JavaScript laeuft.
if (isset($_GET['form'])) {
    $g_wunsch = 'tab-' . preg_replace('/[^a-z]/', '', (string) $_GET['form']);
    if (preg_match($g_muster, $g_wunsch)) { $g_tab = $g_wunsch; }
}
function gaktiv($id) { global $g_tab; return $g_tab === $id ? ' sm-active' : ''; }

/* gardena_lz_vorlage() und gardena_kurz() stehen seit 1.2.19 (Welle Bild 20, E10) in
 * bin/functions.inc.php - aufrufbar ohne diese Seite, Verhalten gleich. gardena_vorlage() (VI_gardena.xml)
 * ist seit 1.2.21 (Gruppe 5 / MQTT, E9) entfallen. */

/* ==================================================================
 * Verarbeitung
 * ================================================================== */
$gsaved = false;
$gtest = '';
$ghinweis = '';      // 1.2.15: gelber Hinweis (Testansage ohne Ausgabe)
$gtokenmsg = '';
$gfehler = array();

/* ==================================================================
 * Eingaben nach einer Beanstandung (1.2.13, X-2; Regeln/04)
 *
 * Seit der Umleitung nach jedem POST (1.2.11) verlor ein abgewiesenes
 * Formular die Eingaben: der GET danach zeigte die gespeicherten Werte. Jetzt
 * reisen die eingetippten Werte mit der Einmalmeldung - nur fuer das EINE
 * beanstandete Formular, nur dessen Felder, nie ein Geheimnis (das Secret und
 * die Tokens bleiben draussen). Das beanstandete Feld traegt sm-beanstandet
 * und aria-invalid. Nach einem erfolgreichen Speichern zeigt der GET die
 * gespeicherten Werte.
 * ================================================================== */
$geingaben = array();
$geingaben_form = '';
$gmarkiert = array();
$gneu_form = '';
$gneu_mark = array();
$groh = '';

/** Wert fuer ein Feld: nach einer Beanstandung die Eingabe, sonst der gespeicherte. */
function gfeld($form, $feld, $gespeichert)
{
    global $geingaben, $geingaben_form;
    if ($geingaben_form === $form && isset($geingaben[$feld]) && is_string($geingaben[$feld])) {
        return $geingaben[$feld];
    }
    return (string) $gespeichert;
}

/** Markierung eines beanstandeten Feldes, sonst leer. */
function gmark($form, $feld)
{
    global $gmarkiert, $geingaben_form;
    return ($geingaben_form === $form && in_array($feld, $gmarkiert, true))
        ? ' class="sm-beanstandet" aria-invalid="true"' : '';
}

/** Die Felder eines Formulars, wie sie getippt wurden - ohne Geheimnisse. */
function gardena_eingaben_sammeln($form)
{
    $felder = array(
        'save' => array('enabled', 'client_id', 'udp_enabled', 'miniserver', 'udpport', 'intervall',
                        'messer_intervall', 'secret_loeschen'),
        'mqtt' => array('mqtt_enabled', 'mqtt_topic', 'befehle_mqtt_ein', 'befehle_mqtt_steuern'),
        'ventil' => array('ventil_schnittstelle', 'ventil_max_min'),
    );
    if (function_exists('ansage_x2_felder')) {
        // Nr. 36 b: nie die Sprechtoken (ansage_x2_felder()).
        $felder['ansage'] = array_merge(ansage_x2_felder(gardena_ansage_opt()), array_keys(gardena_ansage_anlaesse()), ansage_regeln_x2_felder(), array('ansage_tafel_ein', 'ansage_tafel_namen', 'ansage_homepod_ein', 'ansage_homepod_geraet'));     // 1.2.23: Regeln; 1.2.26: Tafel und HomePod dazu
    }
    if (!isset($felder[$form])) { return array(); }
    $aus = array();
    foreach ($felder[$form] as $f) {
        if (isset($_POST[$f]) && is_string($_POST[$f])) { $aus[$f] = substr($_POST[$f], 0, 512); }
    }
    if ($form === 'ansage' && ga_mit_zielen()) {
        /* Welle Mehrfach-Ziele (1.2.22): die Tabelle kommt als name[N] (N = 2..6) und reist flach als name.N; ein
         * fehlender Haken bleibt aus. */
        foreach (array('tts_ziel_art', 'tts_ziel_wo', 'tts_ziel_laut', 'tts_ziel_sprache', 'tts_ziel_ein',
                       'tts_ziel_loeschen') as $f) {
            if (!isset($_POST[$f]) || !is_array($_POST[$f])) { continue; }
            foreach ($_POST[$f] as $i => $v) {
                if (is_string($v) && preg_match('/^[2-6]\z/', (string) $i)) { $aus[$f . '.' . $i] = substr($v, 0, 512); }
            }
        }
    }
    if ($form === 'save') {
        $l = array();
        if (isset($_POST['ausgenommen']) && is_array($_POST['ausgenommen'])) {
            foreach ($_POST['ausgenommen'] as $v) {
                if (is_string($v)) { $l[] = substr($v, 0, 512); }
            }
        }
        $aus['ausgenommen'] = $l;
    }
    return $aus;
}

/** Die Auswahl des Abrufabstands in Minuten (1.2.13, b1). */
function gardena_takt_auswahl() { return array('5', '10', '15', '30', '60'); }

$gpost = ($_SERVER['REQUEST_METHOD'] === 'POST');

/* Vor jedem Lesen und Schreiben der Einstellungen. */
$gheil = gardena_cfg_heilen($gconfigfile);
$gheil_satz = $gheil === '' ? '' : gardena_t($gheil === 'geheilt' ? 'EINST.ZWEIT_GEHEILT' : 'EINST.ZWEIT_FEHLER');

/* ==================================================================
 * Umleitung nach jedem POST, Ergebnis als Einmalmeldung (1.2.11, O1;
 * Regeln/04 "Jeder POST-Handler endet mit einer Umleitung").
 *
 * Bis 1.2.10 antwortete jeder POST mit der gerenderten Seite: F5 auf
 * "Speichern" speicherte ein zweites Mal (samt Verbindungstest gegen das
 * Husqvarna-Kontingent), F5 auf "Protokoll leeren" leerte erneut, und F5
 * nach "Neues Token erzeugen" brachte den Verdachtssatz "von ausserhalb"
 * (in de/en unter PHP 7.4 und 8.5 gemessen, oberflaeche Befunde B1/B2).
 *
 * Die Meldung liegt in data/plugins/<ordner>/einmalmeldung.json (0600, keine
 * Zugangsdaten), wird NUR beim GET gelesen und dabei geloescht; aelter als
 * 120 s gilt sie nicht (Regeln/04, Nachtrag Raumklima 0.11.8). Die Downloads
 * (Vorlagen, Sicherung) antworten weiter unmittelbar.
 * ================================================================== */
function gardena_meldung_datei()
{
    global $lbpdatadir;
    $d = (string) $lbpdatadir;
    return ($d === '' || gardena_lage() === '') ? '' : rtrim($d, '/') . '/einmalmeldung.json';
}

function gardena_meldung_schreiben($m)
{
    $f = gardena_meldung_datei();
    if ($f === '') { return false; }
    $m['zeit'] = time();
    return gardena_json_write($f, $m, 0600);
}

function gardena_meldung_lesen()
{
    $f = gardena_meldung_datei();
    if ($f === '' || !is_file($f)) { return null; }
    $m = json_decode((string) @file_get_contents($f), true);
    @unlink($f);
    if (!is_array($m) || !isset($m['zeit']) || (time() - (int) $m['zeit']) > 120
        || (int) $m['zeit'] > time() + 5) {
        return null;
    }
    return $m;
}

/* Schaubild (schaubild.php, schaubild_linie.php), vor der Einmalmeldung. */
$g_sb = require __DIR__ . '/schaubild_linie.php';
$g_sb_felder = function ($merkmal) {
    return '<input data-role="none" type="hidden" name="formtoken" value="' . gardena_e($merkmal) . '"><input data-role="none" type="hidden" name="activetab" value="tab-schaubild">';
};
if (!$gpost) { schaubild_abruf($g_sb, $g_sb_felder(gardena_formtoken(gardena_cfg_read($gconfigfile)))); }

if (!$gpost) {
    $gm = gardena_meldung_lesen();
    if (is_array($gm)) {
        if (isset($gm['saved']) && (is_string($gm['saved']) || $gm['saved'] === true)) { $gsaved = $gm['saved']; }
        if (isset($gm['fehler']) && is_array($gm['fehler'])) {
            foreach ($gm['fehler'] as $gmf) { if (is_string($gmf)) { $gfehler[] = $gmf; } }
        }
        if (isset($gm['tokenmsg']) && is_string($gm['tokenmsg'])) { $gtokenmsg = $gm['tokenmsg']; }
        if (isset($gm['test']) && is_string($gm['test'])) { $gtest = $gm['test']; }
        if (isset($gm['hinweis']) && is_string($gm['hinweis'])) { $ghinweis = $gm['hinweis']; }
        if (isset($gm['eingaben']['form'], $gm['eingaben']['felder']) && is_string($gm['eingaben']['form'])
            && is_array($gm['eingaben']['felder'])) {
            $geingaben_form = $gm['eingaben']['form'];
            $geingaben = $gm['eingaben']['felder'];
            $gmarkiert = (isset($gm['eingaben']['markiert']) && is_array($gm['eingaben']['markiert']))
                ? $gm['eingaben']['markiert'] : array();
        }
        if (isset($gm['roh']) && is_string($gm['roh'])) { $groh = $gm['roh']; }
    }
    unset($gm, $gmf);
}

/* Einmal zentral pruefen, bevor irgendein Handler laeuft. Faellt die
 * Pruefung durch, wird $gpost zurueckgenommen: dann greift KEIN Handler,
 * es wird nichts geschrieben und nichts erzeugt. Gemeldet wird es
 * trotzdem - ein Formular, das wortlos nichts tut, schickt den Anwender
 * auf die Suche nach einem Fehler, den es nicht gibt. */
/*
 * Der eine Fall, der KEIN fremder Absender ist.
 *
 * Ueberschreitet eine hochgeladene Datei post_max_size, liefert PHP ein
 * LEERES $_POST - auch ohne formtoken. Bis 1.2.5 bekam der Anwender dann die
 * Warnung "Kommt die Meldung wiederholt, wurde die Seite von ausserhalb
 * aufgerufen", also einen Angriffsverdacht, wo nur die Datei zu gross war.
 * Die eigens dafuer vorhandene Meldung stand hinter dem Wachposten und war
 * unerreichbar.
 */
$gzuviel = (isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 0
            && !$_POST && !$_FILES);
if ($gzuviel) {
    $gfehler[] = gardena_t('EINST.SICH_ZU_GROSS');
    $gpost = false;
} elseif ($gpost && gardena_cfg_zustand($gconfigfile) === 'unlesbar') {
    /* Eigener Satz statt Verdacht auf einen fremden Absender (1.2.11, O4).
     * Das Zurueckspielen einer Sicherung bleibt erlaubt - es ist der Heilweg -,
     * alles andere wartet, bis die Datei wieder lesbar ist. */
    if (!(isset($_POST['gardena_zurueck']) && gardena_formtoken_notfall_ok())) {
        $gfehler[] = gardena_t('ALLG.CFG_UNLESBAR_POST');
        $gpost = false;
    }
} elseif ($gpost && !gardena_formtoken_ok(gardena_cfg_read($gconfigfile))) {
    $gfehler[] = gardena_t('ALLG.FORMTOKEN');
    $gpost = false;
}

/*
 * Aus einem ausgepackten Archiv heraus schreibt diese Seite nichts
 * (gardena_lage()): die Pfade des SDK zeigen dort in die Konfiguration der
 * Anlage ohne Ordnernamen. Seit die Bibliothek nach dem Ablageort gesucht
 * wird (oben), laeuft die Seite dort durch; ohne diese Sperre legte schon das
 * erste Oeffnen ein Aktionstoken in config/plugins/ der Anlage an (in WSL
 * gemessen, Pruefung-GardenaSmartSystem-1.2.10, Fall L6 in der Eichung).
 */
$g_lage = gardena_lage();
if ($g_lage === '') {
    $gfehler[] = gardena_t('ALLG.NICHT_INSTALLIERT');
    $gpost = false;
}

// Schaubild
if ($gpost && isset($_POST['action']) && $_POST['action'] === 'schaubild') {
    list($g_sb_ok, $g_sb_satz) = schaubild_absenden($g_sb, $_POST);
    if ($g_sb_ok) { $gsaved = $g_sb_satz; } else { $gfehler[] = $g_sb_satz; }
    $g_tab = 'tab-schaubild';
}

// Protokoll leeren
if ($gpost && isset($_POST['clearlog'])) {
    // Rueckgabe pruefen: scheitert das Schreiben (Rechte, Platz), tat der
    // Knopf bis 1.2.5 wortlos nichts, und der Reiter zeigte dieselben Zeilen
    // weiter. Genau das Muster, das der Wachposten daneben vermeiden will.
    if (@file_put_contents($glogfile,
            '[' . date('Y-m-d H:i:s') . "] INF Protokoll geleert (Oberflaeche)\n") === false) {
        // Roh in die Liste - maskiert wird EINMAL bei der Ausgabe. Bis 1.2.7
        // stand hier gardena_e(), und die Ausgabe maskierte ein zweites Mal.
        $gfehler[] = gardena_t('LOG.LEEREN_FEHLER') . ' ' . $glogfile;
    } else {
        // Ein Text, kein true: bis 1.2.7 meldete der Knopf "Konfiguration
        // gespeichert." - gespeichert wurde nichts (Regeln/04).
        $gsaved = gardena_t('LOG.GELEERT');
    }
    $g_tab = 'tab-log';
}

/**
 * Ein neues Token erzeugen und wegschreiben.
 *
 * gardena_token_new() bricht seit 1.1.0 mit einer Ausnahme ab, wenn das
 * System keinen sicheren Zufall liefert. Abgefangen wird sie HIER - sonst
 * zerlegte sie die Oberflaeche, und genau das war bis 1.0.2 der Fall.
 */
function gtoken_erzeugen($cfgfile, &$meldung)
{
    try {
        $t = gardena_token_new();
    } catch (RuntimeException $e) {
        $meldung = gardena_t('TOKEN.KEIN_ZUFALL');
        return '';
    }
    if (!gardena_cfg_set($cfgfile, 'TOKEN', $t)) {
        $meldung = gardena_t('TOKEN.SCHREIB_FEHLER') . ' ' . $cfgfile;
        return '';
    }
    return $t;
}

/* Messerwechsel quittieren: der aktuelle Betriebsstundenstand wird zur neuen
 * Grundlage. Steht kein Stand im Abbild, wird NICHT auf 0 gesetzt - das waere
 * geraten; stattdessen bleibt alles, wie es ist, und es wird gemeldet. */
if ($gpost && isset($_POST['messer_quittieren'])) {
    $gstd = gardena_betriebsstunden(json_decode((string) @file_get_contents($gcachefile), true));
    if ($gstd === null) {
        $gfehler[] = gardena_t('WARTUNG.KEIN_STAND');
    } elseif (gardena_cfg_set($gconfigfile, 'MESSER_BASIS', (int) $gstd)) {
        // Eigener Text mit dem Stundenstand (1.2.11, O4) - bis 1.2.10 stand
        // hier "Konfiguration gespeichert." (oberflaeche Befund B6).
        $gsaved = sprintf(gardena_t('WARTUNG.QUITTIERT'), (int) $gstd);
        gardena_log('INF', 'Messerwechsel quittiert bei ' . (int) $gstd . ' Betriebsstunden.');
    } else {
        $gfehler[] = sprintf(gardena_t('EINST.SCHREIBFEHLER'), $gconfigfile);
    }
    $g_tab = 'tab-settings';
}

if ($gpost && isset($_POST['newtoken'])) {
    $gtokenmsg = gardena_t('TOKEN.NEU_FEHLER');
    $gneu = gtoken_erzeugen($gconfigfile, $gtokenmsg);
    if ($gneu !== '') { $gtokenmsg = gardena_t('TOKEN.NEU_OK'); }
    $g_tab = 'tab-settings';
}

/* ---------- Schnittstelle fuer die Bewaesserung (1.2.13, Gardena-1) ----------
 *
 * Eigenes Formular mit eigenem Handler: Schalter (ab Werk aus) und
 * Hoechstdauer je Oeffnen. Beim Einschalten ohne Ventil-Token wird eines
 * erzeugt - wie beim Loxone-Token erst, wenn wirklich gespeichert wird. Das
 * Ventil-Token ist ein eigenes Geheimnis und nie gleich dem Loxone-Token.
 */
function gardena_ventil_token_neu($loxone_token)
{
    for ($i = 0; $i < 3; $i++) {
        try {
            $t = gardena_token_new();
        } catch (RuntimeException $e) {
            return '';
        }
        if ($t !== (string) $loxone_token) { return $t; }
    }
    return '';
}

if ($gpost && isset($_POST['ventil_save'])) {
    $gneu_form = 'ventil';
    $g_tab = 'tab-settings';
    $gv_alt = gardena_cfg_read($gconfigfile);
    $gv_neu = array();
    foreach (array('VENTIL_SCHNITTSTELLE' => array('ventil_schnittstelle', 'EINST.VENTIL_SCHALTER'),
                   'VENTIL_MAX_MIN' => array('ventil_max_min', 'EINST.VENTIL_MAX')) as $gk => $gdef) {
        $gw = isset($_POST[$gdef[0]]) ? $_POST[$gdef[0]] : '';
        $gw = is_string($gw) ? trim($gw) : null;
        $ggrund = !gardena_wert_taugt($gw) ? gardena_t('EINST.PRUEF_FORM') : gardena_wert_pruefen($gk, (string) $gw);
        if ($ggrund !== '') {
            $gfehler[] = gardena_t($gdef[1]) . ': ' . $ggrund;
            $gneu_mark[] = $gdef[0];
        } else {
            $gv_neu[$gk] = (string) $gw;
        }
    }
    if (!$gfehler) {
        $gv_tok_neu = false;
        if ($gv_neu['VENTIL_SCHNITTSTELLE'] === '1' && (string) $gv_alt['VENTIL_TOKEN'] === '') {
            $gv_t = gardena_ventil_token_neu($gv_alt['TOKEN']);
            if ($gv_t === '') {
                $gfehler[] = gardena_t('TOKEN.KEIN_ZUFALL');
            } else {
                $gv_neu['VENTIL_TOKEN'] = $gv_t;
                $gv_tok_neu = true;
            }
        }
        if (!$gfehler) {
            if (gardena_cfg_write($gconfigfile, $gv_neu)) {
                $gsaved = gardena_t('EINST.VENTIL_GESPEICHERT')
                    . ($gv_tok_neu ? ' ' . gardena_t('EINST.VENTIL_TOKEN_ERZEUGT') : '');
                gardena_log('INF', 'Schnittstelle fuer die Bewaesserung gespeichert: '
                    . ($gv_neu['VENTIL_SCHNITTSTELLE'] === '1' ? 'an' : 'aus') . ', Hoechstdauer '
                    . $gv_neu['VENTIL_MAX_MIN'] . ' min' . ($gv_tok_neu ? ', Ventil-Token erzeugt' : '') . '.');
            } else {
                $gfehler[] = sprintf(gardena_t('EINST.SCHREIBFEHLER'), $gconfigfile);
            }
        }
    }
}

/* ---------- Sprachausgabe (1.2.15, Nr. 36 b; ab Werk aus) ----------
 *
 * Eigenes Formular mit eigenem Handler. Jede Beanstandung verhindert das
 * Speichern (Nr. 16); kein Sprechtoken steht in einer Meldung, ein leeres
 * Tokenfeld heisst "behalten", der Haken loescht, beides zugleich ist ein
 * Widerspruch (ansage_formular_lesen()).
 */
if ($gpost && isset($_POST['ansage_save']) && !isset($_POST['meld_test'])) {     // 1.2.37: der Knopf Testmeldung (im selben Formular) speichert nicht
    $gneu_form = 'ansage';
    $g_tab = 'tab-settings';
    if (!function_exists('ansage_formular_lesen')) {
        $gfehler[] = gardena_t('EINST.ANSAGE_FEHLT');
    } else {
        $ga_mangel = array();
        $ga_bean = array();
        $ga_thl = array();     // Welle Mehrfach-Ziele (1.2.22): Hinweise des Moduls, nach dem Speichern als Hinweis
        $ga_thinw = array();     // Welle Mehrfach-Ziele (Sprachmodul 1.2.1): Hinweise des Moduls, die das Speichern nicht verhindern
        $ga_tts = ansage_formular_lesen($_POST, gardena_tts(), $ga_mangel, $ga_bean,
                                        gardena_ansage_opt() + array('ziele' => ga_mit_zielen(), 'token_vor_ort' => true, 'aus_gewinnt' => true), ga_ansage_k(), $ga_thinw);
        list($ga_rneu) = ansage_regeln_formular($_POST, gardena_ansage_regeln(gardena_ansage_conf()), array(), $ga_mangel, $ga_bean, ga_ansage_k());     // 1.2.23: Wann gesprochen wird (Stamm)
        // 1.2.37: der Block 'Meldungen an SignalBot' (eine Beanstandung haelt das Speichern an, wie die Ansage)
        $ga_meld = function_exists('meld_formular_lesen') ? meld_formular_lesen($_POST, gardena_ansage_conf()['meldung'], gardena_meld_anlaesse(), $ga_mangel, $ga_bean, gardena_meld_k(), gardena_meld_haken_vorgabe()) : null;
        foreach ($ga_mangel as $ga_m) { $gfehler[] = gardena_t('EINST.H_ANSAGE_KURZ') . ': ' . $ga_m['text']; }
        foreach ($ga_bean as $ga_b) { $gneu_mark[] = ga_ziele_x2_name($ga_b); }     // 1.2.22: name[N] -> name.N
        $ga_neu = array();
        foreach (gardena_ansage_anlaesse() as $ga_feld => $ga_schl) {
            // Nr. 19: ein Haken traegt 1 oder fehlt.
            $ga_w = isset($_POST[$ga_feld]) ? $_POST[$ga_feld] : '0';
            if ($ga_w !== '0' && $ga_w !== '1') {
                $gfehler[] = gardena_t('EINST.ANSAGE_' . strtoupper(substr($ga_feld, 7))) . ': ' . gardena_t('EINST.PRUEF_HAKEN');
                $gneu_mark[] = $ga_feld;
            } else {
                $ga_neu[$ga_schl] = $ga_w;
            }
        }
        if (!$gfehler) {
            $ga_neu['TTS'] = gardena_tts_kodieren($ga_tts);
            $ga_neu['ANSAGE_REGELN'] = gardena_tts_kodieren($ga_rneu);     // 1.2.23
            if (is_array($ga_meld)) { $ga_neu['MELDUNG'] = gardena_tts_kodieren($ga_meld); }     // 1.2.37
            // 1.2.26: ein eingetipptes oder geloeschtes Sprechtoken ist nicht mehr vom Nachbarn; bis 1.2.25 ueberschrieb es der naechste Abgleich.
            $ga_alt_conf = gardena_ansage_conf();
            $ga_neu['ANSAGE_HERKUNFT'] = gardena_herkunft_kodieren(ansage_token_herkunft_formular($_POST, $ga_alt_conf['ansage_token_herkunft']));     // 1.2.30: leer = {}, nicht "]"
            if (gardena_cfg_write($gconfigfile, $ga_neu)) {
                $gsaved = gardena_t('EINST.ANSAGE_GESPEICHERT');
                foreach ($ga_thinw as $ga_th) { $ga_thl[] = $ga_th['text']; }     // Welle Mehrfach-Ziele: erst nach dem Speichern
                if ($ga_thl) { $ghinweis = implode(' ', $ga_thl); }
                gardena_log('INF', 'Sprachausgabe gespeichert (Oberflaeche): Ausgabeart ' . $ga_tts['mode']
                    . ', Anlaesse beendet=' . $ga_neu['ANSAGE_BEENDET'] . ' stoerung=' . $ga_neu['ANSAGE_STOERUNG']
                    . ' batterie=' . $ga_neu['ANSAGE_BATTERIE'] . '.');
            } else {
                $gfehler[] = sprintf(gardena_t('EINST.SCHREIBFEHLER'), $gconfigfile);
            }
        }
    }
}

/* Testansage (POST, Ergebnis als Einmalmeldung, dann 303). Ins Protokoll nur die
 * Kurzform ohne Text und Token. */
/* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): die Knoepfe "Testansage an Ziel n" schicken ansage_test_ziel=n - es spricht
 * nur dieses Ziel; der bisherige Knopf spricht an alle Ziele gleichzeitig. Eine unbrauchbare Nummer spricht nichts. */
/* 1.2.37: Testmeldung an SignalBot (Knopf unter den Ansage-Regeln). */
if ($gpost && isset($_POST['meld_test'])) {
    list($meld_ok, $meld_satz) = gardena_meld_test();
    if ($meld_ok) { $gsaved = $meld_satz; } else { $gfehler[] = $meld_satz; }
    $g_tab = 'tab-test';
}
if ($gpost && (isset($_POST['ansage_test']) || isset($_POST['ansage_test_ziel']))) {
    $g_tab = 'tab-test';
    if (!function_exists('ansage_testansage')) {
        $gfehler[] = gardena_t('EINST.ANSAGE_FEHLT');
    } else {
        $ga_tk = ga_ansage_k();
        $ga_tnur = (isset($_POST['ansage_test_ziel']) && ga_mit_zielen()) ? ansage_test_ziel($_POST) : 0;
        if (isset($_POST['ansage_test_ziel']) && $ga_tnur === 0) {
            $ga_tr = array('stand' => 0, 'kennung' => 'ZIEL_UNBEKANNT|-', 'art' => '-', 'http' => 0, 'zeile' => '', 'zeichen' => 0);
        } elseif ($ga_tnur >= 1) {
            $ga_tr = ansage_testansage(gardena_ansage_vor_ort(), $ga_tk, $ga_tnur);
        } else {
            $ga_tr = ansage_testansage(gardena_ansage_vor_ort(), $ga_tk);
        }
        ga_log('Testansage' . ($ga_tnur >= 1 ? ' an Ziel ' . $ga_tnur : '') . ': ' . ansage_kurz($ga_tr));
        if ($ga_tr['stand'] === 1) {
            $gsaved = gardena_t('TEST.ANSAGE_TEST_OK');
        } elseif ($ga_tr['stand'] === -1) {
            $ghinweis = sprintf(gardena_t('TEST.ANSAGE_TEST_NICHTS'), ansage_kennung_text($ga_tr['kennung'], $ga_tk));
        } else {
            $gfehler[] = sprintf(gardena_t('TEST.ANSAGE_TEST_FEHL'), ansage_kennung_text($ga_tr['kennung'], $ga_tk));
        }
    }
}

if ($gpost && isset($_POST['ventil_token_neu'])) {
    $g_tab = 'tab-settings';
    $gv_alt = gardena_cfg_read($gconfigfile);
    $gv_t = gardena_ventil_token_neu($gv_alt['TOKEN']);
    if ($gv_t === '') {
        $gfehler[] = gardena_t('TOKEN.KEIN_ZUFALL');
    } elseif (gardena_cfg_write($gconfigfile, array('VENTIL_TOKEN' => $gv_t))) {
        $gsaved = gardena_t('EINST.VENTIL_TOKEN_NEU_OK');
        gardena_log('INF', 'Neues Ventil-Token erzeugt (Oberflaeche) - die Bewaesserung braucht es neu.');
    } else {
        $gfehler[] = sprintf(gardena_t('EINST.SCHREIBFEHLER'), $gconfigfile);
    }
}

/* ---------- Geraeteliste roh anzeigen (1.2.13, Gardena-a1) ----------
 *
 * Fragt die Wolke JETZT (Standortliste und je Standort die Geraete - zwei
 * Abrufe wie ein Lauf) und zeigt die Antwort gekuerzt und ohne Kennungen des
 * Kontos (gardena_roh_aufbereiten()). Damit laesst sich an einer echten
 * Anlage messen, wie die Wolke ein Geraet mit mehreren Ventilen liefert
 * (Entscheidung 10). Hoechstens einmal je Minute, nie waehrend einer
 * Abrufsperre; die Antwort reist mit der Einmalmeldung (0600, 120 s).
 */
if ($gpost && isset($_POST['roh_anzeigen'])) {
    $g_tab = 'tab-test';
    $gr_c = gardena_cfg_read($gconfigfile);
    $gr_geheim = array((string) $gr_c['CLIENT_ID'], (string) $gr_c['CLIENT_SECRET'],
                       (string) $gr_c['TOKEN'], (string) $gr_c['VENTIL_TOKEN']);
    $gr_merker = gardena_log_datei('gardena_roh.merker');
    if ($gr_merker !== '') { clearstatcache(true, $gr_merker); }
    $gr_seit = ($gr_merker !== '' && is_file($gr_merker)) ? time() - (int) filemtime($gr_merker) : -1;
    $gr_sperre = gardena_sperre_bis($lbpconfigdir);
    if ((string) $gr_c['CLIENT_ID'] === '' || (string) $gr_c['CLIENT_SECRET'] === '') {
        $gfehler[] = gardena_t('ROH.KEIN_ZUGANG');
    } elseif ($gr_merker === '') {
        $gfehler[] = gardena_t('ROH.KEIN_MERKER');
    } elseif ($gr_sperre > 0) {
        $gfehler[] = sprintf(gardena_t('ROH.SPERRE'), date('H:i', $gr_sperre));
    } elseif ($gr_seit >= 0 && $gr_seit < 60) {
        $gfehler[] = sprintf(gardena_t('ROH.ZU_FRUEH'), 60 - $gr_seit);
    } else {
        @touch($gr_merker);
        $gr_api = new gardena($gr_c['CLIENT_ID'], $gr_c['CLIENT_SECRET'], $lbpconfigdir);
        $gr_daten = null;
        if ($gr_api->authenticate()) {
            $gr_locs = $gr_api->getLocations();
            if (is_array($gr_locs) && $gr_locs) {
                $gr_daten = array('locations' => $gr_locs, 'standorte' => array());
                foreach (array_slice($gr_locs, 0, 3) as $gr_l) {
                    if (!is_array($gr_l) || empty($gr_l['id'])) { continue; }
                    $gr_r = $gr_api->getLocationRaw((string) $gr_l['id']);
                    if (!is_array($gr_r)) { $gr_daten = null; break; }
                    $gr_daten['standorte'][] = $gr_r;
                }
            }
        }
        if ($gr_daten === null) {
            if ($gr_api->last_http === 429) { gardena_kontingent_vermerken($lbpconfigdir, $gr_api->retry_after); }
            $gr_fehl = (string) $gr_api->last_error;
            foreach ($gr_geheim as $gr_s) {
                if (strlen($gr_s) >= 4) { $gr_fehl = str_replace($gr_s, '***', $gr_fehl); }
            }
            $gfehler[] = gardena_t('ROH.FEHLER') . ' ' . $gr_fehl;
        } else {
            list($groh, $gr_gek, $gr_n) = gardena_roh_aufbereiten($gr_daten, $gr_geheim);
            $gsaved = $gr_gek ? sprintf(gardena_t('ROH.GEKUERZT'), strlen($groh), $gr_n)
                              : sprintf(gardena_t('ROH.OK'), $gr_n);
            gardena_log('INF', 'Geraeteliste roh abgerufen (' . $gr_n . ' Zeichen'
                . ($gr_gek ? ', gekuerzt angezeigt' : '') . ').');
        }
    }
}

/* gardena_vorlage_udp() und gardena_vorlage_vo() stehen seit 1.2.19 (Welle Bild 20, E10) in
 * bin/functions.inc.php - aufrufbar ohne diese Seite. */

/* ==================================================================
 * DIE HANDLER STEHEN VOR lbheader() - DAS IST BAUVORSCHRIFT
 * ==================================================================
 *
 * Stand der Kopf davor, war er beim Aufruf von header() schon
 * geschrieben - "Cannot modify header information", und der Knopf
 * "Einstellungen sichern" lieferte eine Seite mit angehaengtem JSON
 * statt einer Datei.
 *
 * Am PHP-CLI ist das unsichtbar: header() ist dort wirkungslos und
 * headers_sent() immer falsch. Und wer OHNE gueltiges Formularmerkmal
 * misst, wird vom Wachposten abgewiesen, bevor der Handler anlaeuft.
 * Beides hat den Fehler lange verdeckt.
 *
 * Reihenfolge: Bibliothek, Konfiguration, Wachposten, Reiterwahl,
 * ALLE Handler samt Downloads, dann erst lbheader(), dann HTML.
 * ================================================================== */
// ---------- Loxone-Vorlage herunterladen (Hausstandard) ----------
if ($gpost && isset($_POST['vorlage'])) {
    $gc_v = gardena_cfg_read($gconfigfile);
    // Die eigene Adresse steht im Kopf der UDP-Vorlage. Sie ist ein
    // Vorschlag - der Nutzer wird in der Oberflaeche darauf hingewiesen,
    // dass er sie pruefen soll.
    $g_ip = (class_exists('LBSystem', false) && method_exists('LBSystem', 'get_localip'))
        ? (string) LBSystem::get_localip() : '';
    $g_vname = '';
    $g_vinhalt = '';
    if ($_POST['vorlage'] === 'vo') {
        list($g_vname, $g_vinhalt) = gardena_vorlage_vo($gcachefile,
            isset($gc_v['TOKEN']) ? $gc_v['TOKEN'] : '', $gordner);
    } elseif ($_POST['vorlage'] === 'udp') {
        list($g_vname, $g_vinhalt) = gardena_vorlage_udp($gcachefile,
            !empty($gc_v['UDPPORT']) ? (int) $gc_v['UDPPORT'] : 5005, $g_ip,
            gardena_ausgenommen($gc_v));
    } elseif ($_POST['vorlage'] === 'mq') {
        /* Gruppe 5 / MQTT (1.2.21, Entwurf ga 3.3): Vorlage "Gardena MQTT-Befehle" - eigener Virtueller Ausgang an den
         * UDP-Eingang des MQTT-Gateways, je Geraet des Abbilds die Befehle der Befehlsbruecke. */
        $g_mq_host = isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== ''
            ? preg_replace('/[^A-Za-z0-9\.\-]/', '', preg_replace('/:\d+\z/', '', (string) $_SERVER['HTTP_HOST']))
            : (gethostname() ?: 'loxberry');
        $g_mq_port = gardena_mqtt_udpport();
        $g_mq = gardena_befehle_vorlage(is_file($gcachefile) ? json_decode((string) @file_get_contents($gcachefile), true) : null,
            $gc_v, $g_mq_host !== '' ? $g_mq_host : 'loxberry', $g_mq_port > 0 ? $g_mq_port : 11884);
        if (is_array($g_mq)) {
            list($g_vname, $g_vinhalt) = $g_mq;
        } else {
            $gfehler[] = gardena_t('BEFEHL.FEHLER_VORLAGE');
        }
    } else {
        /* Gruppe 5 / MQTT (1.2.21, Entwurf ga E9): die Vorlage der MQTT-Eingaenge (VI_gardena.xml, Virtueller
         * HTTP-Eingang mit http://localhost) gibt es nicht mehr - fuer die Werte steht die Namenstabelle da. */
        $gfehler[] = gardena_t('LOX.VORLAGE_UNBEKANNT');
    }
    if ($g_vname !== '') {
        while (ob_get_level() > 0) { @ob_end_clean(); }
        header('Content-Type: application/x-download');
        header('Content-Disposition: attachment; filename="' . $g_vname . '"');
        echo $g_vinhalt;
        exit;
    }
    $g_tab = 'tab-loxone';
}

// ---------- MQTT speichern (eigener Reiter seit 1.1.6, Hausstandard) ----------
if ($gpost && isset($_POST['mqtt_save'])) {
    /*
     * Abweisen und melden, nicht still zurechtbiegen.
     *
     * Bis 1.2.5 schnitt preg_replace unerlaubte Zeichen wortlos heraus und
     * ein leeres Ergebnis wurde ebenso wortlos zu 'gardena'. Der Anwender
     * tippte "garten/nord #1", bekam "Konfiguration gespeichert." - und trug
     * danach im MQTT-Gateway das Abo ein, das er getippt hatte, nicht das,
     * das gespeichert wurde. Am Miniserver kam nichts an.
     */
    $gneu_form = 'mqtt';
    /* Ein Feld statt einer Zeichenkette ist unbrauchbar, nicht "Array"
     * (1.2.13, Nr. 19): bis 1.2.12 machte (string) daraus das Thema "Array",
     * und das bestand das Muster. */
    $gtopic_feld = isset($_POST['mqtt_topic']) ? $_POST['mqtt_topic'] : '';
    $gtopic_roh = is_string($gtopic_feld) ? trim($gtopic_feld) : '';
    $gtopic_mq = $gtopic_roh;
    if (!is_string($gtopic_feld)) {
        $gfehler[] = gardena_t('EINST.MQTT_TOPIC') . ': ' . gardena_t('EINST.PRUEF_FORM');
        $gneu_mark[] = 'mqtt_topic';
    } elseif ($gtopic_roh === '') {
        $gfehler[] = gardena_t('EINST.MQTT_TOPIC') . ': ' . gardena_t('EINST.MQTT_LEER');
        $gneu_mark[] = 'mqtt_topic';
    } elseif (preg_match('#^[A-Za-z0-9_/\-]{1,120}$#', $gtopic_roh) !== 1) {
        // MQTT_ZEICHEN_FEHL, nicht MQTT_ZEICHEN: dieser Text geht durch
        // gardena_e() in die Beanstandungsliste, und ein Text mit
        // <span class='sm-mono'> stuende dort im Wortlaut auf dem Bildschirm.
        $gfehler[] = gardena_t('EINST.MQTT_TOPIC') . ': ' . gardena_t('EINST.MQTT_ZEICHEN_FEHL');
        $gneu_mark[] = 'mqtt_topic';
    } elseif (hb_bereich($gtopic_roh) !== ''
              && rtrim($gtopic_roh, '/') !== rtrim((string) gardena_config()['MQTT_TOPIC'], '/')) {   // nur NEUE Eingaben: ein schon gespeichertes Praefix sperrt das Speichern
        // des Reiters nicht (Regeln/07; Bauart Einspeisebremse 0.9.25)
        /* 1.2.37 (Entscheidung des Hausherrn 23.11.2026 "Nur gemeinsame Bereiche", Regeln/07): kein Praefix auf einem
         * gemeinsamen Bereich unter haus/ - nur hier und beim Zurueckspielen, nicht in der Pruefung beim Lesen der
         * Konfiguration: ein schon gespeichertes bleibt in Betrieb, der Reiter Test meldet es. */
        $gfehler[] = sprintf(gardena_t('HAUSBEREICH.FEHLER'), $gtopic_roh, hb_bereich($gtopic_roh));
        $gneu_mark[] = 'mqtt_topic';
    }
    /* Nr. 16/19 (1.2.13): ein Wert ausser 0 und 1 wird beanstandet - bis
     * 1.2.12 wurde er still zu 0 (MQTT aus). */
    $gmq_ein = (isset($_POST['mqtt_enabled']) && is_string($_POST['mqtt_enabled'])) ? trim($_POST['mqtt_enabled']) : '';
    if ($gmq_ein !== '0' && $gmq_ein !== '1') {
        $gfehler[] = gardena_t('EINST.MQTT_VERSAND') . ': ' . gardena_t('EINST.PRUEF_NUR01');
        $gneu_mark[] = 'mqtt_enabled';
    }
    /* Gruppe 5 / MQTT (1.2.21, Entwurf ga 3.3): die beiden Haken der Befehlsbruecke (ab Werk aus). Das
     * Formular schickt je Haken ein verstecktes 0 und, angehakt, ein 1 dahinter; etwas anderes als 0 oder 1
     * wird beanstandet wie beim MQTT-Versand. */
    $gneu_bb = array();
    foreach (array('befehle_mqtt_ein' => 'BEFEHLE_MQTT_EIN', 'befehle_mqtt_steuern' => 'BEFEHLE_MQTT_STEUERN') as $gbb_f => $gbb_k) {
        $gbb_w = (isset($_POST[$gbb_f]) && is_string($_POST[$gbb_f])) ? trim($_POST[$gbb_f]) : '0';
        if ($gbb_w !== '0' && $gbb_w !== '1') {
            $gfehler[] = gardena_t($gbb_f === 'befehle_mqtt_ein' ? 'BEFEHL.HAKEN_EIN' : 'BEFEHL.HAKEN_STEUERN') . ': ' . gardena_t('EINST.PRUEF_NUR01');
            $gneu_mark[] = $gbb_f;
        }
        $gneu_bb[$gbb_k] = $gbb_w;
    }
    $gneu_mq = array(
        'MQTT_ENABLED' => $gmq_ein,
        'MQTT_TOPIC' => $gtopic_mq,
    ) + $gneu_bb;
    /*
     * Gespeichert wird NUR ohne Beanstandung.
     *
     * Bis 1.2.7 (eingefuehrt mit 1.2.6) stand der Schreibaufruf ausserhalb
     * dieser Bedingung: "garten/nord #1" oder ein leeres Feld wurden
     * beanstandet - mit dem Satz "Der Eintrag wurde nicht gespeichert." -
     * und im selben Aufruf GESPEICHERT. Darunter stand "Konfiguration
     * gespeichert.". Ein leeres Thema blockierte danach sogar das Sichern
     * der Einstellungen. Regeln/05: der Speicher-Handler speichert nur, wenn
     * die Beanstandungsliste leer ist.
     */
    $galt_mq = gardena_cfg_read($gconfigfile);
    if ($gfehler) {
        gardena_log('INF', 'MQTT-Einstellungen NICHT gespeichert: ' . count($gfehler) . ' Beanstandung(en).');
    } elseif (gardena_cfg_write($gconfigfile, $gneu_mq)) {
        $gsaved = true;
        gardena_log('INF', 'MQTT-Einstellungen gespeichert (Oberflaeche).');
        /* Gruppe 5 / MQTT (1.2.21): das Abo fuer Gateway V1 dem Basisthema nachfuehren (E8) und die
         * Befehlsbruecke sofort schalten - der Waechter (cron.01min) startet nach einem Start hoechstens alle
         * 600 s neu (Stammfassung). */
        $gc_bb = gardena_cfg_read($gconfigfile);
        gardena_abo_datei($gc_bb, true);
        list($gbb_art, $gbb_aus) = gardena_bruecke_schalten();
        if ($gbb_art === 'ein') { $gsaved = gardena_t('ALLG.GESPEICHERT') . ' ' . gardena_t('BEFEHL.M_EIN'); }
        elseif ($gbb_art === 'aus') { $gsaved = gardena_t('ALLG.GESPEICHERT') . ' ' . gardena_t('BEFEHL.M_AUS'); }
        elseif ($gbb_art === 'start_fehl') { $gfehler[] = sprintf(gardena_t('BEFEHL.M_START_FEHL'), $gbb_aus); }
        elseif ($gbb_art === 'stop_fehl') { $gfehler[] = sprintf(gardena_t('BEFEHL.M_STOP_FEHL'), $gbb_aus); }
        /*
         * Neues Basisthema oder MQTT eingeschaltet: die Signatur leeren, damit
         * der naechste Lauf ALLES sendet (1.2.11, M2; Regeln/07, ACTiKamera
         * 1.9.19). Bis 1.2.10 gingen danach nur die sechs Lebenszeichen hinaus -
         * bis zu 30 min stand unter dem neuen Praefix kein Zustand im Broker
         * (in WSL gemessen, mqtt Befund 2, Faelle P und M).
         */
        if ((string) $galt_mq['MQTT_TOPIC'] !== (string) $gneu_mq['MQTT_TOPIC']
            || ((string) $galt_mq['MQTT_ENABLED'] !== '1' && $gneu_mq['MQTT_ENABLED'] === '1')) {
            gardena_status_schreiben($lbpconfigdir, array('signatur' => ''));
            gardena_log('INF', 'MQTT: Basisthema oder Schalter geaendert - der naechste Lauf sendet alle Werte.');
        }
    } else {
        $gfehler[] = sprintf(gardena_t('EINST.SCHREIBFEHLER'), $gconfigfile);
    }
    $g_tab = 'tab-mqtt';
}

if ($gpost && isset($_POST['save'])) {
    $gneu_form = 'save';
    // Fehler werden GESAMMELT und am Stueck gemeldet, nicht beim ersten
    // Stolpern abgebrochen - sonst arbeitet man sich Feld fuer Feld durch.
    $gcid = trim((string) (isset($_POST['client_id']) ? $_POST['client_id'] : ''));
    /*
     * Ein leeres Kennwortfeld loescht NICHTS.
     *
     * Das Secret steht seit 1.2.6 nicht mehr im Seitenquelltext, das Feld
     * kommt also bei jedem Speichern leer zurueck. Leer heisst deshalb
     * "unveraendert lassen"; geloescht wird ueber den Haken daneben. Der
     * Browser fuellt ein type=password ohnehin nicht vor - wer nur den
     * Benutzernamen aendert, verloere sonst die Anmeldung.
     */
    $gsec_roh = trim((string) (isset($_POST['client_secret']) ? $_POST['client_secret'] : ''));
    $gsec_alt = (string) gardena_cfg_read($gconfigfile)['CLIENT_SECRET'];
    /* Nr. 19 (1.2.13): ein Haken traegt 1 oder fehlt; alles andere wurde bis
     * 1.2.12 still als "nicht loeschen" gelesen. */
    if (isset($_POST['secret_loeschen']) && $_POST['secret_loeschen'] !== '1') {
        $gfehler[] = gardena_t('EINST.SECRET_LOESCHEN') . ': ' . gardena_t('EINST.PRUEF_HAKEN');
        $gneu_mark[] = 'secret_loeschen';
    }
    if (isset($_POST['secret_loeschen']) && $_POST['secret_loeschen'] === '1') {
        $gsec = '';
    } elseif ($gsec_roh === '') {
        $gsec = $gsec_alt;
    } else {
        $gsec = $gsec_roh;
    }
    /* Nr. 16/19 (1.2.13): die beiden Auswahlfelder kennen nur 0 und 1. Bis
     * 1.2.12 wurde jeder andere Wert - auch ein fehlender - still zu 0
     * ("Nein" bzw. "Aus") und gespeichert. */
    $genabled = (isset($_POST['enabled']) && is_string($_POST['enabled'])) ? trim($_POST['enabled']) : '';
    if ($genabled !== '0' && $genabled !== '1') {
        $gfehler[] = gardena_t('EINST.PLUGIN_AKTIV') . ': ' . gardena_t('EINST.PRUEF_NUR01');
        $gneu_mark[] = 'enabled';
    }
    $gudp = (isset($_POST['udp_enabled']) && is_string($_POST['udp_enabled'])) ? trim($_POST['udp_enabled']) : '';
    if ($gudp !== '0' && $gudp !== '1') {
        $gfehler[] = gardena_t('EINST.UDP_VERSAND') . ': ' . gardena_t('EINST.PRUEF_NUR01');
        $gneu_mark[] = 'udp_enabled';
    }
    /*
     * Eingaben abweisen statt still verbiegen (1.2.11, O3): das Formular prueft
     * mit derselben Positivliste wie die Sicherung - gardena_wert_taugt() und
     * gardena_wert_pruefen(). Bis 1.2.10 machte (int) aus "7.9" eine 7, aus
     * "5006abc" eine 5006 und aus "1x" eine 1, und ein fuehrendes "[" in Key
     * oder Secret fiel wortlos weg - jeweils mit "Konfiguration gespeichert."
     * (oberflaeche Befund B5). Ein Feld statt einer Zeichenkette gilt als
     * unbrauchbar, nicht als leer.
     */
    $gform = array();
    foreach (array('UDPPORT' => 'udpport', 'INTERVALL' => 'intervall',
                   'MESSER_INTERVALL' => 'messer_intervall', 'MINISERVER' => 'miniserver') as $gk => $gfeld) {
        $gform[$gk] = !isset($_POST[$gfeld]) ? '' : (is_string($_POST[$gfeld]) ? trim($_POST[$gfeld]) : null);
    }
    $gform['CLIENT_ID'] = $gcid;
    $gform['CLIENT_SECRET'] = $gsec_roh;
    $gform_namen = array('UDPPORT' => 'EINST.UDPPORT', 'INTERVALL' => 'EINST.INTERVALL',
        'MESSER_INTERVALL' => 'EINST.MESSER_INTERVALL', 'MINISERVER' => 'EINST.MINISERVER',
        'CLIENT_ID' => 'EINST.CLIENT_ID', 'CLIENT_SECRET' => 'EINST.CLIENT_SECRET');
    // Welches Feld markiert wird (X-2).
    $gform_felder = array('UDPPORT' => 'udpport', 'INTERVALL' => 'intervall', 'MESSER_INTERVALL' => 'messer_intervall',
        'MINISERVER' => 'miniserver', 'CLIENT_ID' => 'client_id', 'CLIENT_SECRET' => 'client_secret');
    foreach ($gform as $gk => $gv) {
        $ggrund = !gardena_wert_taugt($gv) ? gardena_t('EINST.PRUEF_FORM') : gardena_wert_pruefen($gk, (string) $gv);
        if ($ggrund !== '') {
            $gfehler[] = gardena_t($gform_namen[$gk]) . ': ' . $ggrund;
            $gneu_mark[] = $gform_felder[$gk];
        }
    }
    /* b1 (1.2.13): der Abstand ist eine Auswahl 5/10/15/30/60. Ein
     * gespeicherter Wert ausserhalb (etwa 20 aus einer Sicherung) bleibt
     * waehlbar; jeder andere wird beanstandet. Die Sicherung nimmt weiterhin
     * jedes Vielfache von 5 an (gardena_wert_pruefen). */
    $gtakt_alt = trim((string) gardena_cfg_read($gconfigfile)['INTERVALL']);
    if (gardena_wert_taugt($gform['INTERVALL'])
        && gardena_wert_pruefen('INTERVALL', (string) $gform['INTERVALL']) === ''
        && !in_array((string) $gform['INTERVALL'], gardena_takt_auswahl(), true)
        && (string) $gform['INTERVALL'] !== $gtakt_alt) {
        $gfehler[] = gardena_t('EINST.INTERVALL') . ': ' . gardena_t('EINST.PRUEF_TAKT_AUSWAHL');
        $gneu_mark[] = 'intervall';
    }
    $gport = (int) $gform['UDPPORT'];
    $gtakt_neu = (int) $gform['INTERVALL'];
    $gmesser = (int) $gform['MESSER_INTERVALL'];
    if ($genabled === '1' && ($gcid === '' || $gsec === '')) {
        $gfehler[] = gardena_t('EINST.CLIENT_ID') . ' / ' . gardena_t('EINST.CLIENT_SECRET');
        if ($gcid === '') { $gneu_mark[] = 'client_id'; }
        if ($gsec === '') { $gneu_mark[] = 'client_secret'; }
    }
    if (gardena_wert_taugt($gform['MESSER_INTERVALL']) && $gmesser > 100000) {
        $gfehler[] = gardena_t('EINST.MESSER_INTERVALL') . ': 0 - 100000';
        $gneu_mark[] = 'messer_intervall';
    }
    /*
     * Die Miniserver-Nummer gegen die WIRKLICH vorhandenen halten.
     *
     * Bis 1.2.5 wurde sie nur mit max(1, (int) ...) nach unten gekappt:
     * "99" wurde als 99 gespeichert, "abc" wurde zu 1. Steht dort eine
     * Nummer, die es nicht gibt, sendet der Dienst ins Leere - und weder
     * die Oberflaeche noch der Reiter Test sagten ein Wort dazu.
     */
    $gmsliste = LBSystem::get_miniservers();
    if (!is_array($gmsliste)) { $gmsliste = array(); }
    $gmsnr = (int) $gform['MINISERVER'];
    if (!gardena_wert_taugt($gform['MINISERVER']) || gardena_wert_pruefen('MINISERVER', (string) $gform['MINISERVER']) !== '') {
        // schon oben beanstandet
    } elseif ($gmsliste && !isset($gmsliste[$gmsnr])) {
        $gfehler[] = sprintf(gardena_t('EINST.MS_UNBEKANNT'), $gmsnr,
                             implode(', ', array_keys($gmsliste)));
        $gneu_mark[] = 'miniserver';
    }

    // Das bestehende Token weiterverwenden - es darf beim Speichern der
    // uebrigen Felder nicht verlorengehen. Ist noch keines da, wird eines
    // erzeugt; scheitert das, bleibt das Feld leer und der Endpunkt weist
    // konsequenterweise alles ab.
    $galt = gardena_cfg_read($gconfigfile);
    $gtoken = (string) $galt['TOKEN'];

    /*
     * Die Ausnahmeliste wird VOR der Entscheidung geprueft.
     *
     * Bis 1.2.7 stand dieser Block innerhalb von if (!$gfehler): ein
     * Geraetename mit Komma wurde beanstandet - und die uebrige Konfiguration
     * im selben Aufruf trotzdem gespeichert, ohne dieses Geraet. Eine
     * Beanstandung heisst: es wird NICHTS gespeichert (Regeln/05).
     */
    $gliste = null;
    if (isset($_POST['ausgenommen_da'])) {
        $gliste = array();
        /* Nr. 19 (1.2.13): ein Eintrag, der keine Zeichenkette oder leer ist,
         * und eine Liste, die keine Liste ist, werden beanstandet statt still
         * verworfen. Aus dem eigenen Formular kommt beides nicht; gespeichert
         * wird dann nichts. */
        if (isset($_POST['ausgenommen']) && !is_array($_POST['ausgenommen'])) {
            $gfehler[] = gardena_t('EINST.H_AUSWAHL') . ': ' . gardena_t('EINST.AUSG_LEER');
            $gneu_mark[] = 'ausgenommen';
        }
        if (isset($_POST['ausgenommen']) && is_array($_POST['ausgenommen'])) {
            foreach ($_POST['ausgenommen'] as $gn) {
                if (!is_string($gn) || trim($gn) === '') {
                    $gfehler[] = gardena_t('EINST.H_AUSWAHL') . ': ' . gardena_t('EINST.AUSG_LEER');
                    $gneu_mark[] = 'ausgenommen';
                    continue;
                }
                $gn = trim($gn);
                /*
                 * Ein Komma trennt die Liste in der Konfiguration - ein
                 * Geraetename mit Komma wuerde sie zerlegen. Bis 1.2.5
                 * fiel ein solcher Name WORTLOS heraus: der Anwender hakte
                 * an, bekam "Konfiguration gespeichert.", das Geraet sendete
                 * weiter, und beim naechsten Aufruf war das Haekchen wieder
                 * weg. Er versucht es dann zwei- oder dreimal.
                 */
                if (strpos($gn, ',') !== false) {
                    // Roh - maskiert wird einmal bei der Ausgabe.
                    $gfehler[] = sprintf(gardena_t('EINST.AUSG_KOMMA'), $gn);
                    $gneu_mark[] = 'ausgenommen';
                    continue;
                }
                $gliste[] = $gn;
            }
        }
    }

    if (!$gfehler) {
        /*
         * Ein Token erst HIER erzeugen, also nur, wenn wirklich gespeichert
         * wird. Bis 1.2.7 stand der Aufruf vor der Pruefung: ein abgewiesenes
         * Speichern schrieb trotzdem ein neues Token in die Datei.
         */
        if ($gtoken === '') {
            $gtoken = gtoken_erzeugen($gconfigfile, $gtokenmsg);
        }
        /*
         * ZUSAMMENFUEHREN, nicht ueberschreiben.
         *
         * Bis 1.0.2 baute die Oberflaeche die Datei aus ihren acht bekannten
         * Feldern neu zusammen und schrieb sie stumpf zurueck. Jeder
         * Schluessel, den sie nicht kannte, war danach weg - samt aller
         * erklaerenden Kommentare. gardena_cfg_write() ersetzt jetzt nur die
         * uebergebenen Schluessel und laesst alles andere stehen.
         */
        $gneu = array(
            'ENABLED' => $genabled,
            'CLIENT_ID' => $gcid,
            'CLIENT_SECRET' => $gsec,
            'MINISERVER' => $gmsnr,
            'UDP_ENABLED' => $gudp,
            'UDPPORT' => $gport,
            'INTERVALL' => $gtakt_neu,
            'MESSER_INTERVALL' => $gmesser,
            // MQTT_ENABLED/MQTT_TOPIC wohnen seit 1.1.6 im eigenen Reiter mit
            // eigenem Formular - gardena_cfg_write laesst nicht uebergebene
            // Schluessel stehen, deshalb hier bewusst weggelassen.
        );
        if ($gtoken !== '') { $gneu['TOKEN'] = $gtoken; }
        if ($gliste !== null) { $gneu['AUSGENOMMEN'] = implode(',', $gliste); }

        if (gardena_cfg_write($gconfigfile, $gneu)) {
            $gsaved = true;
            // Haben sich die Zugangsdaten geaendert, ist das
            // zwischengespeicherte OAuth2-Token wertlos.
            if ($gcid !== (string) $galt['CLIENT_ID'] || $gsec !== (string) $galt['CLIENT_SECRET']) {
                @unlink($lbpconfigdir . '/gardena_token.json');
            }
            gardena_log('INF', 'Konfiguration gespeichert (Oberflaeche).');
        } else {
            $gfehler[] = sprintf(gardena_t('EINST.SCHREIBFEHLER'), $gconfigfile);
        }

        // Verbindungstest, wenn das Plugin aktiv ist
        if ($gsaved && $genabled === '1' && $gcid !== '' && $gsec !== '') {
            $gapi = new gardena($gcid, $gsec, $lbpconfigdir);
            if ($gapi->authenticate()) {
                $glocs = $gapi->getLocations();
                if (!empty($glocs)) {
                    $gnamen = array();
                    foreach ($glocs as $gl) {
                        $gnamen[] = isset($gl['attributes']['name']) ? $gl['attributes']['name']
                                  : (isset($gl['id']) ? $gl['id'] : '?');
                    }
                    $gtest = sprintf(gardena_t('TESTMELD.OK'), implode(', ', $gnamen));
                } elseif ($gapi->keine_geraete) {
                    // 1.2.18 (Gardena-k2): Anmeldung gelungen, das Konto hat keine Geraete - ein Hinweis.
                    $gtest = gardena_t('TESTMELD.KEINE_GERAETE');
                } else {
                    $gtest = sprintf(gardena_t('TESTMELD.KEINE_LOCATION'), $gapi->last_error);
                }
            } else {
                $gtest = sprintf(gardena_t('TESTMELD.FEHLER'), $gapi->last_error);
            }
        }
    }
}

/* ==================================================================
 * Laden
 * ================================================================== */
// Fehlende Schluessel EINMAL nachtragen. Hausstandard: die Konfiguration
// wird vervollstaendigt, nicht nur beim Lesen ergaenzt - sonst steht in der
// Datei etwas anderes als das, womit gearbeitet wird. Bis 1.2.5 ergaenzte nur
// der Speichern-Handler, und auch der nur die Schluessel, die sein Formular
// gerade mitschickte (gemessen: 2 von 4 fehlenden).
/*
 * Zustand ZUERST feststellen und merken.
 *
 * Der zuerst festgestellte Zustand gilt fuer die Dauer dieses Aufrufs: eine
 * spaetere Lesefunktion sieht die Datei womoeglich schon wieder heil, und
 * dann haette der Bediener nie erfahren, dass etwas war.
 */
$gcfg_zustand = gardena_cfg_zustand($gconfigfile);
if ($gcfg_zustand === 'unlesbar') {
    // Nur beim GET (1.2.11): beim POST stand der Satz sonst zweimal auf der Zielseite
    // der Umleitung - einmal aus der Einmalmeldung, einmal aus diesem Aufruf.
    if (!(isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST')) {
        $gfehler[] = sprintf(gardena_t('EINST.CFG_UNLESBAR'), $gconfigfile);   // roh: maskiert wird bei der Ausgabe
    }
    gardena_log('ERR', 'Die Konfigurationsdatei ist vorhanden, aber nicht lesbar: '
        . $gconfigfile . ' - es wird NICHTS geschrieben und kein Token erzeugt.');
} elseif ($g_lage !== '') {
    gardena_cfg_vervollstaendigen($gconfigfile);
}

$gc = gardena_cfg_read($gconfigfile);

// Beim ersten Oeffnen der Oberflaeche ein Token erzeugen. Ohne Token weist
// der Endpunkt jeden Aufruf ab - das Plugin waere unbenutzbar.
//
// NUR bei einer Datei, die es noch nicht gibt oder die heil ist. Ist sie da
// und unlesbar, wuerde ein neues Token jede im Miniserver eingetragene
// Adresse ungueltig machen - und der alte Wert steht vielleicht noch in der
// Datei, die man gerade nicht lesen kann.
if ((string) $gc['TOKEN'] === '' && !$gpost && $gcfg_zustand !== 'unlesbar' && $g_lage !== '') {
    /*
     * "Neue Datei" gegen "vorhandene Datei ohne Token" (1.2.11, C6; Regeln/05,
     * VolkswagenID 0.9.12). Neu ist eine Datei, die es nicht gibt oder die
     * keine Zugangsdaten traegt und hinter der noch kein Lauf steht - so sieht
     * die mitgelieferte Vorgabe aus. Alles andere ist eine bestehende Anlage:
     * dort macht ein neues Token jede im Miniserver eingetragene Adresse
     * ungueltig, und das wird gemeldet und protokolliert. Bis 1.2.10 wuerfelte
     * die Seite in beiden Faellen still (code Befund 6, oberflaeche Befund B3).
     */
    $gst_t = gardena_status_lesen($lbpconfigdir);
    $gbestehend = ($gcfg_zustand === 'heil'
        && ((string) $gc['CLIENT_ID'] !== '' || (string) $gc['CLIENT_SECRET'] !== ''
            || !empty($gst_t['letzter_lauf'])));
    $gneu = gtoken_erzeugen($gconfigfile, $gtokenmsg);
    if ($gneu !== '') {
        $gc['TOKEN'] = $gneu;
        if ($gbestehend) {
            $gtokenmsg = gardena_t('TOKEN.LEER_ERSETZT');
            gardena_log('ERR', 'In der vorhandenen gardena.cfg stand kein Aktionstoken - ein neues wurde erzeugt. '
                . 'Jede im Miniserver eingetragene Adresse mit dem alten Token bekommt jetzt 403.');
        }
    }
    unset($gst_t, $gbestehend);
}
$gtokenurl = ((string) $gc['TOKEN'] !== '') ? '&amp;token=' . rawurlencode($gc['TOKEN']) : '&amp;token=TOKEN';

$gms = LBSystem::get_miniservers();
if (!is_array($gms)) { $gms = array(); }

$gcache = is_file($gcachefile)
    ? json_decode((string) @file_get_contents($gcachefile), true) : null;
if (!is_array($gcache)) { $gcache = array(); }

$gloglines = array();
if (is_file($glogfile)) {
    $gloglines = array_slice(array_reverse(file($glogfile,
        FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: array()), 0, 300);
}

$ghatcurl = gardena::hasCurl();
// Dieselbe Frage, dieselbe Antwort: gardena_udp_moeglich() prueft drei
// Funktionen, function_exists('socket_create') nur eine. Bis 1.2.5 blieb bei
// einer verstuemmelten Installation die rote Kopfmeldung aus, waehrend der
// Reiter Test ein Kreuz setzte - zwei Antworten auf derselben Seite.
$ghatsockets = gardena_udp_moeglich();
$gpl = gardena_e($gordner);


/* ---------------- Einstellungen sichern ----------------
 *
 * Ausgegeben wird die VOLLE Konfiguration - samt Aktionstoken. Ohne ihn
 * stuenden nach dem Zurueckspielen alle Felder richtig, und das Plugin
 * kaeme trotzdem nicht an die Anlage; die Datei waere wertlos. Damit
 * traegt sie ein Geheimnis, und der Hinweis am Knopf sagt das. */
if ($gpost && isset($_POST['gardena_sichern'])) {
    /*
     * 1.2.29: Kopf und Inhalt baut das gemeinsame Sicherungsmodul
     * (sicherung_bauen(), Beschreibung gardena_sicherung_beschreibung()): _hinweis,
     * _plugin, _fassung, _stand und GENAU die Schluessel, die das Zurueckspielen
     * auch wieder annimmt - nie ein Sprechtoken, nie der Vermerk. Bis 1.2.5 ging
     * alles hinaus, was in der gardena.cfg stand; ein Rest aus einer alten Fassung
     * (postupgrade.sh nennt LOCALTIME) machte die eigene Sicherung unbrauchbar
     * (gemessen am 05.09.2026).
     *
     * X-3 (1.2.13; Regeln/04, Muster EVCC/AWM): bestuende ein gespeicherter Wert
     * das eigene Zurueckspielen nicht, sagt es der Kopf _warnung - mit den Namen,
     * nie den Werten (seit 1.2.29 der Satz des Moduls); am Knopf steht die gelbe
     * Warnung. Geliefert wird trotzdem, vollstaendig.
     */
    $gardena_b = gardena_sicherung_beschreibung();
    $gardena_daten = sicherung_bauen($gardena_b, gardena_sicherung_jetzt());
    if (isset($gardena_daten['_warnung'])) {
        gardena_log('INF', 'Sicherung mit Warnung ausgeliefert: diese Werte bestuenden das Zurueckspielen '
            . 'nicht - ' . implode(', ', gardena_rueckspiel_altwerte()));
    }
    $gardena_js = sicherung_json($gardena_daten);
    if ($gardena_js !== '') {
        while (ob_get_level() > 0) { @ob_end_clean(); }
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="gardenasmartsystem_einstellungen_'
               . date('Ymd_His') . '.json"');
        echo $gardena_js;
        exit;
    }
    $gfehler[] = gardena_t('EINST.SICH_SCHREIBFEHLER');
}

/* ---------------- Einstellungen zurueckspielen ----------------
 *
 * 1.2.29: den Eingang prueft das gemeinsame Sicherungsmodul (sicherung_eingang(),
 * Modul 1.1.0, Entscheidung des Hausherrn 12.11.2026) - in jeder Linie gleich:
 * zuerst der Haken zurueck_ok (ohne ihn wird nichts gelesen und nichts geaendert),
 * dann is_uploaded_file() (sonst liesse sich jede Datei des Servers
 * unterschieben) und die Groessengrenze des Moduls (256 KB wie bisher); erst
 * danach wird die Datei gelesen.
 *
 * Das Modul (sicherung_zurueckspielen()) liest, prueft, verwirft Unbekanntes mit
 * Namen, laesst leere Werte den bisherigen stehen und aendert bei einer
 * Beanstandung GAR NICHTS (alle Beanstandungen, nicht nur die erste). Die
 * Miniserver-Nummer, der Heilweg fuer eine unlesbare gardena.cfg (O4), das
 * Speichern samt Zweitschrift und das Nachziehen des Dienstes liegen in den
 * Rueckrufen der Beschreibung (gardena_sicherung_quer(),
 * gardena_sicherung_vorbedingung(), gardena_sicherung_speichern(),
 * gardena_sicherung_nachziehen()). Die Meldungen sind Klartext und werden bei
 * der Ausgabe maskiert (gardena_e()).
 */
if ($gpost && isset($_POST['gardena_zurueck'])) {
    list($gardena_roh, $gardena_ab) = sicherung_eingang(gardena_sicherung_klartext(), $_POST, $_FILES, 'gardena_sicherung');
    if ($gardena_ab !== null) {
        $gardena_sm = sicherung_meldungen(gardena_sicherung_klartext(), $gardena_ab);
        foreach ($gardena_sm['fehler'] as $gardena_x) { $gfehler[] = $gardena_x; }
    } else {
        $gardena_b = gardena_sicherung_klartext();
        $gardena_r = sicherung_zurueckspielen($gardena_b, $gardena_roh);
        $gardena_sm = sicherung_meldungen($gardena_b, $gardena_r);
        foreach ($gardena_sm['fehler'] as $gardena_x) { $gfehler[] = $gardena_x; }
        if ($gardena_r['ok'] && !empty($gardena_r['gespeichert']) && $gardena_sm['hinweise']) {
            /* Der erste Satz des Moduls ist "zurueckgespielt: n Werte" (K_UEBERNOMMEN); er steht mit den
             * uebrigen im gruenen Kasten, wie bis 1.2.28 die Saetze zu Dienst und Token. */
            $gsaved = implode(' ', $gardena_sm['hinweise']);
            $gc = gardena_cfg_read($gconfigfile);
            $gtokenurl = ((string) $gc['TOKEN'] !== '')
                ? '&amp;token=' . rawurlencode($gc['TOKEN']) : '&amp;token=TOKEN';
        }
    }
}

/* Jeder POST endet hier mit einer Umleitung (1.2.11, O1) - die Downloads
 * sind oben schon mit exit ausgestiegen. Laesst sich die Einmalmeldung nicht
 * schreiben (kein Datenordner, nicht installiert), wird die Seite wie bis
 * 1.2.10 unmittelbar gezeigt: eine verlorene Meldung waere schlimmer als ein
 * Neuladen, das fragt. */
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $gm_neu = array('saved' => $gsaved, 'fehler' => array_values($gfehler),
                    'tokenmsg' => $gtokenmsg, 'test' => $gtest, 'hinweis' => trim($ghinweis . ' ' . $gheil_satz));
    // X-2 (1.2.13): nur nach einer Beanstandung, nur das eine Formular, nie Geheimnisse.
    if ($gfehler && $gneu_form !== '') {
        $gm_neu['eingaben'] = array('form' => $gneu_form, 'felder' => gardena_eingaben_sammeln($gneu_form),
                                    'markiert' => array_values(array_unique($gneu_mark)));
    }
    if ($groh !== '') { $gm_neu['roh'] = $groh; }
    if (gardena_meldung_schreiben($gm_neu)) {
        header('Location: index.php?form=' . substr($g_tab, 4), true, 303);
        exit;
    }
    // Ohne Umleitung zeigt diese Seite selbst die Eingaben (X-2).
    if ($gfehler && $gneu_form !== '') {
        $geingaben_form = $gneu_form;
        $geingaben = gardena_eingaben_sammeln($gneu_form);
        $gmarkiert = array_values(array_unique($gneu_mark));
    }
    gardena_log_gebremst('einmalmeldung', 'ERR', 'Die Einmalmeldung liess sich nicht schreiben - '
        . 'das Ergebnis eines Formulars wird ohne Umleitung angezeigt.');
}

/* Das Merkmal aller Formulare: aus dem Token, im Zustand "unlesbar" aus dem
 * Notfallgeheimnis (O4). */
$gformmerkmal = ($gcfg_zustand === 'unlesbar') ? gardena_formtoken_notfall() : gardena_formtoken($gc);

require_once __DIR__ . '/fassung.php';   // Fassung im Titel: gemeinsames Stueck fassung.php (21.11.2026)
LBWeb::lbheader(plugin_kopftitel('Gardena Smart System', __DIR__), 'https://developer.husqvarnagroup.cloud/', 'help.html');

?>
<style>
/* Hausstandard: eigener Behaelter, kein Schattenwurf, Reiter im Fluss */
.sm-wrap { max-width: 980px; margin: 0 auto; font-family: -apple-system, 'Segoe UI', Roboto, sans-serif; color: #333; }
.sm-wrap, .sm-wrap *, .sm-tabs, .sm-tabs * { text-shadow: none !important; }
.sm-wrap h2 { color: #6dac20; margin: 24px 0 10px; font-size: 1.15em; border-bottom: 2px solid #e0e0e0; padding-bottom: 6px; }
.sm-wrap h3 { color: #4f7d17; font-size: 1.0em; font-weight: 700; margin: 16px 0 2px; }
.sm-tabs { display: flex; gap: 4px; margin: 14px 0 0; border-bottom: 2px solid #6dac20; flex-wrap: wrap; }
.sm-tab { background: #eee; border: 1px solid #ccc; border-bottom: 0; border-radius: 8px 8px 0 0;
          padding: 9px 18px; font-size: 0.95em; color: #444 !important; text-decoration: none; display: inline-block; }
.sm-tab.sm-active { background: #6dac20; color: #fff !important; border-color: #6dac20; font-weight: 600; }
.sm-feld { margin: 14px 0; }
.sm-feld > label { display: block; font-weight: 600; font-size: 0.9em; color: #555; margin: 0 0 4px; }
/* Bedienelemente werden von jQuery Mobile umgebaut und bekommen einen eigenen
   Behaelter. Begrenzt man das Feld selbst, bleibt der Behaelter breit - man
   sieht ein schmales Feld in einem breiten weissen Kasten. Und beim
   Auswahlfeld liegt das unsichtbare <select> ueber dem Knopf und faengt die
   Klicks ab; wer es gestaltet, schiebt es weg. Deshalb wird ausschliesslich
   der Behaelter begrenzt. */
.sm-feld .ui-input-text, .sm-feld .ui-select, .sm-feld .ui-textinput { max-width: 520px; }
.sm-feld .ui-input-text input, .sm-feld .ui-input-text textarea { font-size: 0.95em; }
.sm-hilfe { font-size: 0.85em; color: #555; margin: 4px 0 0; max-width: 640px; }
.sm-step { border: 1px solid #ddd; border-left: 4px solid #6dac20; background: #fafafa;
    border-radius: 6px; padding: 12px 14px; margin: 12px 0; font-size: 0.92em; line-height: 1.5; }
.sm-tbl { border-collapse: collapse; width: 100%; margin: 8px 0; font-size: 0.9em; }
.sm-tbl th, .sm-tbl td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; vertical-align: top; }
.sm-tbl th { background: #eef3e6; font-weight: 600; }
.sm-mono { font-family: Consolas, "Courier New", monospace; background: #f0f0f0;
    padding: 1px 4px; border-radius: 3px; font-size: 0.94em; word-break: break-all; }
.sm-pre { background: #f4f4f4; border: 1px solid #ccc; padding: 10px; font-size: 0.85em;
    overflow: auto; margin: 8px 0; }
.sm-knopfreihe { display: flex; flex-wrap: wrap; gap: 10px; margin: 10px 0 4px; align-items: stretch; }
.sm-knopfreihe form { margin: 0; display: flex; flex-wrap: wrap; gap: 10px; max-width: 100%; }
.sm-knopfreihe form > label, .sm-knopfreihe form > input { align-self: center; }
@media (max-width: 640px) {
    .sm-wrap .sm-knopfreihe .sm-btn, .sm-wrap a.sm-btn, .sm-wrap button.sm-btn { min-width: 0; max-width: 100%; box-sizing: border-box; white-space: normal; flex-shrink: 1; }
    .sm-wrap select[data-role], .sm-wrap textarea[data-role], .sm-wrap input[data-role] { max-width: 100%; box-sizing: border-box; }
    .sm-wrap label { white-space: normal; }
    .sm-wrap code, .sm-wrap .sm-mono { overflow-wrap: anywhere; }
}
/* LoxBerry bringt jQuery Mobile mit. Das formatiert JEDES <button> mit eigenem
   Hintergrund UND eigenen Hover-Regeln. Ohne !important steht weisse Schrift
   auf hellgrauem Grund - und beim Ueberfahren weiss auf weiss. Die
   Hover-Farben unten sind kein Feinschliff, sondern Pflicht: fehlen sie, kommt
   der Hover-Zustand vom Rahmen und ist unlesbar. */
.sm-wrap .sm-knopfreihe .sm-btn, .sm-wrap a.sm-btn, .sm-wrap button.sm-btn {
    flex: 0 0 auto; min-width: 250px; text-align: center; display: inline-flex;
    align-items: center; justify-content: center; line-height: 1.25;
    padding: 10px 14px !important; border-radius: 6px !important;
    color: #fff !important; text-decoration: none !important; font-size: 0.92em;
    border: 0 !important; cursor: pointer; font-weight: 600 !important;
    text-shadow: none !important; box-shadow: none !important;
    opacity: 1 !important; margin: 0 !important; width: auto !important; }
/* Statuskacheln — bewusst ein anderer Name als sm-knopfreihe.
   Beide zu verwechseln hat am 26.07.2026 die Statusanzeige zerlegt. */
.sm-kacheln { display: flex; flex-wrap: wrap; gap: 10px; margin: 10px 0; }
.sm-kachel { border: 1px solid #ddd; border-radius: 10px; padding: 10px 14px; min-width: 130px; }
.sm-kachel b { display: block; font-size: 1.35em; color: #33691e; }

.sm-legende { display: flex; flex-wrap: wrap; gap: 14px; margin: 10px 0 2px; font-size: 0.86em; color: #555; }
.sm-legende span { display: inline-flex; align-items: center; gap: 6px; }
.sm-punkt { width: 13px; height: 13px; border-radius: 3px; display: inline-block; }
.sm-wrap .sm-btn.sm-b-lesen   { background: #6dac20 !important; }
.sm-wrap .sm-btn.sm-b-technik { background: #546e7a !important; }
.sm-wrap .sm-btn.sm-b-aktion  { background: #e0620d !important; }
/* Eigene Hover- und Fokusfarben je Gruppe - sonst uebernimmt der Rahmen. */
.sm-wrap .sm-btn.sm-b-lesen:hover,   .sm-wrap .sm-btn.sm-b-lesen:focus   { background: #5c9219 !important; color: #fff !important; }
.sm-wrap .sm-btn.sm-b-technik:hover, .sm-wrap .sm-btn.sm-b-technik:focus { background: #435962 !important; color: #fff !important; }
.sm-wrap .sm-btn.sm-b-aktion:hover,  .sm-wrap .sm-btn.sm-b-aktion:focus  { background: #b84f0a !important; color: #fff !important; }
.sm-punkt.sm-b-lesen   { background: #6dac20; }
.sm-punkt.sm-b-technik { background: #546e7a; }
.sm-punkt.sm-b-aktion  { background: #e0620d; }
/* Reiterinhalte: nur der aktive ist sichtbar.
   Ohne diese zwei Zeilen stehen alle fuenf Reiter untereinander.
   MIT ihnen und OHNE serverseitiges sm-active ist die Seite dagegen
   vollstaendig leer, sobald das Skript nicht laeuft - genau das war bis
   07.08.2026 der Fall. Die Klasse gehoert deshalb schon ins ausgelieferte
   HTML, siehe die Reiterleiste weiter unten. */
.sm-seite { display: none; padding-top: 4px; }
.sm-seite.sm-active { display: block; }
.sm-hinweis { border: 1px solid #cfe3b0; background: #f2f8ea; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.9em; }
.sm-warnung { border: 1px solid #f0c9a0; background: #fdf4ec; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.9em; }
.sm-an  { color: #1a7f1a; font-weight: 700; }
.sm-aus { color: #b00000; font-weight: 700; }
/* ---- Ergaenzung dieses Plugins (1.2.11, O9) ----
   Der Block darueber ist wortgetreu aus VORLAGE_hausstandard.css.html
   uebernommen (Hover- und Fokusfarben je Knopfgruppe, kein Schattenwurf).
   Hier folgen nur Klassen und Regeln, die die Vorlage nicht kennt; sie
   standen bis 1.2.10 schon so im Plugin. */
.sm-wrap label { display: block; font-weight: 600; font-size: 0.88em; color: #555; margin: 10px 0 4px; }
.sm-wrap input[type=text], .sm-wrap input[type=password], .sm-wrap input[type=number], .sm-wrap select {
  width: 100%; padding: 8px 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 0.95em; box-sizing: border-box; }
/* 1.2.15 (Nr. 36 b): das Textfeld der Adressvorlage der Sprachausgabe wie die Eingabefelder. */
.sm-wrap textarea { width: 100%; padding: 8px 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 0.95em; box-sizing: border-box; }
.sm-wrap textarea.sm-beanstandet { border: 2px solid #c62828 !important; background-color: #fff5f5; }
.sm-row { display: flex; gap: 12px; flex-wrap: wrap; }
.sm-row > div { flex: 1; min-width: 160px; }
.sm-btn { background: #6dac20; color: #fff !important; border: 0; border-radius: 6px; padding: 10px 22px; font-size: 1em; cursor: pointer; font-weight: 600; }
/* Ein Speichern-Knopf direkt im Formular braucht Abstand nach oben - die
   Vorlage setzt margin: 0 !important fuer jeden Knopf. */
.sm-wrap form > button.sm-btn { margin-top: 14px !important; }
.sm-alert { border-radius: 8px; padding: 10px 14px; margin: 12px 0; }
.sm-ok { background: #e8f5e9; border: 1px solid #a5d6a7; }
.sm-err { background: #ffebee; border: 1px solid #ef9a9a; }
.sm-warn { background: #fff8e1; border: 1px solid #ffe082; }
.sm-info { background: #e3f2fd; border: 1px solid #90caf9; font-size: 0.9em; }
.sm-small { font-size: 0.82em; color: #666; margin-top: 3px; }
.sm-tab { cursor: pointer; }
.sm-tab:visited, .sm-tab:hover { text-decoration: none !important; }
.sm-log { background: #1e1e1e; color: #d4d4d4; font-family: ui-monospace, monospace; font-size: 0.82em;
  padding: 12px; border-radius: 8px; max-height: 480px; overflow: auto; white-space: pre-wrap; }
.sm-h3 { color: #4f7d17; font-size: 1.0em; font-weight: 700; margin: 16px 0 2px; }
/* --- Selbstpruefung: Haekchen, Hinweis, Kreuz --- */
.sm-ja, .sm-hm, .sm-nein { text-align: center; font-weight: 700; font-size: 1.05em; }
.sm-ja   { color: #3d7a10; }
.sm-hm   { color: #b26a00; }
.sm-nein { color: #b3261e; }
/* Ein Auswahlfeld muss man als Auswahlfeld erkennen. Nachgezogen am
   05.09.2026 nach Regeln/04; Wortlaut aus VORLAGE_hausstandard.css.html.

   Am Geraet gemessen (LoxBerry 4.0.0.15, components.css): die Rahmen-CSS
   zeichnet seit der neuen Oberflaeche selbst einen Pfeil - Regel
   ".lb-content select". Darauf kann sich eine Plugin-Oberflaeche nicht
   verlassen: die Regel gibt es erst seit dieser Fassung, und die eigene
   Feldregel loescht sie, sobald sie die Kurzform "background:" benutzt.
   Dann steht ein Auswahlfeld da, das aussieht wie ein Textfeld.

   Die Raute im SVG wird als %23 geschrieben: eine rohe Raute beendet in
   einer CSS-Adresse den Wert. */
.sm-wrap select {
    appearance: none; -webkit-appearance: none; -moz-appearance: none;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='9' viewBox='0 0 14 9'%3E%3Cpath d='M1 1l6 6 6-6' fill='none' stroke='%234f7d17' stroke-width='2'/%3E%3C/svg%3E");
    background-repeat: no-repeat; background-position: right 10px center;
    padding-right: 32px; cursor: pointer; }
.sm-tbl select { padding-right: 28px; background-position: right 7px center; }
/* Ergaenzung (1.2.13, X-2), nicht aus der Vorlage: das nach einer
   Beanstandung rot umrandete Feld. */
.sm-wrap input.sm-beanstandet, .sm-wrap select.sm-beanstandet {
    border: 2px solid #c62828 !important; background-color: #fff5f5; }
/* Welle Bild 20 (1.2.19): vier Seiten aus dem Musterprojekt im Reiter Einbindung - Bild, Ueberschrift,
   Schritte und Hinweise je Seite (wie Govee 0.9.27). */
.sm-bild { margin: 12px 0; }
.sm-bild img { max-width: 100%; height: auto; border: 1px solid #ccc; border-radius: 4px; background: #fff; }
.sm-bild figcaption { font-size: .9em; color: #555; margin-top: 4px; }
.sm-wrap h4.sm-h4 { color: #4f7d17; font-size: 0.98em; font-weight: 700; margin: 22px 0 4px;
    padding-top: 10px; border-top: 1px solid #e0e0e0; }
.sm-schritte { margin: 6px 0 0 18px; padding: 0; }
.sm-schritte li { margin: 3px 0; }
/* Gruppe 5 / MQTT (1.2.21): Kopierknopf der Namenstabelle, breite Tabellen, zugeklappte Abschnitte. */
button.sm-kopie { font-size: 0.8em; padding: 1px 6px; margin-left: 4px; border: 1px solid #ccc; border-radius: 4px; background: #f5f5f5; color: #333; cursor: pointer; }
.sm-breit { overflow-x: auto; }
details > summary { cursor: pointer; font-weight: 600; color: #4f7d17; margin: 8px 0 6px; }

</style>
<div class="sm-wrap">

<?php if (!$ghatsockets) { ?>
<div class="sm-alert sm-err"><b><?= gardena_t('EINST.SOCKETS_TITEL') ?></b><br><?= gardena_t('EINST.SOCKETS_TEXT') ?></div>
<?php } ?>
<?php if (!$ghatcurl) { ?>
<div class="sm-alert sm-warn"><b><?= gardena_t('EINST.CURL_TITEL') ?></b><br><?= gardena_t('EINST.CURL_TEXT') ?></div>
<?php } ?>
<?php if ($gsaved) { ?><div class="sm-alert sm-ok"><b><?=
    is_string($gsaved) ? gardena_e($gsaved) : gardena_t('ALLG.GESPEICHERT') ?></b></div><?php } ?>
<?php if ($gfehler) { ?>
<div class="sm-alert sm-err"><b><?= gardena_t('ALLG.FEHLER') ?></b><br><?= gardena_e(implode(' | ', $gfehler)) ?></div>
<?php } ?>
<?php if ($gtokenmsg !== '') { ?>
<?php /* Ein neu gewuerfeltes Token in einer bestehenden Anlage ist eine Warnung,
   kein Erfolg (1.2.11, C6): die Adressen in Loxone gelten nicht mehr. */ ?>
<div class="sm-alert <?= stripos($gtokenmsg, 'FEHLER') !== false || stripos($gtokenmsg, 'ERROR') !== false ? 'sm-err'
    : ($gtokenmsg === gardena_t('TOKEN.LEER_ERSETZT') ? 'sm-warn' : 'sm-ok') ?>"><?= gardena_e($gtokenmsg) ?></div>
<?php } ?>
<?php if ($gtest !== '') { ?>
<div class="sm-alert <?= strpos($gtest, 'OK') === 0 ? 'sm-ok'
    : ($gtest === gardena_t('TESTMELD.KEINE_GERAETE') ? 'sm-info' : 'sm-err') ?>"><?= gardena_e($gtest) ?></div>
<?php } ?>
<?php if ($gheil_satz !== '') { ?>
<div class="sm-alert sm-warn"><?= gardena_e($gheil_satz) ?></div>
<?php } ?>
<?php if ($ghinweis !== '') { ?>
<div class="sm-alert sm-warn"><?= gardena_e($ghinweis) ?></div>
<?php } ?>

<?php
/* Kopf (Entscheidung Nr. 43, seit 1.2.17): Statusuebersicht ueber den Reitern,
   immer sichtbar. Nur Werte, die oben schon gelesen sind ($gc, $gcache). */
$g_kopf_geraete = 0;
if (!empty($gcache['locations']) && is_array($gcache['locations'])) {
    foreach ($gcache['locations'] as $g_kl) {
        if (is_array($g_kl) && !empty($g_kl['devices']) && is_array($g_kl['devices'])) {
            $g_kopf_geraete += count($g_kl['devices']);
        }
    }
}
$g_kopf_ein = ((string) $gc['ENABLED'] === '1');
$g_kopf_zugang = ((string) $gc['CLIENT_ID'] !== '' && (string) $gc['CLIENT_SECRET'] !== '');
?>
<table class="sm-tbl" style="max-width:620px">
<tr><th><?= gardena_t('EINST.KOPF_EIGENSCHAFT') ?></th><th><?= gardena_t('EINST.KOPF_WERT') ?></th></tr>
<tr><td><?= gardena_t('EINST.KOPF_DIENST') ?></td>
    <td><?= gardena_t('EINST.KOPF_OHNE_DIENST') ?></td></tr>
<tr><td><?= gardena_t('EINST.KOPF_ABRUF') ?></td>
    <td class="<?= $g_kopf_ein ? 'sm-an' : 'sm-aus' ?>"><?= $g_kopf_ein
        ? sprintf(gardena_t('EINST.KOPF_ABRUF_EIN'), gardena_e(trim((string) $gc['INTERVALL'])))
        : gardena_t('EINST.KOPF_ABRUF_AUS') ?></td></tr>
<tr><td><?= gardena_t('EINST.KOPF_ZUGANG') ?></td>
    <td class="<?= $g_kopf_zugang ? 'sm-an' : 'sm-aus' ?>"><?= $g_kopf_zugang ? gardena_t('EINST.KOPF_ZUGANG_JA') : gardena_t('EINST.KOPF_ZUGANG_NEIN') ?></td></tr>
<tr><td><?= gardena_t('EINST.KOPF_LETZTER_ABRUF') ?></td>
    <td><?= !empty($gcache['updated']) ? gardena_e($gcache['updated']) : gardena_t('EINST.KOPF_NIE') ?></td></tr>
<tr><td><?= gardena_t('EINST.KOPF_GERAETE') ?></td>
    <td><?= (int) $g_kopf_geraete ?></td></tr>
</table>

<div class="sm-tabs">
    <a class="sm-tab<?= gaktiv('tab-settings') ?>" data-pane="tab-settings" href="index.php?form=settings"><?= gardena_t('REITER.EINSTELLUNGEN') ?></a>
    <a class="sm-tab<?= gaktiv('tab-schaubild') ?>" data-pane="tab-schaubild" href="index.php?form=schaubild"><?= gardena_t('SCHAUBILD.REITER') ?></a>
    <a class="sm-tab<?= gaktiv('tab-mqtt') ?>" data-pane="tab-mqtt" href="index.php?form=mqtt"><?= gardena_t('REITER.MQTT') ?></a>
    <a class="sm-tab<?= gaktiv('tab-devices') ?>" data-pane="tab-devices" href="index.php?form=devices"><?= gardena_t('REITER.GERAETE') ?></a>
    <a class="sm-tab<?= gaktiv('tab-loxone') ?>" data-pane="tab-loxone" href="index.php?form=loxone"><?= gardena_t('REITER.LOXONE') ?></a>
    <a class="sm-tab<?= gaktiv('tab-test') ?>" data-pane="tab-test" href="index.php?form=test"><?= gardena_t('REITER.TEST') ?></a>
    <a class="sm-tab<?= gaktiv('tab-log') ?>" data-pane="tab-log" href="index.php?form=log"><?= gardena_t('REITER.LOG') ?></a>
</div>

<!-- ================= Reiter: Einstellungen ================= -->
<div class="sm-seite<?= gaktiv('tab-settings') ?>" id="tab-settings">
<div class="sm-hinweis"><?= gardena_t('EINST.WAS_IST_DAS') ?></div>
<?php /* EINE gesammelte Legende oben im Reiter (1.2.11, O9; Regeln/04). Sie
   nennt genau die Farben der Knoepfe dieses Reiters: gruen (Einstellungen
   sichern) und orange (Speichern, Quittieren, Neues Token, Zurueckspielen).
   Bis 1.2.10 standen hier drei bis vier Legenden je Knopfreihe. */ ?>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i> <?= gardena_t('LEGENDE.LESEN') ?></span>
<span><i class="sm-punkt sm-b-aktion"></i> <?= gardena_t('LEGENDE.AKTION') ?></span>
</div>

<div class="sm-alert sm-info"><b><?= gardena_t('EINST.ZUGANG_TITEL') ?></b> <?= gardena_t('EINST.ZUGANG_TEXT') ?></div>

<form action="index.php" method="post" autocomplete="off">
<input data-role="none" type="hidden" name="formtoken" value="<?= gardena_e($gformmerkmal) ?>">
<input data-role="none" type="hidden" name="save" value="1">
<input data-role="none" type="hidden" name="activetab" value="tab-settings">

<h2><?= gardena_t('EINST.H_ALLGEMEIN') ?></h2>
<div class="sm-row">
    <div>
        <label><?= gardena_t('EINST.PLUGIN_AKTIV') ?></label>
        <?php $g_w = gfeld('save', 'enabled', $gc['ENABLED'] == '1' ? '1' : '0'); ?>
        <select data-role="none" name="enabled"<?= gmark('save', 'enabled') ?>>
            <option value="0"<?= $g_w === '0' ? ' selected' : '' ?>><?= gardena_t('ALLG.NEIN') ?></option>
            <option value="1"<?= $g_w === '1' ? ' selected' : '' ?>><?= gardena_t('EINST.PLUGIN_AKTIV_JA') ?></option>
        </select>
    </div>
    <div>
        <label><?= gardena_t('EINST.CLIENT_ID') ?></label>
        <input data-role="none" type="text" name="client_id" value="<?= gardena_e(gfeld('save', 'client_id', $gc['CLIENT_ID'])) ?>"<?= gmark('save', 'client_id') ?>>
    </div>
    <div>
        <label><?= gardena_t('EINST.CLIENT_SECRET') ?></label>
        <?php /* Das Secret steht NICHT mehr im Seitenquelltext. type="password"
                  verdeckt nur die Anzeige; der Wert selbst stand bis 1.2.5 im
                  Klartext im HTML, das der Browser puffert. Ein leeres Feld
                  heisst jetzt "unveraendert lassen", geloescht wird ueber den
                  Haken daneben - ein leeres Kennwortfeld darf nichts loeschen,
                  weil der Browser es nicht vorfuellt. */ ?>
        <input data-role="none" type="password" name="client_secret" value=""<?= gmark('save', 'client_secret') ?>
               placeholder="<?= gardena_e((string) $gc['CLIENT_SECRET'] !== ''
                   ? gardena_t('EINST.SECRET_GESETZT') : gardena_t('EINST.SECRET_LEER')) ?>">
        <label class="sm-small"><input data-role="none" type="checkbox" name="secret_loeschen" value="1"<?= ($geingaben_form === 'save' && isset($geingaben['secret_loeschen'])) ? ' checked' : '' ?><?= gmark('save', 'secret_loeschen') ?>>
            <?= gardena_t('EINST.SECRET_LOESCHEN') ?></label>
    </div>
</div>
<div class="sm-small"><?= gardena_t('EINST.SECRET_HINWEIS') ?></div>

<h2><?= gardena_t('EINST.H_UDP') ?></h2>
<div class="sm-row">
    <div>
        <label><?= gardena_t('EINST.UDP_VERSAND') ?></label>
        <?php $g_w = gfeld('save', 'udp_enabled', $gc['UDP_ENABLED'] == '0' ? '0' : '1'); ?>
        <select data-role="none" name="udp_enabled"<?= gmark('save', 'udp_enabled') ?>>
            <option value="1"<?= $g_w === '1' ? ' selected' : '' ?>><?= gardena_t('ALLG.AKTIV') ?></option>
            <option value="0"<?= $g_w === '0' ? ' selected' : '' ?>><?= gardena_t('ALLG.AUS') ?></option>
        </select>
    </div>
    <div>
        <label><?= gardena_t('EINST.MINISERVER') ?></label>
        <?php $g_w = gfeld('save', 'miniserver', (string) (int) $gc['MINISERVER']); ?>
        <select data-role="none" name="miniserver"<?= gmark('save', 'miniserver') ?>>
<?php if (empty($gms)) { ?>
            <option value="1"><?= gardena_t('EINST.KEIN_MINISERVER') ?></option>
<?php } foreach ($gms as $gnr => $gm) { ?>
            <option value="<?= (int) $gnr ?>"<?= (string) (int) $gnr === $g_w ? ' selected' : '' ?>><?= gardena_e($gm['Name'] . ' (' . $gm['IPAddress'] . ')') ?></option>
<?php } ?>
        </select>
    </div>
    <div>
        <label><?= gardena_t('EINST.UDPPORT') ?></label>
        <input data-role="none" type="number" name="udpport" value="<?= gardena_e(gfeld('save', 'udpport', (int) $gc['UDPPORT'])) ?>" min="1" max="65535"<?= gmark('save', 'udpport') ?>>
    </div>
</div>
<div class="sm-small"><?= gardena_t('EINST.UDP_FORMAT') ?></div>

<h2><?= gardena_t('EINST.H_TAKT') ?></h2>
<div class="sm-row">
    <div>
        <label><?= gardena_t('EINST.INTERVALL') ?></label>
<?php
/* b1 (1.2.13): eine Auswahl statt eines freien Feldes. Ein gespeicherter
 * Wert ausserhalb der Auswahl (Altwert, etwa 20 aus einer Sicherung) steht
 * als eigene, gekennzeichnete Zeile darin und bleibt waehlbar; nach einer
 * Beanstandung (X-2) auch der eingetippte Wert. */
$gtakt_gesp = trim((string) $gc['INTERVALL']);
$gtakt_zeig = gfeld('save', 'intervall', $gtakt_gesp);
$gtakt_opt = array();
foreach (gardena_takt_auswahl() as $gto) { $gtakt_opt[$gto] = sprintf(gardena_t('EINST.INTERVALL_MIN'), $gto); }
if (!isset($gtakt_opt[$gtakt_gesp])) { $gtakt_opt[$gtakt_gesp] = sprintf(gardena_t('EINST.INTERVALL_ALTWERT'), $gtakt_gesp); }
if (!isset($gtakt_opt[$gtakt_zeig])) { $gtakt_opt[$gtakt_zeig] = sprintf(gardena_t('EINST.INTERVALL_EINGABE'), $gtakt_zeig); }
?>
        <select data-role="none" name="intervall"<?= gmark('save', 'intervall') ?>>
<?php foreach ($gtakt_opt as $gtv => $gtt) { ?>
            <option value="<?= gardena_e($gtv) ?>"<?= (string) $gtv === $gtakt_zeig ? ' selected' : '' ?>><?= gardena_e($gtt) ?></option>
<?php } ?>
        </select>
<?php if (!in_array($gtakt_gesp, gardena_takt_auswahl(), true)) { ?>
        <div class="sm-alert sm-warn"><?= gardena_e(sprintf(gardena_t('EINST.INTERVALL_ALT_HINWEIS'), $gtakt_gesp)) ?></div>
<?php } ?>
    </div>
</div>
<div class="sm-small"><?= gardena_t('EINST.INTERVALL_HINWEIS') ?></div>

<h2><?= gardena_t('EINST.H_AUSWAHL') ?></h2>
<?php
/* Die Liste entsteht aus dem Geraete-Abbild. Sie wird NUR angezeigt, wenn
 * es ein Abbild gibt - und nur dann traegt das Formular den Merker
 * ausgenommen_da. Ohne ihn fasst der Speichern-Handler die Auswahl nicht
 * an: ein Speichern bei leerem Abbild wuerde sie sonst wortlos loeschen. */
$gnamen_alle = array();
if (!empty($gcache['locations']) && is_array($gcache['locations'])) {
    foreach ($gcache['locations'] as $gl) {
        if (empty($gl['devices']) || !is_array($gl['devices'])) { continue; }
        foreach ($gl['devices'] as $gid => $gd) {
            $gnamen_alle[] = (is_array($gd) && isset($gd['name']) && $gd['name'] !== '')
                ? (string) $gd['name'] : (string) $gid;
        }
    }
}
$gaus_jetzt = ($geingaben_form === 'save' && isset($geingaben['ausgenommen']) && is_array($geingaben['ausgenommen']))
    ? $geingaben['ausgenommen'] : gardena_ausgenommen($gc);
if (!$gnamen_alle) { ?>
<div class="sm-alert sm-info"><?= gardena_t('EINST.AUSWAHL_KEIN_ABBILD') ?></div>
<?php } else { ?>
<input data-role="none" type="hidden" name="ausgenommen_da" value="1">
<div class="sm-small"><?= gardena_t('EINST.AUSWAHL_HINWEIS') ?></div>
<?php foreach ($gnamen_alle as $gn) { ?>
<label style="font-weight:400;">
  <input data-role="none" type="checkbox" name="ausgenommen[]" value="<?= gardena_e($gn) ?>"<?= in_array($gn, $gaus_jetzt, true) ? ' checked' : '' ?><?= gmark('save', 'ausgenommen') ?>>
  <?= gardena_e($gn) ?>
</label>
<?php } ?>
<?php } ?>

<h2><?= gardena_t('WARTUNG.H') ?></h2>
<div class="sm-row">
    <div>
        <label><?= gardena_t('EINST.MESSER_INTERVALL') ?></label>
        <input data-role="none" type="number" name="messer_intervall" value="<?= gardena_e(gfeld('save', 'messer_intervall', (int) $gc['MESSER_INTERVALL'])) ?>" min="0" max="100000"<?= gmark('save', 'messer_intervall') ?>>
    </div>
</div>
<div class="sm-small"><?= gardena_t('WARTUNG.HINWEIS') ?></div>

<?php /* Orange: Speichern veraendert etwas. Bis 1.2.7 gruen unter der Legende
   "Ansehen - fragt nur ab, veraendert nichts" (Regeln/04). */ ?>
<button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= gardena_t('ALLG.SPEICHERN') ?></button>
</form>

<?php
/* Der Stand der Betriebsstunden kommt aus dem Abbild, nicht aus der
 * Konfiguration - geraten wird nichts. Ohne Abbild bleibt der Zaehler
 * stumm, statt eine Restzeit zu erfinden. */
$gstd_jetzt = gardena_betriebsstunden($gcache);
$gmesser_int = (int) $gc['MESSER_INTERVALL'];
if ($gmesser_int > 0) {
    if ($gstd_jetzt === null) { ?>
<div class="sm-alert sm-info"><?= gardena_t('WARTUNG.KEIN_STAND') ?></div>
<?php } else {
        $grest = $gmesser_int - ((int) $gstd_jetzt - (int) $gc['MESSER_BASIS']);
    ?>
<div class="sm-alert <?= $grest <= 0 ? 'sm-warn' : 'sm-info' ?>">
<?= gardena_e(sprintf(gardena_t($grest <= 0 ? 'WARTUNG.FAELLIG' : 'WARTUNG.REST'),
                      (int) $grest, (int) $gstd_jetzt)) ?>
</div>
<div class="sm-knopfreihe">
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="formtoken" value="<?= gardena_e($gformmerkmal) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="messer_quittieren" value="1"><?= gardena_t('WARTUNG.QUITTIEREN') ?></button>
</form>
</div>
<?php }
} ?>

<h2><?= gardena_t('TOKEN.H') ?></h2>
<div class="sm-alert sm-info"><?= gardena_t('TOKEN.TEXT') ?></div>
<label><?= gardena_t('TOKEN.LABEL') ?></label>
<input data-role="none" type="text" value="<?= gardena_e($gc['TOKEN']) ?>" readonly onclick="this.select();">
<div class="sm-knopfreihe">
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="formtoken" value="<?= gardena_e($gformmerkmal) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="newtoken" value="1"
            onclick="return confirm(<?= json_encode(html_entity_decode(gardena_t('TOKEN.NEU_FRAGE'), ENT_QUOTES, 'UTF-8')) ?>);"><?= gardena_t('TOKEN.NEU') ?></button>
</form>
</div>

<h2><?= gardena_t('EINST.H_VENTIL') ?></h2>
<?php /* Gardena-1 (1.2.13, D-Punkt): ab Werk aus. Das Plugin Bewaesserung
   schaltet die Ventile darueber direkt, statt ueber Loxone. Die Adresse und
   die Felder stehen hier, in der Hilfe und in der README. */ ?>
<div class="sm-hinweis"><?= gardena_t('EINST.VENTIL_TEXT') ?></div>
<form action="index.php" method="post" autocomplete="off">
<input data-role="none" type="hidden" name="formtoken" value="<?= gardena_e($gformmerkmal) ?>">
<input data-role="none" type="hidden" name="ventil_save" value="1">
<input data-role="none" type="hidden" name="activetab" value="tab-settings">
<div class="sm-row">
    <div>
        <label><?= gardena_t('EINST.VENTIL_SCHALTER') ?></label>
        <?php $g_w = gfeld('ventil', 'ventil_schnittstelle', (string) $gc['VENTIL_SCHNITTSTELLE'] === '1' ? '1' : '0'); ?>
        <select data-role="none" name="ventil_schnittstelle"<?= gmark('ventil', 'ventil_schnittstelle') ?>>
            <option value="0"<?= $g_w === '0' ? ' selected' : '' ?>><?= gardena_t('EINST.VENTIL_AUS') ?></option>
            <option value="1"<?= $g_w === '1' ? ' selected' : '' ?>><?= gardena_t('EINST.VENTIL_EIN') ?></option>
        </select>
    </div>
    <div>
        <label><?= gardena_t('EINST.VENTIL_MAX') ?></label>
        <input data-role="none" type="number" name="ventil_max_min" value="<?= gardena_e(gfeld('ventil', 'ventil_max_min', $gc['VENTIL_MAX_MIN'])) ?>" min="1" max="180"<?= gmark('ventil', 'ventil_max_min') ?>>
    </div>
</div>
<div class="sm-small"><?= gardena_t('EINST.VENTIL_MAX_HINWEIS') ?></div>
<button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= gardena_t('ALLG.SPEICHERN_NUR') ?></button>
</form>
<?php if ((string) $gc['VENTIL_TOKEN'] !== '') { ?>
<label><?= gardena_t('EINST.VENTIL_TOKEN_LABEL') ?></label>
<input data-role="none" type="text" value="<?= gardena_e($gc['VENTIL_TOKEN']) ?>" readonly onclick="this.select();">
<?php } else { ?>
<div class="sm-small"><?= gardena_t('EINST.VENTIL_KEIN_TOKEN') ?></div>
<?php } ?>
<div class="sm-small"><?= gardena_t('EINST.VENTIL_AUFRUF') ?></div>
<div class="sm-mono">POST http://127.0.0.1/plugins/<?= $gpl ?>/index.php &nbsp; action=ventil&amp;token=…&amp;ventil=NAME&amp;befehl=oeffnen&amp;minuten=10</div>
<div class="sm-knopfreihe">
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="formtoken" value="<?= gardena_e($gformmerkmal) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="ventil_token_neu" value="1"
            onclick="return confirm(<?= json_encode(html_entity_decode(gardena_t('EINST.VENTIL_TOKEN_NEU_FRAGE'), ENT_QUOTES, 'UTF-8')) ?>);"><?= gardena_t('EINST.K_VENTIL_TOKEN_NEU') ?></button>
</form>
</div>

<h2><?= gardena_t('EINST.H_ANSAGE') ?></h2>
<?php /* Nr. 36 b (1.2.15): Sprachausgabe ueber die gemeinsame Abschrift, ab Werk aus. */ ?>
<div class="sm-hinweis"><?= gardena_t('EINST.ANSAGE_TEXT') ?></div>
<?php if (!function_exists('ansage_formular_html')) { ?>
<div class="sm-alert sm-err"><?= gardena_e(sprintf(gardena_t('EINST.ANSAGE_FEHLT_ORT'), implode(', ', gardena_ansage_gesucht()))) ?></div>
<?php } else { ?>
<?php if ((string) $gc['VENTIL_SCHNITTSTELLE'] === '1') { ?>
<div class="sm-hinweis"><?= gardena_t('EINST.ANSAGE_DOPPELT') ?></div>
<?php } ?>
<form action="index.php" method="post" autocomplete="off">
<input data-role="none" type="hidden" name="formtoken" value="<?= gardena_e($gformmerkmal) ?>">
<input data-role="none" type="hidden" name="ansage_save" value="1">
<input data-role="none" type="hidden" name="activetab" value="tab-settings">
<?= ansage_formular_html(gardena_tts_aus_cfg($gc), array(
    'w' => function ($n, $g) { return gfeld('ansage', $n, $g); },
    'm' => function ($n) { return gmark('ansage', ga_ziele_x2_name($n)); },     // 1.2.22: Tabelle name[N] -> name.N
    'c' => function ($n, $g) { global $geingaben, $geingaben_form; return $geingaben_form === 'ansage' && isset($geingaben[$n]); },
    'modi' => gardena_ansage_modi(),
    /* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): Tabelle der weiteren Ausgabeziele; nach einer Beanstandung traegt sie das Eingetippte. */
    'ziele' => ga_mit_zielen(),
    'ziele_post' => $geingaben_form === 'ansage' ? ga_ziele_x2_post($geingaben) : null), ga_ansage_k()); ?>
<?= ansage_regeln_html(gardena_ansage_regeln(gardena_ansage_conf()), array(), array(), array(
    'w' => function ($n, $g) { return gfeld('ansage', $n, $g); },
    'm' => function ($n) { return gmark('ansage', $n); },
    'c' => function ($n, $g) { global $geingaben, $geingaben_form; return $geingaben_form === 'ansage' ? isset($geingaben[$n]) : (bool) $g; },
    'token_vor_ort' => true), ga_ansage_k()) ?>
<?= function_exists('meld_block') ? gardena_meld_form_html(gardena_ansage_conf()) : '' ?>
<label><?= gardena_t('EINST.ANSAGE_ANLAESSE') ?></label>
<?php foreach (gardena_ansage_anlaesse() as $ga_feld => $ga_schl) {
    $ga_an = ($geingaben_form === 'ansage') ? isset($geingaben[$ga_feld]) : ((string) $gc[$ga_schl] === '1'); ?>
<label style="font-weight:400;"><input data-role="none" type="checkbox" name="<?= $ga_feld ?>" value="1"<?= $ga_an ? ' checked' : '' ?><?= gmark('ansage', $ga_feld) ?>> <?= gardena_t('EINST.ANSAGE_' . strtoupper(substr($ga_feld, 7))) ?></label>
<?php } ?>
<div class="sm-small"><?= gardena_t('EINST.ANSAGE_ANLAESSE_HINWEIS') ?></div>
<button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= gardena_t('ALLG.SPEICHERN_NUR') ?></button>
</form>
<div class="sm-small"><?= gardena_t('EINST.ANSAGE_TEST_HINWEIS') ?></div>
<?php } ?>

<h2><?= gardena_t('EINST.H_SICHERUNG') ?></h2>
<div class="sm-hinweis"><?= gardena_t('EINST.SICH_ERKLAERUNG') ?></div>
<div class="sm-alert sm-warn"><?= gardena_t('EINST.SICH_WARNUNG') ?></div>
<div class="sm-small"><?= gardena_t('EINST.SICH_TTS_HINWEIS') ?></div>
<?php /* X-3 (1.2.13): dieselbe Pruefung wie das Zurueckspielen; nur Namen,
   nie Werte. Die Sicherung wird trotzdem vollstaendig geliefert. */
$g_altwerte = gardena_rueckspiel_altwerte();
if ($g_altwerte) { ?>
<div class="sm-alert sm-warn"><b><?= gardena_e(sprintf(gardena_t('EINST.SICH_NICHT_RUECK'), implode(', ', $g_altwerte))) ?></b></div>
<?php } ?>
<?php /* Die Legende fuer diese Reihe steht oben im Reiter (1.2.11, O9). */ ?>
<div class="sm-knopfreihe">
  <!-- ZWEI GETRENNTE Formulare. Das Sichern schickt einen Download und ruft
       exit auf; das Zurueckspielen braucht enctype="multipart/form-data".
       Wer beides in ein Formular legt, bekommt entweder keinen Upload oder
       einen Download, der das Speichern verschluckt. -->
  <form action="index.php" method="post">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <input data-role="none" type="hidden" name="formtoken" value="<?= gardena_e($gformmerkmal) ?>">
    <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="gardena_sichern" value="1"><?= gardena_t('EINST.K_SICHERN') ?></button>
  </form>
  <form action="index.php" method="post" enctype="multipart/form-data">
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <input data-role="none" type="hidden" name="formtoken" value="<?= gardena_e($gformmerkmal) ?>">
    <input data-role="none" type="file" name="gardena_sicherung" accept=".json">
    <?= sicherung_haken_zeile(gardena_sicherung_beschreibung()) ?>
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="gardena_zurueck" value="1"><?= gardena_t('EINST.K_ZURUECK') ?></button>
  </form>
</div>
</div>

<!-- ================= Reiter: Schaubild ================= -->
<div class="sm-seite<?= gaktiv('tab-schaubild') ?>" id="tab-schaubild">
<h2><?= gardena_t('SCHAUBILD.REITER') ?></h2>
<?= schaubild_reiter_html($g_sb, $g_sb_felder($gformmerkmal)) ?>
</div>

<!-- ================= Reiter: MQTT (eigener Reiter seit 1.1.6, Hausstandard) ================= -->
<div class="sm-seite<?= gaktiv('tab-mqtt') ?>" id="tab-mqtt">
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="formtoken" value="<?= gardena_e($gformmerkmal) ?>">
<input data-role="none" type="hidden" name="mqtt_save" value="1">
<input data-role="none" type="hidden" name="activetab" value="tab-mqtt">
<h2><?= gardena_t('EINST.H_MQTT') ?></h2>
<?php if (gard_hs_autostart() === false) { ?><div class="sm-alert sm-warn"><b>MQTT:</b> <?php echo gardena_t('EINST.W_AUTOSTART'); ?></div><?php } ?>
<div class="sm-row">
    <div>
        <label><?= gardena_t('EINST.MQTT_VERSAND') ?></label>
        <?php $g_w = gfeld('mqtt', 'mqtt_enabled', $gc['MQTT_ENABLED'] == '1' ? '1' : '0'); ?>
        <select data-role="none" name="mqtt_enabled"<?= gmark('mqtt', 'mqtt_enabled') ?>>
            <option value="1"<?= $g_w === '1' ? ' selected' : '' ?>><?= gardena_t('EINST.MQTT_EMPFOHLEN') ?></option>
            <option value="0"<?= $g_w === '0' ? ' selected' : '' ?>><?= gardena_t('ALLG.AUS') ?></option>
        </select>
    </div>
    <div>
        <label><?= gardena_t('EINST.MQTT_TOPIC') ?></label>
        <input data-role="none" type="text" name="mqtt_topic" value="<?= gardena_e(gfeld('mqtt', 'mqtt_topic', $gc['MQTT_TOPIC'])) ?>" placeholder="gardena"<?= gmark('mqtt', 'mqtt_topic') ?>>
    </div>
</div>
<div class="sm-small"><?= gardena_t('EINST.MQTT_FORMAT') ?><br><?= gardena_t('EINST.MQTT_ZEICHEN') ?></div>
<?php /* Gruppe 5 / MQTT (1.2.21, Entwurf ga 3.3): die beiden Haken der Befehlsbruecke, ab Werk aus. Das
   versteckte Feld davor traegt die 0, wenn der Haken fehlt. */ ?>
<div class="sm-feld">
  <input data-role="none" type="hidden" name="befehle_mqtt_ein" value="0">
  <label style="font-weight:400;"><input data-role="none" type="checkbox" name="befehle_mqtt_ein" value="1"<?= gfeld('mqtt', 'befehle_mqtt_ein', $gc['BEFEHLE_MQTT_EIN']) === '1' ? ' checked' : '' ?><?= gmark('mqtt', 'befehle_mqtt_ein') ?>>
    <?= gardena_e(gardena_t('BEFEHL.HAKEN_EIN')) ?></label>
  <div class="sm-hilfe"><?= gardena_t('BEFEHL.HAKEN_HILFE') ?></div>
<?php if ((string) $gc['MQTT_ENABLED'] !== '1') { ?>
  <div class="sm-hilfe"><?= gardena_t('BEFEHL.HAKEN_MQTT_AUS') ?></div>
<?php } ?>
</div>
<div class="sm-feld">
  <input data-role="none" type="hidden" name="befehle_mqtt_steuern" value="0">
  <label style="font-weight:400;"><input data-role="none" type="checkbox" name="befehle_mqtt_steuern" value="1"<?= gfeld('mqtt', 'befehle_mqtt_steuern', $gc['BEFEHLE_MQTT_STEUERN']) === '1' ? ' checked' : '' ?><?= gmark('mqtt', 'befehle_mqtt_steuern') ?>>
    <?= gardena_e(gardena_t('BEFEHL.HAKEN_STEUERN')) ?></label>
  <div class="sm-hilfe"><?= gardena_t('BEFEHL.HAKEN_STEUERN_HILFE') ?></div>
</div>

<div class="sm-legende">
<span><i class="sm-punkt sm-b-aktion"></i> <?= gardena_t('LEGENDE.AKTION') ?></span>
</div>
<?php /* Nur "Speichern": dieser Knopf testet keine Verbindung. Bis 1.2.7
   trug er dieselbe Aufschrift wie der Knopf der Einstellungen. */ ?>
<button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= gardena_t('ALLG.SPEICHERN_NUR') ?></button>
</form>

<h2><?= gardena_t('MQTT.H_ABO') ?></h2>
<div class="sm-alert sm-warn"><?= gardena_abo_text() ?></div>
<div class="sm-mono"><?= gardena_e(gardena_mqtt_thema((string) $gc['MQTT_TOPIC'])) ?>/#</div>

<h2><?= gardena_t('MQTT.H_THEMEN') ?></h2>
<?php
/* Die Tabelle entsteht aus dem Geraete-Abbild, also aus der letzten echten
 * Antwort - nichts ist geraten. Die Themen werden mit derselben Funktion
 * gebaut, die der Dienst benutzt. */
$gthemen_liste = array();
$gthemen_aus = gardena_ausgenommen($gc);
if (!empty($gcache['locations']) && is_array($gcache['locations'])) {
    foreach ($gcache['locations'] as $gl) {
        if (empty($gl['devices']) || !is_array($gl['devices'])) { continue; }
        foreach ($gl['devices'] as $gid => $gd) {
            if (!is_array($gd) || empty($gd['services']) || !is_array($gd['services'])) { continue; }
            $gn = (isset($gd['name']) && $gd['name'] !== '') ? (string) $gd['name'] : (string) $gid;
            /* Ausgenommene Geraete sendet der Dienst nicht - also stehen sie
             * hier auch nicht. Bis 1.2.7 versprach die Tabelle ihre Themen
             * (Regeln/07: Themenliste in BEIDE Richtungen gegen den Sendecode);
             * die Vorlagen liessen sie seit 1.2.6 schon weg. */
            if (in_array($gn, $gthemen_aus, true) || in_array((string) $gid, $gthemen_aus, true)) { continue; }
            foreach ($gd['services'] as $gt => $gattrs) {
                if (!is_array($gattrs)) { continue; }
                /* Seit 1.2.19 (E4) mit den Zahlenfeldern - dieselbe Funktion wie der Sender. */
                foreach (gardena_mit_zahlen($gt, $gattrs) as $ga => $gv) {
                    if ($ga === '_service_id' || !is_array($gv) || !array_key_exists('value', $gv)) { continue; }
                    /* Seit 1.2.11 (M1) geht ein Wert, den die Wolke ohne Inhalt
                     * liefert, ueber MQTT als "-" hinaus - er steht deshalb auch
                     * hier, mit "-" als letztem Wert. Bis 1.2.10 wurde er gar
                     * nicht gesendet und fehlte hier folgerichtig. */
                    $gthemen_liste[] = array(
                        gardena_wert_thema((string) $gc['MQTT_TOPIC'], $gn, $gt, $ga),
                        $gn, $gt, $ga,
                        gardena_wert_fehlt($gv['value']) ? '-'
                            : (is_array($gv['value']) ? gardena_t('MQTT.FELD') : (string) $gv['value']),
                        gardena_retain($gn, $gt, $ga));
                }
            }
        }
    }
}
if (!$gthemen_liste) { ?>
<div class="sm-alert sm-info"><?= gardena_t('MQTT.THEMEN_KEIN_ABBILD') ?></div>
<?php } else { ?>
<?php
/* Die Zeilen des Lebenszeichens - dieselben Namen, die
 * gardena_lebenszeichen() sendet, in derselben Reihenfolge. */
$glz_zeilen = array('ok' => 'MQTT.Z_OK', 'zeitstempel' => 'MQTT.Z_ZEIT', 'werte' => 'MQTT.Z_WERTE',
                    'fehler' => 'MQTT.Z_FEHLER', 'ts' => 'MQTT.Z_TS', 'zaehler' => 'MQTT.Z_ZAEHLER');
/* Gezaehlt, nicht behauptet: bis 1.2.7 stand hier "alle retained" - fuer
 * die vier Themen des Lebenszeichens falsch, seit 1.2.6. Die Spalte
 * "retained" liest dieselbe Tabelle wie der Sender (gardena_retain). */
$gn_retained = 0;
foreach ($gthemen_liste as $gz) { if ($gz[5]) { $gn_retained++; } }
?>
<div class="sm-small"><?= gardena_e(sprintf(gardena_t('MQTT.THEMEN_ANZAHL'),
    count($gthemen_liste) + count($glz_zeilen) + 1, $gn_retained)) ?></div>
<table class="sm-tbl">
<tr><th><?= gardena_t('MQTT.SP_THEMA') ?></th><th><?= gardena_t('MQTT.SP_BEDEUTUNG') ?></th><th><?= gardena_t('MQTT.SP_LETZTER') ?></th><th><?= gardena_t('MQTT.SP_RETAINED') ?></th></tr>
<?php foreach ($gthemen_liste as $gz) { ?>
<tr><td><span class="sm-mono"><?= gardena_e($gz[0]) ?></span></td><td><?= gardena_e($gz[3] . ' — ' . $gz[1] . ' (' . $gz[2] . ')') ?></td><td><?= gardena_e($gz[4]) ?></td><td><?= gardena_t($gz[5] ? 'ALLG.JA_KURZ' : 'ALLG.NEIN_KURZ') ?></td></tr>
<?php } ?>
<?php foreach ($glz_zeilen as $glz_name => $glz_text) { ?>
<tr><td><span class="sm-mono"><?= gardena_e(gardena_wert_thema((string) $gc['MQTT_TOPIC'], 'Plugin', 'STATUS', $glz_name)) ?></span></td><td colspan="2"><?= gardena_t($glz_text) ?></td><td><?= gardena_t(gardena_retain('Plugin', 'STATUS', $glz_name) ? 'ALLG.JA_KURZ' : 'ALLG.NEIN_KURZ') ?></td></tr>
<?php } ?>
<?php /* Gruppe 5 / MQTT (1.2.21): das Lebenszeichen der Befehlsbruecke (bb_status_senden(), nie retained). */ ?>
<tr><td><span class="sm-mono"><?= gardena_e(gardena_mqtt_basis($gc)) ?>/status/befehle</span></td><td colspan="2"><?= gardena_e(gardena_t('BEFEHL.TH_STATUS')) ?></td><td><?= gardena_t('ALLG.NEIN_KURZ') ?></td></tr>
</table>
<?php } ?>
</div>

<!-- ================= Reiter: Geraete ================= -->
<div class="sm-seite<?= gaktiv('tab-devices') ?>" id="tab-devices">
<h2><?= gardena_t('GERAETE.H') ?><?= !empty($gcache['updated']) ? ' (' . gardena_t('GERAETE.LETZTER_ABRUF') . ' ' . gardena_e($gcache['updated']) . ')' : '' ?></h2>
<?php /* Gruppe 5 / MQTT (1.2.21, Entwurf ga E17): ein Geraet namens "befehl" oder "status" veroeffentlicht neben
   den Befehlen bzw. dem Lebenszeichen der Befehlsbruecke - nur warnen, nicht umbenennen. */
foreach (gardena_abbild_geraete($gcache) as $g_wg) {
    $g_wt = gardena_mqtt_thema($g_wg[1]);
    if ($g_wt === 'befehl' || $g_wt === 'status') { ?>
<div class="sm-alert sm-warn"><?= gardena_e(sprintf(gardena_t('GERAETE.W_NAME'), $g_wg[1], gardena_mqtt_basis($gc), $g_wt)) ?></div>
<?php }
} ?>
<?php if (empty($gcache['locations']) || !is_array($gcache['locations'])) { ?>
<div class="sm-alert sm-info"><?= gardena_t('GERAETE.KEINE_DATEN') ?></div>
<?php } else { foreach ($gcache['locations'] as $gloc) {
    if (!is_array($gloc) || empty($gloc['devices']) || !is_array($gloc['devices'])) { continue; } ?>
<p><b><?= gardena_e(isset($gloc['name']) ? $gloc['name'] : '?') ?></b></p>
<table class="sm-tbl">
<tr><th><?= gardena_t('GERAETE.SP_GERAET') ?></th><th><?= gardena_t('GERAETE.SP_THEMA') ?></th><th><?= gardena_t('GERAETE.SP_SERVICES') ?></th><th><?= gardena_t('GERAETE.SP_STATUS') ?></th><th><?= gardena_t('GERAETE.SP_AKKU') ?></th><th><?= gardena_t('GERAETE.SP_STAND') ?></th></tr>
<?php foreach ($gloc['devices'] as $gdevid => $gdev) {
    if (!is_array($gdev)) { continue; }
    $gname = isset($gdev['name']) && $gdev['name'] !== '' ? (string) $gdev['name'] : (string) $gdevid;
    $gsvcs = (isset($gdev['services']) && is_array($gdev['services'])) ? implode(', ', array_keys($gdev['services'])) : '';
    $gstate = isset($gdev['services']['COMMON']['rfLinkState']['value']) ? $gdev['services']['COMMON']['rfLinkState']['value'] : '';
    $gbatt = isset($gdev['services']['COMMON']['batteryLevel']['value']) ? $gdev['services']['COMMON']['batteryLevel']['value'] . ' %' : '';
    /* Unter welchem Namen kommt das Geraet beim Miniserver an? Der Anwender
     * vergibt den Namen in der Gardena-App frei; im MQTT-Thema sind nur
     * Buchstaben, Ziffern, _ und - zulaessig, alles andere wird
     * umgeschrieben. Wer das nicht sieht, sucht seinen "Mähroboter" im
     * Broker vergeblich. */
    $gthema = gardena_mqtt_thema((string) $gc['MQTT_TOPIC'] . '/' . $gname);
?>
<?php
    /* Der Zeitstempel der Wolke, nicht der des Abrufs: er sagt, wie alt die
     * Angabe des Geraetes selbst ist. Steht keiner da, bleibt die Zelle leer
     * - eine erfundene Zeit waere schlimmer als keine. */
    $gstamp = '';
    foreach (array('COMMON', 'MOWER', 'VALVE', 'SENSOR') as $gsv) {
        foreach (array('rfLinkState', 'batteryLevel', 'activity', 'state') as $ga2) {
            if (!empty($gdev['services'][$gsv][$ga2]['timestamp'])) {
                $gstamp = (string) $gdev['services'][$gsv][$ga2]['timestamp'];
                break 2;
            }
        }
    }
    if ($gstamp !== '') {
        $gt2 = strtotime($gstamp);
        $gstamp = ($gt2 !== false) ? date('d.m.Y H:i', $gt2) : $gstamp;
    }
?>
<tr><td><?= gardena_e($gname) ?></td><td><span class="sm-mono"><?= gardena_e($gthema) ?></span><?= gardena_name_umgeschrieben($gname) ? '<div class="sm-small">' . gardena_e(gardena_t('GERAETE.UMGESCHRIEBEN')) . '</div>' : '' ?></td><td><?= gardena_e($gsvcs) ?></td><td><?= gardena_e($gstate) ?></td><td><?= gardena_e($gbatt) ?></td><td><?= gardena_e($gstamp) ?></td></tr>
<?php } ?>
</table>
<?php } } ?>
</div>

<!-- ================= Reiter: Einbindung in Loxone ================= -->
<div class="sm-seite<?= gaktiv('tab-loxone') ?>" id="tab-loxone">
<h2><?= gardena_t('LOX.H') ?></h2>

<?php /* Gruppe 5 / MQTT (1.2.21; Entwurf ga 2.5 und 3.3, Bauvorschrift Gruppe 1 Nachtrag 2): MQTT ist der Weg des
   LoxBerry-Plugins Musterprojekts. Schritt 1 MQTT einschalten, Schritt 2 das Gateway nach seiner Fassung (V1: das Plugin
   traegt sein Abo selbst ein; V2 und "nicht feststellbar": Hakenliste aus gardena_mqtt_namen()), Schritt 3 die
   Namenstabelle (KEINE Importvorlage fuer Werte - der Knopf "Vorlage fuer Loxone Config erzeugen" ist entfallen, E9),
   Schritt 4 die Befehle ueber die Befehlsbruecke (gardena_befehle_tabelle(), Vorlage "Gardena MQTT-Befehle"), Schritt 5
   die Ausfallerkennung am Lebenszeichen Plugin/STATUS/zaehler (Tmc 1500 s, E7), Schritt 6 die Musterseiten, Schritt 7
   die Gegenprobe. UDP-Weg und HTTP-Befehle (bis 1.2.20 die Wege dieses Reiters) stehen zugeklappt darunter. */
$gm_basis = gardena_mqtt_basis($gc);
$gm_fassung = gardena_gateway_fassung();
$gm_namen = gardena_mqtt_namen($gcache, $gc);
$gm_haken = array();
$gm_weitere = array();
foreach ($gm_namen as $gm_z) {
    if ($gm_z['haken']) { $gm_haken[] = $gm_z; } else { $gm_weitere[] = $gm_z; }
}
$gm_bt = gardena_befehle_tabelle($gcache, $gc);
$gm_bliste = gardena_befehle_liste();
$gm_tabelle = function ($zeilen) { ?>
<div class="sm-breit"><table class="sm-tbl">
<tr><th style="width:34px;">#</th><th><?= gardena_e(gardena_t('LOX.M_T_THEMA')) ?></th><th><?= gardena_e(gardena_t('LOX.M_T_NAME')) ?></th><th><?= gardena_e(gardena_t('LOX.M_T_BEDEUTUNG')) ?></th><th><?= gardena_e(gardena_t('LOX.M_T_NONCACHED')) ?></th></tr>
<?php foreach ($zeilen as $gm_i => $gm_z) { ?>
<tr><td><?= (int) $gm_i + 1 ?></td><td><span class="sm-mono"><?= gardena_e($gm_z['thema']) ?></span></td><td><span class="sm-mono"><?= gardena_e($gm_z['name']) ?></span></td><td><?= gardena_e($gm_z['bedeutung']) ?></td><td><?= gardena_e(gardena_t(!empty($gm_z['noncached']) ? 'LOX.M_NC_JA' : 'LOX.M_NC_NEIN')) ?></td></tr>
<?php } ?>
</table></div>
<?php }; ?>
<div class="sm-step"><b>1.</b> <?= gardena_t('LOX.M_S1') ?>
<?php if ((string) $gc['MQTT_ENABLED'] !== '1') { ?>
<div class="sm-alert sm-err"><?= gardena_t('LOX.M_S1_AUS') ?></div>
<?php } ?>
</div>
<div class="sm-step"><b>2.</b> <?= gardena_t('LOX.M_S2') ?>
  <div class="sm-pre"><?= gardena_e($gm_basis) ?>/#</div>
<?php if ($gm_fassung <= 1) { /* V1 oder nicht feststellbar: das Abo (gardena_abo_text(), wie im Reiter MQTT) */ ?>
  <div class="sm-hilfe"><?= gardena_abo_text() ?></div>
<?php } ?>
<?php if ($gm_fassung !== 1) { /* V2 oder nicht feststellbar: die Hakenliste, aufgeklappt */ ?>
<div class="sm-hinweis"><?= sprintf(gardena_t('LOX.M_S2_V2'), '<span class="sm-mono">' . gardena_e($gm_basis) . '</span>') ?></div>
<details open><summary><?= gardena_e(sprintf(gardena_t('LOX.M_HAKEN_AUF'), count($gm_haken))) ?></summary>
<?php $gm_tabelle($gm_haken); ?>
</details>
<details><summary><?= gardena_e(sprintf(gardena_t('LOX.M_WEITERE'), count($gm_weitere))) ?></summary>
<?php $gm_tabelle($gm_weitere); ?>
</details>
<p class="sm-hilfe"><?= gardena_t('LOX.M_NONCACHED') ?></p>
<?php } ?>
<p class="sm-hilfe"><?= gardena_t('LOX.M_RECONNECT') ?></p>
<p class="sm-hilfe"><?= gardena_t('LOX.M_V1_BEFEHLE') ?></p>
</div>

<div class="sm-step"><b>3.</b> <?= gardena_t('LOX.M_S3') ?>
<?php if (!gardena_abbild_geraete($gcache)) { ?>
<div class="sm-alert sm-info"><?= gardena_t('LOX.M_S3_LEER') ?></div>
<?php } ?>
<div class="sm-breit"><table class="sm-tbl">
<tr><th style="width:34px;">#</th><th><?= gardena_e(gardena_t('LOX.M_T_NAME')) ?></th><th><?= gardena_e(gardena_t('LOX.M_T_GERAET')) ?></th><th><?= gardena_e(gardena_t('LOX.M_T_BEDEUTUNG')) ?></th><th><?= gardena_e(gardena_t('LOX.M_T_BEREICH')) ?></th><th><?= gardena_e(gardena_t('LOX.M_T_FEHLWERT')) ?></th><th><?= gardena_e(gardena_t('LOX.M_T_ART')) ?></th><th><?= gardena_e(gardena_t('LOX.M_T_MUSTER')) ?></th></tr>
<?php foreach ($gm_namen as $gm_i => $gm_z) { ?>
<tr><td><?= (int) $gm_i + 1 ?></td><td><span class="sm-mono"><?= gardena_e($gm_z['name']) ?></span> <button data-role="none" type="button" class="sm-kopie" data-kopie="<?= gardena_e($gm_z['name']) ?>"><?= gardena_e(gardena_t('LOX.M_KOPIEREN')) ?></button></td><td><?= gardena_e($gm_z['geraet'] . ' (' . $gm_z['dienst'] . ')') ?></td><td><?= gardena_e($gm_z['bedeutung']) ?></td><td><?= gardena_e($gm_z['bereich']) ?></td><td><?= $gm_z['fehlwert'] === null ? '&ndash;' : gardena_e($gm_z['fehlwert']) ?></td><td><?= gardena_e(gardena_t($gm_z['zahl'] ? 'LOX.M_ZAHL' : 'LOX.M_TEXT')) ?></td><td><?= gardena_t($gm_z['im_muster'] ? 'ALLG.JA_KURZ' : 'ALLG.NEIN_KURZ') ?></td></tr>
<?php } ?>
</table></div>
<p class="sm-hilfe"><?= gardena_t('LOX.M_S3_DIGITAL') ?></p>
<p class="sm-hilfe"><?= gardena_t('LOX.M_S3_FEHLWERT') ?></p>
<p class="sm-hilfe"><?= gardena_t('LOX.M_S3_RECHTE') ?></p>
<p class="sm-hilfe"><?= gardena_t('LOX.M_S3_MUSTER') ?></p>
<p class="sm-hilfe"><?= gardena_t('LOX.M_S3_PRAEFIX') ?></p>
<script>
(function () {
    document.querySelectorAll('.sm-kopie').forEach(function (k) {
        k.addEventListener('click', function () {
            var n = k.getAttribute('data-kopie');
            var fertig = function () { k.textContent = <?= json_encode(gardena_t('LOX.M_KOPIERT')) ?>; };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(n).then(fertig);
            } else {
                var f = document.createElement('textarea');
                f.value = n; document.body.appendChild(f); f.select();
                try { document.execCommand('copy'); fertig(); } catch (e) {}
                document.body.removeChild(f);
            }
        });
    });
})();
</script>
</div>

<div class="sm-step"><b>4.</b> <?= gardena_t('LOX.M_S4') ?>
<?php if ($gm_bliste === null) { ?>
<div class="sm-warnung"><?= gardena_t('LOX.M_S4_KEINE') ?></div>
<?php } else { ?>
<?php if ($gm_bt['beispiel']) { ?>
<div class="sm-alert sm-info"><?= gardena_t('LOX.M_S4_BEISPIEL') ?></div>
<?php } ?>
<?php
/* Wertebereich je Aktion aus der Tabelle der Bruecke (bb_liste(): EINE Quelle mit der Pruefung). */
$gm_wb = array();
foreach ($gm_bliste['befehle'] as $gm_b) {
    $gm_a = preg_replace('#^\{geraet\}/#', '', $gm_b['name']);
    if ($gm_b['art'] === 'ganz') {
        $gm_wb[$gm_a] = sprintf(gardena_t('BEFEHL.W_MINUTEN'), (int) $gm_b['max']);
    } elseif ($gm_b['art'] === 'auswahl') {
        $gm_wb[$gm_a] = implode(' | ', $gm_b['werte']);
    } else {
        $gm_wb[$gm_a] = gardena_t('BEFEHL.W_PULS');
    }
}
$gm_kennung = false; ?>
<div class="sm-breit"><table class="sm-tbl">
<tr><th><?= gardena_e(gardena_t('BEFEHL.T_GERAET')) ?></th><th><?= gardena_e(gardena_t('BEFEHL.T_TEIL')) ?></th><th><?= gardena_e(gardena_t('BEFEHL.T_AKTION')) ?></th><th><?= gardena_e(gardena_t('BEFEHL.T_WERT')) ?></th><th><?= gardena_e(gardena_t('BEFEHL.T_LOXONE')) ?></th><th><?= gardena_e(gardena_t('BEFEHL.T_SPERRE')) ?></th></tr>
<?php foreach ($gm_bt['zeilen'] as $gm_z) {
    if ($gm_z['kennung']) { $gm_kennung = true; } ?>
<tr><td><?= gardena_e($gm_z['geraet']) ?></td><td><span class="sm-mono"><?= gardena_e($gm_z['teil']) ?></span><?= $gm_z['kennung'] ? ' *' : '' ?></td><td><?= gardena_e($gm_z['titel']) ?></td><td><?= gardena_e(isset($gm_wb[$gm_z['aktion']]) ? $gm_wb[$gm_z['aktion']] : '') ?></td><td><span class="sm-mono"><?= gardena_e($gm_z['loxone']) ?></span></td><td><?= (int) $gm_z['sperre'] ?> s</td></tr>
<?php } ?>
</table></div>
<?php if ($gm_kennung) { ?>
<p class="sm-hilfe"><?= gardena_t('LOX.M_S4_KENNUNG') ?></p>
<?php } ?>
<p class="sm-hilfe"><?= sprintf(gardena_t('LOX.M_S4_ABRUF'), '<span class="sm-mono">publish ' . gardena_e($gm_basis) . '/befehl/abruf 1</span>') ?></p>
<p class="sm-hilfe"><?= gardena_e(gardena_t('BEFEHL.T_QUITTUNG')) ?>: <span class="sm-mono"><?= gardena_e($gm_basis) ?>/befehl/…/quittung</span> – <?= gardena_e(gardena_t('BEFEHL.Q_AUSGEFUEHRT')) ?></p>
<p class="sm-hilfe"><?= gardena_t('LOX.M_S4_SPERRE') ?></p>
<p class="sm-hilfe"><?= gardena_t('LOX.M_S4_VERLUST') ?></p>
<p class="sm-hilfe"><?= gardena_t('LOX.M_S4_NICHTS') ?></p>
<p class="sm-hilfe"><?= gardena_t('LOX.BEWAESSERUNG') ?></p>
<?php if (!$gm_bt['beispiel']) { ?>
<div class="sm-legende"><span><i class="sm-punkt sm-b-technik"></i> <?= gardena_t('LEGENDE.TECHNIK') ?></span></div>
<div class="sm-knopfreihe">
<form action="index.php" method="post" style="margin:0;">
<input data-role="none" type="hidden" name="formtoken" value="<?= gardena_e($gformmerkmal) ?>">
  <input data-role="none" type="hidden" name="activetab" value="tab-loxone">
  <input data-role="none" type="hidden" name="vorlage" value="mq">
  <button data-role="none" class="sm-btn sm-b-technik" type="submit"><?= gardena_e(gardena_t('BEFEHL.K_VORLAGE')) ?></button>
</form>
</div>
<?php } ?>
<p class="sm-hilfe"><?= gardena_t('LOX.M_S4_VORLAGE') ?></p>
<?php } ?>
</div>

<div class="sm-step"><b>5.</b> <?= sprintf(gardena_t('LOX.M_S5'),
    '<span class="sm-mono">' . gardena_e(gardena_wert_eingang($gm_basis, 'Plugin', 'STATUS', 'zaehler')) . '</span>',
    '<span class="sm-mono">' . gardena_e(gardena_wert_eingang($gm_basis, 'Plugin', 'STATUS', 'ok')) . '</span>') ?></div>

<div class="sm-step"><b>6. <?= gardena_t('LOX.H_BAUSTEINE') ?></b>
<div class="sm-small"><?= gardena_t('LOX.BAUSTEINE_TEXT') ?></div>
<?php
/**
 * Die Baustein-Seiten (Welle Bild 20, 1.2.19; Hausherr 11.10.2026: Vollausstattung, ein absoluter Laie soll das
 * Maximum leicht uebernehmen koennen; Entwurf Welle 20 ga, E1-E17). VIER Seiten aus dem LoxBerry-Plugins
 * Musterprojekt, dort in Loxone Config gebaut und verbunden (Musterprojekt/baustein_listen.txt, Abschnitte
 * "GARDENA smart system" 29, "... Maehroboter" 26, "... Ventil" 16, "... Sensor und Steckdose" 23 Zeilen,
 * wortgleich). Je Tabellenzeile EIN Sprachschluessel BAUSTEIN.Z<seite>_<nn> = "Typ | Name | Parameter |
 * Eingaenge" ohne Auszeichnung; jede Zelle und jeder Satz wird maskiert ausgegeben. Zeilen mit Prozentzeichen
 * tragen es verdoppelt (%%) und gehen durch sprintf().
 *
 * Bis 1.2.18 stand hier EINE Liste mit 15 Zeilen: Alter ueber eine Formel mit "Ihr Zeit-Baustein" (den gibt es
 * im Muster nicht; je nach Zeitbasis um 1,23 Milliarden falsch), zwei Vergleicher ohne Verzoegerung, Befehle mit
 * erfundenen Namen statt der Vorlagentitel.
 *
 * Gruppe 5 / MQTT (1.2.21): Virtuelle Eingaenge mit den Namen des Gateways statt der HTTP-Vorlage, Befehle am
 * gemeinsamen Ausgang "LoxBerry MQTT-Gateway" (Namensquelle 'mq': "GARDENA smart system: <Geraet> <Aktion>";
 * der Befehl steht in der Zeile als %s und kommt aus gardena_befehl_loxone() - Basisthema und Geraetename).
 *
 * DIE NAMEN WERDEN GERECHNET, NICHT ABGESCHRIEBEN: die zweite Angabe je Zeile ist die Namensquelle - 'gw' =
 * Gateway-Name eines Eingangs (gardena_wert_eingang() mit Basisthema und Geraetenamen, wie die Vorlage), 'bf' =
 * Titel eines Befehls der Steuervorlage (Geraetename + gardena_vo_titel()). Geraetenamen: je Art das erste
 * Geraet des Abbilds (ausgenommene Geraete zaehlen nicht, die Vorlage laesst sie weg); ohne Abbild bzw. ohne
 * Geraet dieser Art die Beispielnamen des Musterprojekts - mit dem Werksthema steht dann genau die Liste da.
 */
function gardena_bausteinseiten($cfg, $namen)
{
    /* Gruppe 5 / MQTT (1.2.21): $cfg und $namen (gardena_bs_geraete()) fuer die Befehle am Ausgang "LoxBerry
     * MQTT-Gateway" - der Befehl steht als %s in der Zeile und folgt Basisthema und Geraetename
     * (gardena_befehl_loxone()). Zeilen mit Prozentzeichen tragen es verdoppelt und gehen durch sprintf(). */
    return array(
        array('kopf' => "GARDENA smart system", 'bild' => 'einbindung_loxone.png',
              'arten' => array('MOWER', 'VALVE', 'SENSOR', 'POWER_SOCKET'),
              'schritte' => array(
                  sprintf(gardena_t('BAUSTEIN.S1_SCHRITT1'), gardena_t('REITER.EINSTELLUNGEN'), gardena_t('EINST.PLUGIN_AKTIV'), gardena_t('REITER.TEST'), gardena_t('TEST.K_ABRUF'), gardena_t('REITER.GERAETE')),
                  sprintf(gardena_t('BAUSTEIN.S1_SCHRITT2'), gardena_t('REITER.LOXONE')),
                  sprintf(gardena_t('BAUSTEIN.S1_SCHRITT3'), gardena_t('REITER.LOXONE')),
                  gardena_t('BAUSTEIN.S1_SCHRITT4'),
                  gardena_t('BAUSTEIN.S1_SCHRITT5'),
                  gardena_t('BAUSTEIN.S1_SCHRITT6')),
              'zeilen' => array(
                  array(gardena_t('BAUSTEIN.Z1_01'), array('gw', 'Plugin', 'STATUS', 'zaehler')),
                  array(gardena_t('BAUSTEIN.Z1_02'), array('gw', 'Plugin', 'STATUS', 'ok')),
                  array(gardena_t('BAUSTEIN.Z1_03'), array('gw', 'Plugin', 'STATUS', 'werte')),
                  array(gardena_t('BAUSTEIN.Z1_04'), array('gw', 'Plugin', 'STATUS', 'fehler')),
                  array(gardena_t('BAUSTEIN.Z1_05'), null),
                  array(gardena_t('BAUSTEIN.Z1_06'), null),
                  array(gardena_t('BAUSTEIN.Z1_07'), null),
                  array(gardena_t('BAUSTEIN.Z1_08'), null),
                  array(gardena_t('BAUSTEIN.Z1_09'), null),
                  array(gardena_t('BAUSTEIN.Z1_10'), null),
                  array(gardena_t('BAUSTEIN.Z1_11'), null),
                  array(gardena_t('BAUSTEIN.Z1_12'), array('gw', 'MOWER', 'COMMON', 'online')),
                  array(gardena_t('BAUSTEIN.Z1_13'), array('gw', 'VALVE', 'COMMON', 'online')),
                  array(gardena_t('BAUSTEIN.Z1_14'), array('gw', 'SENSOR', 'COMMON', 'online')),
                  array(gardena_t('BAUSTEIN.Z1_15'), array('gw', 'POWER_SOCKET', 'COMMON', 'online')),
                  array(gardena_t('BAUSTEIN.Z1_16'), null),
                  array(gardena_t('BAUSTEIN.Z1_17'), null),
                  array(gardena_t('BAUSTEIN.Z1_18'), null),
                  array(gardena_t('BAUSTEIN.Z1_19'), null),
                  array(sprintf(gardena_t('BAUSTEIN.Z1_20')), array('gw', 'VALVE', 'COMMON', 'batteryLevel')),
                  array(sprintf(gardena_t('BAUSTEIN.Z1_21')), array('gw', 'SENSOR', 'COMMON', 'batteryLevel')),
                  array(gardena_t('BAUSTEIN.Z1_22'), null),
                  array(gardena_t('BAUSTEIN.Z1_23'), null),
                  array(gardena_t('BAUSTEIN.Z1_24'), null),
                  array(sprintf(gardena_t('BAUSTEIN.Z1_25')), array('gw', 'MOWER', 'COMMON', 'rfLinkLevel')),
                  array(sprintf(gardena_t('BAUSTEIN.Z1_26')), array('gw', 'VALVE', 'COMMON', 'rfLinkLevel')),
                  array(sprintf(gardena_t('BAUSTEIN.Z1_27')), array('gw', 'SENSOR', 'COMMON', 'rfLinkLevel')),
                  array(sprintf(gardena_t('BAUSTEIN.Z1_28')), array('gw', 'POWER_SOCKET', 'COMMON', 'rfLinkLevel')),
                  array(sprintf(gardena_t('BAUSTEIN.Z1_29')), null)),
              'hinweise' => array(
                  sprintf(gardena_t('BAUSTEIN.S1_H1'), gardena_t('EINST.PLUGIN_AKTIV')),
                  gardena_t('BAUSTEIN.S1_H2'),
                  gardena_t('BAUSTEIN.S1_H3'),
                  sprintf(gardena_t('BAUSTEIN.S1_H4'), gardena_t('REITER.EINSTELLUNGEN'), gardena_t('EINST.UDP_VERSAND')),
                  sprintf(gardena_t('BAUSTEIN.S1_H5'), gardena_t('REITER.MQTT')))),
        array('kopf' => "GARDENA smart system M\u{e4}hroboter", 'bild' => 'einbindung_loxone_maehroboter.png',
              'arten' => array('MOWER'),
              'schritte' => array(
                  sprintf(gardena_t('BAUSTEIN.S2_SCHRITT1'), gardena_t('REITER.MQTT'), gardena_t('REITER.LOXONE')),
                  gardena_t('BAUSTEIN.S2_SCHRITT2'),
                  gardena_t('BAUSTEIN.S2_SCHRITT3'),
                  gardena_t('BAUSTEIN.S2_SCHRITT4')),
              'zeilen' => array(
                  array(gardena_t('BAUSTEIN.Z2_01'), array('gw', 'MOWER', 'MOWER', 'maeht')),
                  array(gardena_t('BAUSTEIN.Z2_02'), array('gw', 'MOWER', 'MOWER', 'station')),
                  array(gardena_t('BAUSTEIN.Z2_03'), array('gw', 'MOWER', 'MOWER', 'stoerung')),
                  array(sprintf(gardena_t('BAUSTEIN.Z2_04')), array('gw', 'MOWER', 'COMMON', 'batteryLevel')),
                  array(gardena_t('BAUSTEIN.Z2_05'), array('gw', 'MOWER', 'MOWER', 'operatingHours')),
                  array(gardena_t('BAUSTEIN.Z2_06'), array('gw', 'MOWER', 'MOWER', 'activity')),
                  array(gardena_t('BAUSTEIN.Z2_07'), array('gw', 'MOWER', 'MOWER', 'lastErrorCode')),
                  array(sprintf(gardena_t('BAUSTEIN.Z2_08')), null),
                  array(gardena_t('BAUSTEIN.Z2_09'), null),
                  array(gardena_t('BAUSTEIN.Z2_10'), null),
                  array(gardena_t('BAUSTEIN.Z2_11'), null),
                  array(sprintf(gardena_t('BAUSTEIN.Z2_12'), gardena_befehl_loxone($cfg, $namen['MOWER'], 'maehen', '60')), array('mq', 'MOWER', 'maehen', '60')),
                  array(gardena_t('BAUSTEIN.Z2_13'), null),
                  array(gardena_t('BAUSTEIN.Z2_14'), null),
                  array(sprintf(gardena_t('BAUSTEIN.Z2_15'), gardena_befehl_loxone($cfg, $namen['MOWER'], 'betrieb', 'parken')), array('mq', 'MOWER', 'betrieb', 'parken')),
                  array(gardena_t('BAUSTEIN.Z2_16'), null),
                  array(gardena_t('BAUSTEIN.Z2_17'), null),
                  array(gardena_t('BAUSTEIN.Z2_18'), null),
                  array(gardena_t('BAUSTEIN.Z2_19'), null),
                  array(gardena_t('BAUSTEIN.Z2_20'), null),
                  array(gardena_t('BAUSTEIN.Z2_21'), null),
                  array(gardena_t('BAUSTEIN.Z2_22'), null),
                  array(sprintf(gardena_t('BAUSTEIN.Z2_23'), gardena_befehl_loxone($cfg, $namen['MOWER'], 'betrieb', 'parken_dauerhaft')), array('mq', 'MOWER', 'betrieb', 'parken_dauerhaft')),
                  array(gardena_t('BAUSTEIN.Z2_24'), null),
                  array(sprintf(gardena_t('BAUSTEIN.Z2_25'), gardena_befehl_loxone($cfg, $namen['MOWER'], 'betrieb', 'zeitplan')), array('mq', 'MOWER', 'betrieb', 'zeitplan')),
                  array(gardena_t('BAUSTEIN.Z2_26'), null)),
              'hinweise' => array(
                  gardena_t('BAUSTEIN.S2_H1'),
                  gardena_t('BAUSTEIN.S2_H2'),
                  gardena_t('BAUSTEIN.S2_H3'),
                  gardena_t('BAUSTEIN.S2_H4'))),
        array('kopf' => "GARDENA smart system Ventil", 'bild' => 'einbindung_loxone_ventil.png',
              'arten' => array('VALVE'),
              'schritte' => array(
                  gardena_t('BAUSTEIN.S3_SCHRITT1'),
                  gardena_t('BAUSTEIN.S3_SCHRITT2'),
                  gardena_t('BAUSTEIN.S3_SCHRITT3')),
              'zeilen' => array(
                  array(gardena_t('BAUSTEIN.Z3_01'), array('gw', 'VALVE', 'VALVE', 'offen')),
                  array(gardena_t('BAUSTEIN.Z3_02'), array('gw', 'VALVE', 'VALVE', 'stoerung')),
                  array(gardena_t('BAUSTEIN.Z3_03'), array('gw', 'VALVE', 'VALVE', 'activity')),
                  array(gardena_t('BAUSTEIN.Z3_04'), null),
                  array(sprintf(gardena_t('BAUSTEIN.Z3_05'), gardena_befehl_loxone($cfg, $namen['VALVE'], 'bewaessern', '30')), array('mq', 'VALVE', 'bewaessern', '30')),
                  array(gardena_t('BAUSTEIN.Z3_06'), null),
                  array(sprintf(gardena_t('BAUSTEIN.Z3_07'), gardena_befehl_loxone($cfg, $namen['VALVE'], 'stoppen', '1')), array('mq', 'VALVE', 'stoppen', '1')),
                  array(gardena_t('BAUSTEIN.Z3_08'), null),
                  array(gardena_t('BAUSTEIN.Z3_09'), null),
                  array(gardena_t('BAUSTEIN.Z3_10'), null),
                  array(gardena_t('BAUSTEIN.Z3_11'), null),
                  array(sprintf(gardena_t('BAUSTEIN.Z3_12'), gardena_befehl_loxone($cfg, $namen['VALVE'], 'zeitplan', 'aussetzen')), array('mq', 'VALVE', 'zeitplan', 'aussetzen')),
                  array(sprintf(gardena_t('BAUSTEIN.Z3_13'), gardena_befehl_loxone($cfg, $namen['VALVE'], 'zeitplan', 'fortsetzen')), array('mq', 'VALVE', 'zeitplan', 'fortsetzen')),
                  array(gardena_t('BAUSTEIN.Z3_14'), null),
                  array(gardena_t('BAUSTEIN.Z3_15'), null),
                  array(gardena_t('BAUSTEIN.Z3_16'), null)),
              'hinweise' => array(
                  gardena_t('BAUSTEIN.S3_H1'),
                  gardena_t('BAUSTEIN.S3_H2'),
                  gardena_t('BAUSTEIN.S3_H3'),
                  sprintf(gardena_t('BAUSTEIN.S3_H4'), gardena_t('REITER.EINSTELLUNGEN'), gardena_t('EINST.H_VENTIL')),
                  gardena_t('BAUSTEIN.S3_H5'))),
        array('kopf' => "GARDENA smart system Sensor und Steckdose", 'bild' => 'einbindung_loxone_sensor_steckdose.png',
              'arten' => array('SENSOR', 'POWER_SOCKET'),
              'schritte' => array(
                  gardena_t('BAUSTEIN.S4_SCHRITT1'),
                  gardena_t('BAUSTEIN.S4_SCHRITT2'),
                  gardena_t('BAUSTEIN.S4_SCHRITT3')),
              'zeilen' => array(
                  array(sprintf(gardena_t('BAUSTEIN.Z4_01')), array('gw', 'SENSOR', 'SENSOR', 'soilHumidity')),
                  array(gardena_t('BAUSTEIN.Z4_02'), array('gw', 'SENSOR', 'SENSOR', 'soilTemperature')),
                  array(gardena_t('BAUSTEIN.Z4_03'), array('gw', 'SENSOR', 'SENSOR', 'ambientTemperature')),
                  array(gardena_t('BAUSTEIN.Z4_04'), array('gw', 'SENSOR', 'SENSOR', 'lightIntensity')),
                  array(sprintf(gardena_t('BAUSTEIN.Z4_05')), null),
                  array(gardena_t('BAUSTEIN.Z4_06'), null),
                  array(gardena_t('BAUSTEIN.Z4_07'), null),
                  array(gardena_t('BAUSTEIN.Z4_08'), null),
                  array(gardena_t('BAUSTEIN.Z4_09'), null),
                  array(gardena_t('BAUSTEIN.Z4_10'), null),
                  array(gardena_t('BAUSTEIN.Z4_11'), null),
                  array(gardena_t('BAUSTEIN.Z4_12'), array('gw', 'POWER_SOCKET', 'POWER_SOCKET', 'an')),
                  array(gardena_t('BAUSTEIN.Z4_13'), array('gw', 'POWER_SOCKET', 'POWER_SOCKET', 'stoerung')),
                  array(gardena_t('BAUSTEIN.Z4_14'), array('gw', 'POWER_SOCKET', 'POWER_SOCKET', 'activity')),
                  array(gardena_t('BAUSTEIN.Z4_15'), null),
                  array(gardena_t('BAUSTEIN.Z4_16'), null),
                  array(sprintf(gardena_t('BAUSTEIN.Z4_17'), gardena_befehl_loxone($cfg, $namen['POWER_SOCKET'], 'schalten', 'dauerhaft')), array('mq', 'POWER_SOCKET', 'schalten', 'dauerhaft')),
                  array(sprintf(gardena_t('BAUSTEIN.Z4_18'), gardena_befehl_loxone($cfg, $namen['POWER_SOCKET'], 'schalten', 'aus')), array('mq', 'POWER_SOCKET', 'schalten', 'aus')),
                  array(gardena_t('BAUSTEIN.Z4_19'), null),
                  array(sprintf(gardena_t('BAUSTEIN.Z4_20'), gardena_befehl_loxone($cfg, $namen['POWER_SOCKET'], 'einschalten', '60')), array('mq', 'POWER_SOCKET', 'einschalten', '60')),
                  array(gardena_t('BAUSTEIN.Z4_21'), null),
                  array(gardena_t('BAUSTEIN.Z4_22'), null),
                  array(gardena_t('BAUSTEIN.Z4_23'), null)),
              'hinweise' => array(
                  gardena_t('BAUSTEIN.S4_H1'),
                  gardena_t('BAUSTEIN.S4_H2'),
                  gardena_t('BAUSTEIN.S4_H3'))),
    );
}

/** Geraetenamen je Art fuer die Baustein-Seiten: array('namen', 'fehlt' (Arten ohne Geraet), 'abbild'). */
function gardena_bs_geraete($cache, $ausgenommen)
{
    $namen = array('MOWER' => 'Maehroboter', 'VALVE' => 'Ventil Beet', 'SENSOR' => 'Sensor Beet', 'POWER_SOCKET' => 'Steckdose Teich');
    $gefunden = array();
    $abbild = false;
    if (is_array($cache) && !empty($cache['locations']) && is_array($cache['locations'])) {
        foreach ($cache['locations'] as $loc) {
            if (!is_array($loc) || empty($loc['devices']) || !is_array($loc['devices'])) { continue; }
            foreach ($loc['devices'] as $id => $dev) {
                if (!is_array($dev)) { continue; }
                $abbild = true;
                $name = (isset($dev['name']) && $dev['name'] !== '') ? (string) $dev['name'] : (string) $id;
                if (in_array($name, $ausgenommen, true) || in_array((string) $id, $ausgenommen, true)) { continue; }
                foreach (array_keys($namen) as $art) {
                    if (!isset($gefunden[$art]) && isset($dev['services'][$art]) && is_array($dev['services'][$art])) {
                        $gefunden[$art] = $name;
                    }
                }
            }
        }
    }
    $fehlt = array();
    foreach (array_keys($namen) as $art) {
        if (isset($gefunden[$art])) {
            $namen[$art] = $gefunden[$art];
        } elseif ($abbild) {
            $fehlt[] = $art;
        }
    }
    return array('namen' => $namen, 'fehlt' => $fehlt, 'abbild' => $abbild);
}

/** Der Name einer Tabellenzeile aus ihrer Namensquelle (siehe gardena_bausteinseiten()). */
function gardena_bs_name($name, $q, $topic, $namen)
{
    if (!is_array($q)) { return (string) $name; }
    if ($q[0] === 'gw') {
        return gardena_wert_eingang($topic, $q[1] === 'Plugin' ? 'Plugin' : $namen[$q[1]], $q[2], $q[3]);
    }
    if ($q[0] === 'mq') {
        /* Gruppe 5 / MQTT (1.2.21): Befehl am gemeinsamen Ausgang "LoxBerry MQTT-Gateway" - Titel wie im
         * Musterprojekt "GARDENA smart system: <Geraet> <Aktion>" (gardena_mq_befehle()). */
        $mq = gardena_mq_befehle();
        foreach ($mq[$q[1]] as $b) {
            if ($b[0] === $q[2] && $b[1] === $q[3]) { return 'GARDENA smart system: ' . $namen[$q[1]] . ' ' . $b[2]; }
        }
        return 'GARDENA smart system: ' . $namen[$q[1]] . ' ' . $q[2];
    }
    $t = gardena_vo_titel();
    return $namen[$q[1]] . ' ' . (isset($t[$q[2]][$q[3]]) ? $t[$q[2]][$q[3]] : $q[3]);
}

$gbs_g = gardena_bs_geraete($gcache, gardena_ausgenommen($gc));
$gbs_topic = ((string) $gc['MQTT_TOPIC'] !== '') ? (string) $gc['MQTT_TOPIC'] : 'gardena';
if (!$gbs_g['abbild']) { ?>
<div class="sm-alert sm-info"><?= gardena_e(gardena_t('BAUSTEIN.OHNE_ABBILD')) ?></div>
<?php }
foreach (gardena_bausteinseiten($gc, $gbs_g['namen']) as $gbs) {
    $gbs_fehlt = array();
    foreach (array_intersect($gbs['arten'], $gbs_g['fehlt']) as $gbs_a) {
        $gbs_fehlt[] = gardena_t('BAUSTEIN.ART_' . $gbs_a);
    } ?>
<h4 class="sm-h4"><?= gardena_e($gbs['kopf']) ?></h4>
<?php if ($gbs_fehlt) { ?>
<div class="sm-alert sm-warn"><?= gardena_e(sprintf(gardena_t('BAUSTEIN.FEHLT_ART'), implode(', ', $gbs_fehlt))) ?></div>
<?php } ?>
<div class="sm-hinweis"><b><?= gardena_e(gardena_t('BAUSTEIN.SCHRITTE_TITEL')) ?></b>
<ol class="sm-schritte">
<?php foreach ($gbs['schritte'] as $gbs_x) { ?>
<li><?= gardena_e($gbs_x) ?></li>
<?php } ?>
</ol></div>
<table class="sm-tbl">
<tr><th>#</th><th><?= gardena_t('LOX.S_BAUSTEIN') ?></th><th><?= gardena_t('LOX.S_NAME') ?></th><th><?= gardena_t('LOX.S_PARAMETER') ?></th><th><?= gardena_t('LOX.S_EINGAENGE') ?></th></tr>
<?php foreach ($gbs['zeilen'] as $gbs_i => $gbs_z) {
    $gbs_c = array_pad(explode(' | ', $gbs_z[0], 4), 4, ''); ?>
<tr><td><?= (int) $gbs_i + 1 ?></td><td><?= gardena_e($gbs_c[0]) ?></td><td><?= gardena_e(gardena_bs_name($gbs_c[1], $gbs_z[1], $gbs_topic, $gbs_g['namen'])) ?></td>
    <td><?= gardena_e($gbs_c[2]) ?></td><td><?= gardena_e($gbs_c[3]) ?></td></tr>
<?php } ?>
</table>
<div class="sm-warnung"><b><?= gardena_e(gardena_t('BAUSTEIN.HINWEISE_TITEL')) ?></b>
<ul class="sm-schritte">
<?php foreach ($gbs['hinweise'] as $gbs_x) { ?>
<li><?= gardena_e($gbs_x) ?></li>
<?php } ?>
</ul></div>
<figure class="sm-bild">
<img src="<?= gardena_e($gbs['bild']) ?>" alt="<?= gardena_e(gardena_t('LOX.BILD_ALT')) ?>" loading="lazy">
<figcaption><?= gardena_e(sprintf(gardena_t('LOX.BILD_UNTERSCHRIFT'), $gbs['kopf'])) ?></figcaption>
</figure>
<div class="sm-hilfe"><?= gardena_t('LOX.MUSTERPROJEKT') ?></div>
<?php } ?>
<div class="sm-small"><b><?= gardena_t('LOX.ZU_NAMEN') ?></b> <?= gardena_t('LOX.ZU_NAMEN_TEXT') ?></div>
<div class="sm-small"><b><?= gardena_t('LOX.ZU_ZAHLEN') ?></b> <?= gardena_t('LOX.ZU_ZAHLEN_TEXT') ?></div>
<div class="sm-small"><b><?= gardena_t('LOX.ZU_9') ?></b> <?= gardena_t('LOX.ZU_9_TEXT') ?></div>
<div class="sm-small"><b><?= gardena_t('LOX.ZU_ANSAGE') ?></b> <?= gardena_t('LOX.ZU_ANSAGE_TEXT') ?></div>
</div>

<div class="sm-step"><b>7.</b> <?= sprintf(gardena_t('LOX.M_S7'),
    '<span class="sm-mono">' . gardena_e(gardena_wert_eingang(gardena_mqtt_basis($gc), 'Plugin', 'STATUS', 'zaehler')) . '</span>') ?></div>

<div class="sm-step"><b><?= gardena_t('LOX.H_LEERE_WERTE') ?></b><br>
<?= gardena_t('LOX.LEERE_WERTE') ?>
</div>

<div class="sm-step"><b><?= gardena_t('LOX.H_AUSFALL') ?></b><br>
<?= gardena_t('LOX.AUSFALL') ?>
</div>

<?php /* Gruppe 5 / MQTT (1.2.21): UDP-Weg und HTTP-Befehle (bis 1.2.20 die Wege dieses Plugins) fuer bestehende
         Anlagen, zugeklappt; Inhalt wie bis 1.2.20, ohne den Knopf der MQTT-Eingangsvorlage (E9). */ ?>
<details class="sm-step"><summary><b><?= gardena_e(gardena_t('LOX.H_HTTP')) ?></b></summary>
<p class="sm-hilfe"><?= gardena_t('LOX.HTTP_ERKLAERUNG') ?></p>
<div class="sm-step"><b><?= gardena_t('LOX.H_EMPFANG') ?></b><br>
<?= sprintf(gardena_t('LOX.EMPFANG'), (int) $gc['UDPPORT'], gardena_e($gc['MQTT_TOPIC'])) ?>
</div>

<div class="sm-step"><b><?= gardena_t('LOX.H_SENDEN') ?></b><br>
<?= gardena_t('LOX.SENDEN') ?>
<div class="sm-mono">/plugins/<?= $gpl ?>/index.php?action=command<?= $gtokenurl ?>&amp;device=NAME&amp;type=MOWER_CONTROL&amp;cmd=START_SECONDS_TO_OVERRIDE&amp;seconds=3600</div>
<div class="sm-mono">/plugins/<?= $gpl ?>/index.php?action=command<?= $gtokenurl ?>&amp;device=NAME&amp;type=MOWER_CONTROL&amp;cmd=PARK_UNTIL_NEXT_TASK</div>
<div class="sm-mono">/plugins/<?= $gpl ?>/index.php?action=command<?= $gtokenurl ?>&amp;device=NAME&amp;type=VALVE_CONTROL&amp;cmd=START_SECONDS_TO_OVERRIDE&amp;seconds=1800</div>
</div>

<h3 class="sm-h3"><?= gardena_t('LOX.H_VORLAGE') ?></h3>
<div class="sm-hinweis"><?= gardena_t('LOX.H_VORLAGE_TEXT') ?> <?= gardena_t('LOX.H_VORLAGE_TEXT2') ?></div>
<?php if (!is_file($gcachefile)) { ?>
<div class="sm-alert sm-warn"><?= gardena_t('LOX.VORLAGE_KEIN_ABBILD') ?></div>
<?php } else { ?>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-technik"></i> <?= gardena_t('LEGENDE.TECHNIK') ?></span>
</div>
<div class="sm-knopfreihe" style="margin-bottom:14px;">
<form action="index.php" method="post" style="margin:0;">
<input data-role="none" type="hidden" name="formtoken" value="<?= gardena_e($gformmerkmal) ?>">
  <input data-role="none" type="hidden" name="vorlage" value="udp">
  <button data-role="none" class="sm-btn sm-b-technik" type="submit"><?= gardena_t('LOX.K_VORLAGE_UDP') ?></button>
</form>
<form action="index.php" method="post" style="margin:0;">
<input data-role="none" type="hidden" name="formtoken" value="<?= gardena_e($gformmerkmal) ?>">
  <input data-role="none" type="hidden" name="vorlage" value="vo">
  <button data-role="none" class="sm-btn sm-b-technik" type="submit"><?= gardena_t('LOX.K_VORLAGE_VO') ?></button>
</form>
</div>
<div class="sm-small"><?= gardena_t('LOX.VORLAGE_ADRESSE') ?></div>
<?php } ?>

<div class="sm-step"><b><?= gardena_t('LOX.H_BEFEHLE') ?></b>
<table class="sm-tbl">
<tr><th><?= gardena_t('LOX.SP_TYP') ?></th><th><?= gardena_t('LOX.SP_CMD') ?></th><th><?= gardena_t('LOX.SP_BEDEUTUNG') ?></th></tr>
<?php /* Aus gardena_befehle() erzeugt (1.2.11, O6) - derselben Liste, gegen
   die der Endpunkt prueft; bis 1.2.10 von Hand geschrieben, ohne den
   Ausschaltbefehl der Steckdose. */
$gb_texte = gardena_befehl_texte();
foreach (gardena_befehle() as $gb_typ => $gb_cmds) {
    $gb_erste = true;
    foreach ($gb_cmds as $gb_cmd) { ?>
<tr><?php if ($gb_erste) { ?><td rowspan="<?= count($gb_cmds) ?>"><span class="sm-mono"><?= gardena_e($gb_typ) ?></span></td><?php } ?><td><span class="sm-mono"><?= gardena_e($gb_cmd) ?></span></td><td><?= isset($gb_texte[$gb_typ][$gb_cmd]) ? gardena_t('LOX.' . $gb_texte[$gb_typ][$gb_cmd]) : '' ?></td></tr>
<?php $gb_erste = false; }
} ?>
</table>
<div class="sm-small"><?= sprintf(gardena_t('LOX.SEKUNDEN_HINWEIS'),
    (int) (gardena_sekunden_grenze('VALVE_CONTROL') / 3600), (int) (gardena_sekunden_grenze('MOWER_CONTROL') / 3600)) ?></div>
<div class="sm-small"><?= gardena_t('LOX.BREMSEN') ?></div>
</div>
<div class="sm-step"><b><?= gardena_t('LOX.H_SICHER') ?></b><br>
<?= gardena_t('LOX.SICHER') ?>
</div>
</details>
</div>

<!-- ================= Reiter: Test ================= -->
<div class="sm-seite<?= gaktiv('tab-test') ?>" id="tab-test">
<h2><?= gardena_t('REITER.TEST') ?></h2>

<?php
/* Die Selbstpruefung laeuft bei jedem Aufruf der Seite. Sie liest nur -
 * kein API-Aufruf, kein Versand, kein Schreiben. */
$gpruef = gardena_selbstpruefung($gc, $gconfigfile, $gcachefile, $gcache, $gbindir, $lbpconfigdir, $gordner,
                                  $g_tab === 'tab-test');
?>
<h3 class="sm-h3"><?= gardena_t('TEST.H_PRUEFUNG') ?></h3>
<div class="sm-alert <?= $gpruef['kreuze'] ? 'sm-err' : 'sm-ok' ?>"><b><?=
    gardena_e(sprintf(gardena_t($gpruef['kreuze'] ? 'TEST.ZUSAMMEN_FEHL' : 'TEST.ZUSAMMEN_OK'),
                      $gpruef['gut'], $gpruef['gesamt'], $gpruef['kreuze'])) ?></b></div>
<table class="sm-tbl">
<tr><th style="width:2.2em;"></th><th><?= gardena_t('TEST.SP_FRAGE') ?></th><th><?= gardena_t('TEST.SP_ANTWORT') ?></th></tr>
<?php foreach ($gpruef['zeilen'] as $gz) {
    $gk = ($gz['stand'] === 1) ? 'sm-ja' : (($gz['stand'] === 0) ? 'sm-hm' : 'sm-nein');
    $gzeichen = ($gz['stand'] === 1) ? '&#10003;' : (($gz['stand'] === 0) ? '&#8226;' : '&#10007;');
    if (isset($gz['uhr'])) { $gk = ''; $gzeichen = uhr_zeichen($gz['uhr']); }   // Uhrmodul (Frage 95)
?>
<tr><td class="<?= $gk ?>"><?= $gzeichen ?></td><td><?= gardena_e($gz['frage']) ?></td><td><?= gardena_e($gz['antwort']) ?></td></tr>
<?php } ?>
</table>
<div class="sm-small"><?= gardena_t('TEST.PRUEFUNG_HINWEIS') ?></div>

<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i> <?= gardena_t('LEGENDE.LESEN') ?></span>
<span><i class="sm-punkt sm-b-technik"></i> <?= gardena_t('LEGENDE.TECHNIK') ?></span>
<span><i class="sm-punkt sm-b-aktion"></i> <?= gardena_t('LEGENDE.AKTION') ?></span>
</div>

<h3 class="sm-h3"><?= gardena_t('TEST.H_ANSEHEN') ?></h3>
<div class="sm-knopfreihe">
<a class="sm-btn sm-b-lesen" href="/plugins/<?= $gpl ?>/index.php?selftest=1<?= $gtokenurl ?>" target="_blank"><?= gardena_t('TEST.K_SELFTEST') ?></a>
<a class="sm-btn sm-b-lesen" href="/plugins/<?= $gpl ?>/index.php?action=list<?= $gtokenurl ?>" target="_blank"><?= gardena_t('TEST.K_LISTE') ?></a>
<a class="sm-btn sm-b-lesen" href="/plugins/<?= $gpl ?>/index.php" target="_blank"><?= gardena_t('TEST.K_UEBERSICHT') ?></a>
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="formtoken" value="<?= gardena_e($gformmerkmal) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-test">
    <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="roh_anzeigen" value="1"><?= gardena_t('TEST.K_ROH') ?></button>
</form>
</div>
<div class="sm-small"><?= gardena_t('TEST.SELFTEST_HINWEIS') ?></div>
<div class="sm-small"><?= gardena_t('TEST.ROH_HINWEIS') ?></div>
<?php if ($groh !== '') { ?>
<h3 class="sm-h3"><?= gardena_t('TEST.H_ROH') ?></h3>
<pre class="sm-pre"><?= gardena_e($groh) ?></pre>
<?php } ?>

<h3 class="sm-h3"><?= gardena_t('TEST.H_TECHNIK') ?></h3>
<div class="sm-knopfreihe">
<a class="sm-btn sm-b-technik" href="/admin/system/logmanager.cgi?package=<?= $gpl ?>" target="_blank"><?= gardena_t('TEST.K_LOGS') ?></a>
</div>

<h3 class="sm-h3"><?= gardena_t('TEST.H_AKTION') ?></h3>
<div class="sm-knopfreihe">
<a class="sm-btn sm-b-aktion" href="/plugins/<?= $gpl ?>/index.php?action=refresh<?= $gtokenurl ?>" target="_blank"><?= gardena_t('TEST.K_ABRUF') ?></a>
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="formtoken" value="<?= gardena_e($gformmerkmal) ?>">
    <input data-role="none" type="hidden" name="activetab" value="tab-test">
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="ansage_test" value="1"><?= gardena_t('TEST.K_ANSAGE_TEST') ?></button>
<?php /* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): je weiteres Ziel ein Knopf "Testansage an Ziel n (Geraet (Plugin))";
   ohne weitere Ziele nichts. */
if (ga_mit_zielen()) { echo ansage_testknoepfe_html(gardena_tts_aus_cfg($gc), ga_ansage_k(), array('klasse' => 'sm-btn sm-b-aktion')); } ?>
</form>
<?= gardena_ansage_lage_html() ?>
</div>
<div class="sm-small"><?= gardena_t('TEST.ABRUF_HINWEIS') ?></div>
<div class="sm-small"><?= gardena_t('TEST.ANSAGE_TEST_HINWEIS') ?></div>
</div>

<!-- ================= Reiter: Protokoll ================= -->
<div class="sm-seite<?= gaktiv('tab-log') ?>" id="tab-log">
<h2><?= gardena_t('LOG.H') ?></h2>
<?php
/*
 * Seit 1.2.8 zeigt der Reiter die EINE Protokolldatei des Plugins.
 *
 * Bis 1.2.7 stand hier LBWeb::loglist_html(): die Liste der Dateien, die das
 * SDK je Lauf neu anlegte - zwoelf je Stunde, und wegen loglevel -1 stand in
 * keiner eine Meldung (gemessen am Geraet, 17.09.2026). Der Satz darunter
 * versprach, die Ausfuehrlichkeit stelle der Log-Manager ein; dieses Plugin
 * hat keinen Loglevel-Waehler.
 *
 * Daneben, wenn vorhanden, die Zeilen des Endpunkts und die des Cron-Rahmens
 * (der schreibt nur, wenn gardenaMain.php mit einem Fehler endet).
 */
$glog_neben = array();
// cron.err seit 1.2.11 (I7): liegt nicht unter *.log und wird deshalb von der
// Logwartung nicht weggeraeumt; gardena_cron.log bis 1.2.10, falls noch da.
foreach (array('gardena_endpunkt.log' => 'LOG.ENDPUNKT', 'cron.err' => 'LOG.CRON',
               'gardena_cron.log' => 'LOG.CRON_ALT') as $gldatei => $gltext) {
    $glpfad = $lbplogdir . '/' . $gldatei;
    if (is_file($glpfad)) {
        $glz = array_slice(array_reverse(file($glpfad, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: array()), 0, 100);
        if ($glz) { $glog_neben[$gltext] = array($glpfad, $glz); }
    }
}
?>
<div class="sm-small"><?= gardena_t('LOG.TEXT') ?></div>
<div class="sm-alert sm-info"><?= gardena_t('LOG.RAMDISK') ?></div>
<div class="sm-small"><?= gardena_t('LOG.DATEI') ?> <span class="sm-mono"><?= gardena_e($glogfile) ?></span></div>
<?php if ($gloglines) { ?>
<div class="sm-log"><?= gardena_e(implode("\n", $gloglines)) ?></div>
<?php } else { ?>
<div class="sm-alert sm-info"><?= gardena_t('LOG.LEER') ?></div>
<?php } ?>
<?php foreach ($glog_neben as $gltext => $gln) { ?>
<h3 class="sm-h3"><?= gardena_t($gltext) ?></h3>
<div class="sm-small"><?= gardena_t('LOG.DATEI') ?> <span class="sm-mono"><?= gardena_e($gln[0]) ?></span></div>
<div class="sm-log"><?= gardena_e(implode("\n", $gln[1])) ?></div>
<?php } ?>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-aktion"></i> <?= gardena_t('LEGENDE.AKTION') ?></span>
</div>
<div class="sm-knopfreihe">
<form action="index.php" method="post">
<input data-role="none" type="hidden" name="formtoken" value="<?= gardena_e($gformmerkmal) ?>">
    <input data-role="none" type="hidden" name="clearlog" value="1">
    <input data-role="none" type="hidden" name="activetab" value="tab-log">
    <?php /* Orange, nicht rot: Rot ist im Hausstandard nicht vorgesehen -
       es liest sich als Warnung vor einer Gefahr, und ein geleertes
       Protokoll ist keine. Die Farbe sagt nur: dieser Knopf veraendert etwas. */ ?>
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= gardena_t('LOG.LEEREN') ?></button>
</form>
</div>
</div>

</div>
<script>
(function () {
    var tabs = document.querySelectorAll('.sm-tab');
    function activate(id) {
        tabs.forEach(function (t) { t.classList.toggle('sm-active', t.dataset.pane === id); });
        document.querySelectorAll('.sm-seite').forEach(function (p) { p.classList.toggle('sm-active', p.id === id); });
        document.querySelectorAll('input[name="activetab"]').forEach(function (f) { f.value = id; });
    }
    tabs.forEach(function (t) {
        t.addEventListener('click', function (ev) {
            // Ohne JavaScript folgt der Browser dem href, und der Server
            // liefert den richtigen Reiter. Mit JavaScript geht es schneller
            // ohne Neuladen - deshalb hier den Verweis abfangen.
            ev.preventDefault();
            activate(t.dataset.pane);
        });
    });
    activate(<?= json_encode($g_tab) ?>);
})();
</script>
<script src="beschriftung.js?v=<?= (int) @filemtime(__DIR__ . '/beschriftung.js') ?>" defer></script>
<?php
LBWeb::lbfooter();
