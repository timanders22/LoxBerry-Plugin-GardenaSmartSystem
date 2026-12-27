<?php
/* Angaben fuer den Healthcheck (bin/healthcheck, gesund.php). */
return array(
    'name' => 'Gardena-Smart-System',
    'bibliothek' => 'bin/functions.inc.php',
    'lage' => 'gardena_gesund_lage',
    'takt' => array('cron.01min', 'cron.05min'),
    'konfig' => array('gardena.cfg' => '.backup.gardena.cfg'),
    'sdk' => true,
);
