<?php

$server   = "SERVIDOR";
$database = "NOMBRE_BASE";
$user     = "USUARIO";
$pwd      = "PASSWORD";
$port     = 4900;

if (!WDConnect($server, $database, $user, $pwd, $port)) {
    die("Error al conectar a HFSQL: ". WDGetError());
}

$query = "SELECT * FROM clientes";

$result = WDSQLExec($query);

if ($result === 0) {
    die("Error en consulta: " . WDGetError());
}

echo "<pre>";

if (WDSQLFirst($result)) {
    do {
        $id   = WDSQLCol($result, 1);  
        $name = WDSQLCol($result, 2);

        echo "$id - $name\n";

    } while (WDSQLNext($result));
}

echo "</pre>";

WDClose();
?>
