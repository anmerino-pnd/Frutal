<?php
// ============================================
// CONFIGURACIÓN DEL SERVIDOR HFSQL
// ============================================
$servidor = "127.0.0.1";      // Servidor local
$puerto = 4900;               // Puerto HFSQL
$base_datos = "FrutalCopy";   // Tu base de datos
$usuario = "admin";           // Usuario
$password = "";     // Pon tu contraseña real aquí

$carpeta_salida = "exportaciones_hfsql";

// ============================================
// NO EDITES DEBAJO DE ESTA LÍNEA
// ============================================

echo "╔═══════════════════════════════════════╗\n";
echo "║  EXPORTADOR HFSQL SERVER → CSV/SQL   ║\n";
echo "╚═══════════════════════════════════════╝\n\n";

// Verificar extensión ODBC
if (!extension_loaded('odbc')) {
    die("❌ ERROR: La extensión ODBC no está habilitada en PHP\n");
}

echo "✅ Extensión ODBC habilitada\n";

// Crear carpeta de salida
if (!file_exists($carpeta_salida)) {
    mkdir($carpeta_salida, 0777, true);
    echo "✅ Carpeta creada: $carpeta_salida\n";
}

echo "🔗 Conectando a servidor HFSQL...\n";
echo "   Servidor: $servidor:$puerto\n";
echo "   Base de datos: $base_datos\n";
echo "   Usuario: $usuario\n\n";

// ============================================
// INTENTAR CONEXIÓN AL SERVIDOR
// ============================================

$dsn_options = [
    "Driver={HFSQL};Server=$servidor;Port=$puerto;Database=$base_datos;UID=$usuario;PWD=$password",
    "Driver={HyperFileSQL};Server=$servidor;Port=$puerto;Database=$base_datos;UID=$usuario;PWD=$password",
    "DRIVER={HFSQL};SERVER=$servidor;PORT=$puerto;DATABASE=$base_datos;UID=$usuario;PWD=$password",
    "Driver={HFSQL};Server=$servidor:$puerto;Database=$base_datos;UID=$usuario;PWD=$password",
];

$conn = null;
$driver_exitoso = null;

echo "🔍 Probando conexión...\n\n";

foreach ($dsn_options as $index => $dsn) {
    echo "Intento " . ($index + 1) . ": ";
    
    // Ocultar password en el mensaje
    $dsn_mostrar = preg_replace('/PWD=[^;]+/', 'PWD=****', $dsn);
    echo "$dsn_mostrar\n";
    
    $conn = @odbc_connect($dsn, "", "");
    
    if ($conn) {
        echo "   ✅ ¡CONEXIÓN EXITOSA!\n\n";
        $driver_exitoso = $dsn;
        break;
    } else {
        $error = odbc_errormsg();
        echo "   ❌ Falló";
        if ($error) {
            echo " - Error: $error";
        }
        echo "\n\n";
    }
}

if (!$conn) {
    die("❌ No se pudo conectar al servidor HFSQL\n\n" .
        "VERIFICA:\n" .
        "1. Que el servidor HFSQL esté corriendo (parece que sí)\n" .
        "2. Que el driver ODBC de HFSQL esté instalado\n" .
        "3. Intenta conectarte con HFSQL Control Center primero\n\n" .
        "SI NO FUNCIONA, usa el Plan B (exportar manualmente desde Control Center)\n");
}

// ============================================
// OBTENER LISTA DE TABLAS
// ============================================

echo "📊 Obteniendo lista de tablas...\n";

$tablas = [];

// Método 1: odbc_tables
$result_tables = @odbc_tables($conn);
if ($result_tables) {
    while ($row = odbc_fetch_array($result_tables)) {
        if ($row['TABLE_TYPE'] == 'TABLE') {
            $tablas[] = $row['TABLE_NAME'];
        }
    }
}

// Método 2: Si no funcionó, usar las tablas que viste en la captura
if (empty($tablas)) {
    echo "⚠️ Usando lista de tablas detectadas...\n";
    $tablas = [
        'ADM_Bitacora_Conteos',
        'ADM_Categorias',
        'ADM_Conceptos',
        'ADM_ConceptosEmpleados',
        'ADM_ConfiguracionProrrateado',
        'ADM_Conteos',
        'ADM_EstatusConteos',
        'ADM_GastosCorteY',
        'ADM_IngresosEgresos',
        'ADM_Prorrateos',
        'ADM_Prorrateos_Detalles',
        'ADM_SobrantesFaltantes',
        'ADM_Subcategorias',
        'Almacenes',
    ];
}

echo "✅ Tablas encontradas: " . count($tablas) . "\n\n";

foreach ($tablas as $tabla) {
    echo "  📋 $tabla\n";
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "INICIANDO EXPORTACIÓN\n";
echo str_repeat("=", 50) . "\n\n";

// ============================================
// EXPORTAR CADA TABLA
// ============================================

$archivo_sql = "$carpeta_salida/base_completa.sql";
$fp_sql = fopen($archivo_sql, 'w');
fwrite($fp_sql, "-- Base de datos HFSQL exportada\n");
fwrite($fp_sql, "-- Servidor: $servidor:$puerto\n");
fwrite($fp_sql, "-- Base de datos: $base_datos\n");
fwrite($fp_sql, "-- Fecha: " . date('Y-m-d H:i:s') . "\n");
fwrite($fp_sql, "-- Total de tablas: " . count($tablas) . "\n\n");

$total_registros = 0;
$tablas_exitosas = 0;

foreach ($tablas as $tabla) {
    echo "📦 Procesando: $tabla ... ";
    
    try {
        // Intentar diferentes formatos de query
        $queries = [
            "SELECT * FROM [$tabla]",
            "SELECT * FROM `$tabla`",
            "SELECT * FROM $tabla",
            "SELECT * FROM \"$tabla\"",
        ];
        
        $result = null;
        foreach ($queries as $query) {
            $result = @odbc_exec($conn, $query);
            if ($result) break;
        }
        
        if (!$result) {
            echo "❌ No se pudo consultar\n";
            continue;
        }
        
        // Obtener columnas
        $num_fields = odbc_num_fields($result);
        $columnas = [];
        for ($i = 1; $i <= $num_fields; $i++) {
            $columnas[] = odbc_field_name($result, $i);
        }
        
        if (empty($columnas)) {
            echo "❌ Sin columnas\n";
            continue;
        }
        
        // Leer todos los datos
        $datos = [];
        while ($row = odbc_fetch_array($result)) {
            $fila = [];
            foreach ($columnas as $col) {
                $fila[$col] = isset($row[$col]) ? $row[$col] : null;
            }
            $datos[] = $fila;
        }
        
        odbc_free_result($result);
        
        $num_registros = count($datos);
        
        // ===== GUARDAR CSV =====
        $csv_file = "$carpeta_salida/$tabla.csv";
        $fp = fopen($csv_file, 'w');
        fprintf($fp, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
        fputcsv($fp, $columnas);
        
        foreach ($datos as $registro) {
            $fila = [];
            foreach ($columnas as $col) {
                $fila[] = $registro[$col];
            }
            fputcsv($fp, $fila);
        }
        fclose($fp);
        
        // ===== GUARDAR JSON =====
        $json_file = "$carpeta_salida/$tabla.json";
        file_put_contents($json_file, json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // ===== AGREGAR A SQL =====
        fwrite($fp_sql, "\n-- ==========================================\n");
        fwrite($fp_sql, "-- Tabla: $tabla ($num_registros registros)\n");
        fwrite($fp_sql, "-- ==========================================\n\n");
        fwrite($fp_sql, "DROP TABLE IF EXISTS `$tabla`;\n");
        fwrite($fp_sql, "CREATE TABLE `$tabla` (\n");
        
        $cols_sql = [];
        foreach ($columnas as $col) {
            $cols_sql[] = "  `$col` TEXT";
        }
        fwrite($fp_sql, implode(",\n", $cols_sql));
        fwrite($fp_sql, "\n);\n\n");
        
        // INSERTs
        foreach ($datos as $registro) {
            $valores = [];
            foreach ($columnas as $col) {
                $val = $registro[$col];
                if ($val === null || $val === '') {
                    $valores[] = 'NULL';
                } else {
                    // Escapar caracteres especiales
                    $val_escaped = str_replace("'", "''", $val);
                    $valores[] = "'$val_escaped'";
                }
            }
            fwrite($fp_sql, "INSERT INTO `$tabla` VALUES (" . implode(', ', $valores) . ");\n");
        }
        
        fwrite($fp_sql, "\n");
        
        $total_registros += $num_registros;
        $tablas_exitosas++;
        
        echo "✅ $num_registros registros\n";
        
    } catch (Exception $e) {
        echo "❌ ERROR: " . $e->getMessage() . "\n";
    }
}

fclose($fp_sql);
odbc_close($conn);

// ============================================
// RESUMEN FINAL
// ============================================

echo "\n" . str_repeat("=", 50) . "\n";
echo "✅ EXPORTACIÓN COMPLETADA\n";
echo str_repeat("=", 50) . "\n\n";
echo "📊 Estadísticas:\n";
echo "   • Tablas procesadas: $tablas_exitosas de " . count($tablas) . "\n";
echo "   • Total de registros: $total_registros\n\n";
echo "📁 Archivos generados en: $carpeta_salida/\n";
echo "   • $tablas_exitosas archivos CSV\n";
echo "   • $tablas_exitosas archivos JSON\n";
echo "   • 1 archivo SQL completo\n\n";
echo "🎉 ¡Listo! Puedes compartir estos archivos con tu compañero de Mac\n";
?>