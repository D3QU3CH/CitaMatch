<?php

require_once __DIR__ . '/../../Configuracion/basedatos.php';

// Reconocimiento facial con la API de Face++ (https://console.faceplusplus.com, plan gratuito).
// Cada rostro registrado se guarda en un FaceSet de Face++ con user_id = tbperfilid;
// en MySQL solo se guarda el face_token (tbperfil.tbperfilrostrotoken).
class BiometriaModelo
{
    const FACESET = 'citamatch';
    const TAMANIO_MAXIMO = 2 * 1024 * 1024;

    public function disponible()
    {
        return FACEPP_API_KEY !== '' && FACEPP_API_SECRET !== '';
    }

    // Respuesta JSON de Face++ o null si falló.
    private function llamar($ruta, array $campos)
    {
        $ch = curl_init(rtrim(FACEPP_URL, '/') . '/' . $ruta);
        curl_setopt_array($ch, [
            CURLOPT_SSL_OPTIONS => CURL_SSL_OPCIONES,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $campos + ['api_key' => FACEPP_API_KEY, 'api_secret' => FACEPP_API_SECRET],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 5
        ]);
        $respuesta = curl_exec($ch);
        curl_close($ch);

        $datos = $respuesta === false ? null : json_decode($respuesta, true);
        if (!is_array($datos) || isset($datos['error_message'])) {
            error_log("Face++ {$ruta}: " . ($datos['error_message'] ?? 'sin respuesta'));
            return is_array($datos) ? $datos : null;
        }
        return $datos;
    }

    // Devuelve el JPEG/PNG en base64 sin el prefijo "data:", o null si no es una imagen válida.
    public function validarImagen($imagen)
    {
        if (!is_string($imagen)) {
            return null;
        }
        $base64 = preg_replace('~^data:image/[a-z]+;base64,~', '', $imagen);
        $binario = base64_decode($base64, true);
        if ($binario === false || strlen($binario) > self::TAMANIO_MAXIMO || !@getimagesizefromstring($binario)) {
            return null;
        }
        return $base64;
    }

    public function guardarRostroPerfil($tbperfilid, $imagenBase64)
    {
        $deteccion = $this->llamar('detect', ['image_base64' => $imagenBase64]);
        $token = $deteccion['faces'][0]['face_token'] ?? null;
        if ($token === null) {
            return false;
        }

        // Crea el FaceSet la primera vez; si ya existe Face++ responde FACESET_EXIST y se ignora.
        $this->llamar('faceset/create', ['outer_id' => self::FACESET]);

        $conexion = Basedatos::conectar();
        $stmt = $conexion->prepare("SELECT tbperfilrostrotoken FROM tbperfil WHERE tbperfilid = :id");
        $stmt->execute([':id' => (int) $tbperfilid]);
        $anterior = $stmt->fetchColumn();
        if ($anterior) {
            $this->llamar('faceset/removeface', ['outer_id' => self::FACESET, 'face_tokens' => $anterior]);
        }

        $agregado = $this->llamar('faceset/addface', ['outer_id' => self::FACESET, 'face_tokens' => $token]);
        if (empty($agregado['face_added'])) {
            return false;
        }
        $this->llamar('face/setuserid', ['face_token' => $token, 'user_id' => (string) (int) $tbperfilid]);

        $stmt = $conexion->prepare("UPDATE tbperfil SET tbperfilrostrotoken = :token WHERE tbperfilid = :id");
        return $stmt->execute([':token' => $token, ':id' => (int) $tbperfilid]);
    }

    // ['tbperfilid', 'score'] del rostro registrado que coincide, o null si nadie coincide.
    public function buscarRostro($imagenBase64)
    {
        $busqueda = $this->llamar('search', ['outer_id' => self::FACESET, 'image_base64' => $imagenBase64]);
        $mejor = $busqueda['results'][0] ?? null;
        // Umbral de Face++ para 1 falso positivo cada 100 000 comparaciones.
        $umbral = $busqueda['thresholds']['1e-5'] ?? null;

        if ($mejor === null || $umbral === null || $mejor['confidence'] < $umbral || $mejor['user_id'] === '') {
            return null;
        }

        return ['tbperfilid' => (int) $mejor['user_id'], 'score' => $mejor['confidence'] / 100];
    }
}
