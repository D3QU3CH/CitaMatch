<?php
require_once __DIR__ . '/../../Configuracion/basedatos.php';
require_once __DIR__ . '/temasmodelo.php';

// Moderación de mensajes: términos prohibidos en la tabla tbmoderacionpalabra
// (jerga local de drogas, violencia y contenido sexual) + la API gratuita PurgoMalum para groserías generales.
class ModeracionModelo
{
    private const URL_PURGOMALUM = 'https://www.purgomalum.com/service/containsprofanity';

    private static $terminos = null;

    private function terminos()
    {
        if (self::$terminos === null) {
            $filas = Basedatos::conectar()
                ->query("SELECT tbmoderacionpalabratermino AS termino, tbmoderacionpalabracategoria AS categoria FROM tbmoderacionpalabra")
                ->fetchAll();
            self::$terminos = [];
            foreach ($filas as $fila) {
                self::$terminos[TemasModelo::normalizar($fila['termino'])] = $fila['categoria'];
            }
        }
        return self::$terminos;
    }

    private function buscarTermino($texto)
    {
        $normalizado = ' ' . TemasModelo::normalizar($texto) . ' ';
        foreach ($this->terminos() as $termino => $categoria) {
            if ($termino !== '' && strpos($normalizado, ' ' . $termino . ' ') !== false) {
                return $categoria;
            }
        }
        return null;
    }

    // null si la API no respondió.
    private function consultarPurgoMalum($texto)
    {
        $ch = curl_init(self::URL_PURGOMALUM . '?' . http_build_query(['text' => $texto], '', '&', PHP_QUERY_RFC3986));
        curl_setopt_array($ch, [CURLOPT_SSL_OPTIONS => CURL_SSL_OPCIONES, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 4, CURLOPT_CONNECTTIMEOUT => 3]);
        $respuesta = curl_exec($ch);
        $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($respuesta === false || $codigo !== 200) {
            error_log('Moderacion: PurgoMalum no respondió (http=' . $codigo . ')');
            return null;
        }
        return trim($respuesta) === 'true';
    }

    public function evaluar($texto)
    {
        $texto = trim((string) $texto);
        $resultado = [
            'exito' => true,
            'bloqueado' => false,
            'categoria' => null,
            'score' => 0.0,
            'textoOriginal' => $texto,
            'textoEnmascarado' => null,
            'motivo' => 'permitido'
        ];

        if ($texto === '') {
            return array_merge($resultado, ['motivo' => 'texto_vacio']);
        }

        $categoria = $this->buscarTermino($texto);
        $motivo = 'termino_prohibido';

        if ($categoria === null && $this->consultarPurgoMalum($texto) === true) {
            $categoria = 'groseria';
            $motivo = 'api_purgomalum';
        }

        if ($categoria === null) {
            return $resultado;
        }

        return array_merge($resultado, [
            'bloqueado' => true,
            'categoria' => $categoria,
            'score' => 1.0,
            'textoEnmascarado' => MODERACION_TEXTO_BLOQUEADO,
            'motivo' => $motivo
        ]);
    }
}
