<?php
defined('ACCESO') or die('Acceso denegado');
function formatear_fecha(string $fecha): string
{
    $t = strtotime($fecha);
    return $t === false ? "Fecha inválida" : date("d/m/Y h:i A", $t);
}

function mostrar_errores(array $errores): void
{
    if (empty($errores)) {
        return;
    }
    echo '<ul class="eq04-errores" role="alert">';
    foreach ($errores as $error) {
        echo '<li>' . htmlspecialchars($error) . '</li>';
    }
    echo '</ul>';
}

// Hito #3: la paginación ya no recorta un arreglo en PHP (array_slice);
// calcula el LIMIT y el OFFSET que se envían a MySQL como ENTEROS.
// Ej.: 12 pedidos, 5 por página, página 3 -> limite 5, offset 10.
function calcular_paginacion(int $total, int $pagina, int $porPagina = 5): array
{
    $porPagina = max(1, $porPagina);
    $totalPaginas = max(1, (int) ceil($total / $porPagina));
    $pagina = min(max($pagina, 1), $totalPaginas);   // fuera de rango -> se ajusta

    return [
        "pagina"        => $pagina,
        "total_paginas" => $totalPaginas,
        "total"         => $total,
        "limite"        => $porPagina,
        "offset"        => ($pagina - 1) * $porPagina,
    ];
}

// Número de página pedido por GET (?pagina=N): solo enteros >= 1
function pagina_solicitada(): int
{
    return filter_input(INPUT_GET, "pagina", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]) ?: 1;
}

// Enlaces de paginación que conservan los filtros actuales en la URL
function mostrar_paginacion(string $pagina, array $parametros, array $pag): void
{
    if ($pag["total_paginas"] <= 1) {
        return;
    }
    $url = function (int $n) use ($pagina, $parametros): string {
        $query = http_build_query(array_filter($parametros, fn($v) => $v !== "") + ["pagina" => $n]);
        return htmlspecialchars($pagina . "?" . $query, ENT_QUOTES, 'UTF-8');
    };
    echo '<nav class="eq04-paginacion" aria-label="Paginación">';
    echo '<span>Página ' . $pag["pagina"] . ' de ' . $pag["total_paginas"] . ':</span>';
    if ($pag["pagina"] > 1) {
        echo '<a href="' . $url($pag["pagina"] - 1) . '" rel="prev">&laquo; Anterior</a>';
    }
    for ($i = 1; $i <= $pag["total_paginas"]; $i++) {
        echo $i === $pag["pagina"]
            ? '<strong aria-current="page">' . $i . '</strong>'
            : '<a href="' . $url($i) . '">' . $i . '</a>';
    }
    if ($pag["pagina"] < $pag["total_paginas"]) {
        echo '<a href="' . $url($pag["pagina"] + 1) . '" rel="next">Siguiente &raquo;</a>';
    }
    echo '</nav>';
}


// --- Funciones del Integrante 3 ---
function limpiar(string $valor): string
{
    return trim($valor);
}

function sanear(string $valor): string
{
    return htmlspecialchars(trim($valor), ENT_QUOTES, 'UTF-8');
}

function redirigir(string $destino): void
{
    header("Location: " . $destino);
    exit;
}

// --- Hito #3: mensajes de éxito/error que vienen de los procesar_*.php ---
// Muestra $_SESSION["mensaje"] y $_SESSION["errores"] una sola vez.
function mostrar_mensajes(): void
{
    if (!empty($_SESSION["mensaje"])) {
        echo '<p class="eq04-mensaje-exito" role="status">'
            . htmlspecialchars($_SESSION["mensaje"], ENT_QUOTES, 'UTF-8') . '</p>';
    }
    mostrar_errores($_SESSION["errores"] ?? []);
    unset($_SESSION["mensaje"], $_SESSION["errores"]);
}
