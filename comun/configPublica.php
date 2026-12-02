<?php
require_once __DIR__ . '/funciones.php';
// Solamente URLs. Las claves nunca se envían al navegador.
responder(['urls' => configuracion()['urls']]);
