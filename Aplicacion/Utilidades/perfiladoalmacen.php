<?php
require_once __DIR__ . '/../../Configuracion/basedatos.php';

// Guarda el perfilado de cada usuario (tabla tbperfilado) y busca perfiles parecidos
// comparando sus preferencias en porcentaje (p. ej. {"Salsa": 0.6, "Rock": 0.4}).
class PerfiladoAlmacen
{
    private $conexion;
    private $tipo;

    public function __construct($tipo)
    {
        $this->conexion = Basedatos::conectar();
        $this->tipo = $tipo;
    }

    // Probabilidad de cada etiqueta (género, tipo de comida...) en cada combinación día|franja, a partir de la
    // frecuencia ponderada de los eventos. Las combinaciones con pocos datos se acercan al promedio general del usuario.
    public static function probabilidades(array $eventos, array $dias, array $franjas, $campoEtiqueta, $pesoUniforme)
    {
        $pesoCombo = [];
        $pesoComboEtiqueta = [];
        $pesoEtiqueta = [];

        foreach ($eventos as $evento) {
            $peso = $pesoUniforme ? 1 : $evento['peso'];
            $clave = $evento['dia'] . '|' . $evento['franja'];
            $etiqueta = $evento[$campoEtiqueta];
            $pesoCombo[$clave] = ($pesoCombo[$clave] ?? 0) + $peso;
            $pesoComboEtiqueta[$clave][$etiqueta] = ($pesoComboEtiqueta[$clave][$etiqueta] ?? 0) + $peso;
            $pesoEtiqueta[$etiqueta] = ($pesoEtiqueta[$etiqueta] ?? 0) + $peso;
        }

        $total = array_sum($pesoEtiqueta);
        $suavizado = $total / max(1, count($eventos)); // equivale a "un evento promedio" de datos previos
        $prior = array_map(fn($p) => $p / $total, $pesoEtiqueta);

        $probPorCombo = [];
        foreach ($dias as $dia) {
            foreach ($franjas as $franja) {
                $clave = $dia . '|' . $franja;
                $probs = [];
                foreach ($prior as $etiqueta => $p) {
                    $probs[$etiqueta] = (($pesoComboEtiqueta[$clave][$etiqueta] ?? 0) + $suavizado * $p)
                        / (($pesoCombo[$clave] ?? 0) + $suavizado);
                }
                $probPorCombo[$clave] = $probs;
            }
        }
        return $probPorCombo;
    }

    // ['hashdatos', 'resultados', 'preferencias', ...extras] o null si no hay perfilado guardado.
    public function obtener($perfilId)
    {
        $stmt = $this->conexion->prepare(
            "SELECT tbperfiladohash, tbperfiladoresultados, tbperfiladopreferencias
             FROM tbperfilado WHERE tbperfilid = :perfilId AND tbperfiladotipo = :tipo"
        );
        $stmt->execute([':perfilId' => (int) $perfilId, ':tipo' => $this->tipo]);
        $fila = $stmt->fetch();

        if (!$fila) {
            return null;
        }

        $datos = json_decode($fila['tbperfiladoresultados'], true) ?: [];
        $datos['hashdatos'] = $fila['tbperfiladohash'];
        $datos['preferencias'] = json_decode($fila['tbperfiladopreferencias'], true) ?: [];
        return $datos;
    }

    // $datos: lo que se devolverá desde caché (resultados, totales...). $preferencias: etiqueta => peso.
    public function guardar($perfilId, $hashdatos, array $datos, array $preferencias)
    {
        $total = array_sum($preferencias);
        if ($total > 0) {
            $preferencias = array_map(fn($v) => round($v / $total, 6), $preferencias);
        }

        $stmt = $this->conexion->prepare(
            "INSERT INTO tbperfilado (tbperfilid, tbperfiladotipo, tbperfiladohash, tbperfiladoresultados, tbperfiladopreferencias, tbperfiladofecha)
             VALUES (:perfilId, :tipo, :hash, :resultados, :preferencias, NOW())
             ON DUPLICATE KEY UPDATE tbperfiladohash = VALUES(tbperfiladohash),
                 tbperfiladoresultados = VALUES(tbperfiladoresultados),
                 tbperfiladopreferencias = VALUES(tbperfiladopreferencias),
                 tbperfiladofecha = NOW()"
        );
        return $stmt->execute([
            ':perfilId' => (int) $perfilId,
            ':tipo' => $this->tipo,
            ':hash' => $hashdatos,
            ':resultados' => json_encode($datos, JSON_UNESCAPED_UNICODE),
            ':preferencias' => json_encode($preferencias, JSON_UNESCAPED_UNICODE)
        ]);
    }

    // Afinidad entre dos perfiles en este tipo (misma fórmula que buscarSimilares) y las etiquetas que comparten,
    // de la más fuerte a la más débil. null si alguno aún no tiene gustos calculados.
    public function comparar($perfilId, $otroId)
    {
        $propio = $this->obtener($perfilId);
        $otro = $this->obtener($otroId);
        if (empty($propio['preferencias']) || empty($otro['preferencias'])) {
            return null;
        }

        $comunes = [];
        foreach ($propio['preferencias'] as $etiqueta => $peso) {
            if (isset($otro['preferencias'][$etiqueta])) {
                $comunes[$etiqueta] = min($peso, $otro['preferencias'][$etiqueta]);
            }
        }
        arsort($comunes);
        // La afinidad suma todo, pero solo se nombran los gustos compartidos con algo de peso (1 % o más)
        $visibles = array_filter($comunes, fn($peso) => $peso >= 0.01);
        return ['score' => round(array_sum($comunes), 4), 'comunes' => array_map('strval', array_keys($visibles))];
    }

    // Perfiles con gustos más parecidos: score = porcentaje de preferencias en común (0 a 1).
    // shortcut: compara contra todos los perfilados en PHP; con miles de usuarios conviene precalcularlo en una tabla.
    public function buscarSimilares($perfilId, $limite = 5)
    {
        $propio = $this->obtener($perfilId);
        if ($propio === null || empty($propio['preferencias'])) {
            return [];
        }

        $stmt = $this->conexion->prepare(
            "SELECT tbperfilid, tbperfiladopreferencias FROM tbperfilado
             WHERE tbperfiladotipo = :tipo AND tbperfilid <> :perfilId"
        );
        $stmt->execute([':tipo' => $this->tipo, ':perfilId' => (int) $perfilId]);

        $similares = [];
        foreach ($stmt->fetchAll() as $fila) {
            $otras = json_decode($fila['tbperfiladopreferencias'], true) ?: [];
            $score = 0.0;
            foreach ($propio['preferencias'] as $etiqueta => $peso) {
                $score += min($peso, $otras[$etiqueta] ?? 0);
            }
            if ($score > 0) {
                $similares[] = ['tbperfilid' => (int) $fila['tbperfilid'], 'score' => round($score, 4)];
            }
        }

        usort($similares, fn($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($similares, 0, $limite);
    }
}
