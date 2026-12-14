<?php
require_once __DIR__ . '/../../Configuracion/configuracion.php';

// Clasifica un mensaje en un tema de interés (género musical, comida o deporte)
// contando las palabras clave de la tabla tbtemapalabra que aparecen en el texto.
class TemasModelo
{
    private static $lexico = null;

    public static function normalizar($texto)
    {
        $texto = mb_strtolower(trim((string) $texto));

        $texto = strtr($texto, [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ã' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o', 'õ' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
            'ñ' => 'n', 'ç' => 'c'
        ]);

        $texto = preg_replace('/[^a-z0-9]+/', ' ', $texto);

        return trim($texto);
    }

    private static function lexico()
    {
        if (self::$lexico === null) {
            $filas = Basedatos::conectar()
                ->query("SELECT tbtemapalabratermino AS termino, tbtemapalabratema AS tema, tbtemapalabratipo AS tipo FROM tbtemapalabra")
                ->fetchAll();
            self::$lexico = [];
            foreach ($filas as $fila) {
                self::$lexico[self::normalizar($fila['termino'])] = ['tema' => $fila['tema'], 'tipo' => $fila['tipo']];
            }
        }
        return self::$lexico;
    }

    public function clasificarTema($texto)
    {
        $texto = trim((string) $texto);

        if ($texto === '') {
            return ['exito' => false, 'mensaje' => 'Texto vacío.', 'clasificado' => false];
        }

        $lexico = self::lexico();
        $votos = [];
        $tipos = [];

        foreach (array_unique(explode(' ', self::normalizar($texto))) as $token) {
            if (isset($lexico[$token])) {
                $tema = $lexico[$token]['tema'];
                $votos[$tema] = ($votos[$tema] ?? 0) + 1;
                $tipos[$tema] = $lexico[$token]['tipo'];
            }
        }

        $sinClasificar = ['exito' => true, 'clasificado' => false, 'tipo' => null, 'tema' => null, 'score' => 0.0, 'candidatos' => array_keys($votos)];

        if (empty($votos)) {
            return $sinClasificar + ['motivo' => 'sin_termino_distintivo'];
        }

        arsort($votos);
        $tema = array_key_first($votos);
        $valores = array_values($votos);

        // Empate entre dos temas: no se puede decidir.
        if (count($valores) > 1 && $valores[0] === $valores[1]) {
            return $sinClasificar + ['motivo' => 'empate'];
        }

        return [
            'exito' => true,
            'clasificado' => true,
            'tipo' => strtolower($tipos[$tema]),
            'tema' => $tema,
            'score' => round($votos[$tema] / array_sum($votos), 4),
            'candidatos' => array_keys($votos)
        ];
    }
}
