<p align="center">
  <img src="docs/banner.svg" alt="CitaMatch, app de citas en PHP y MySQL" width="100%" />
</p>

# CitaMatch

App de citas en PHP (MVC) con MySQL/MariaDB. Recopila la actividad de los usuarios (música, comida, deporte, mensajes) y la convierte en información con estadísticas en SQL; las tareas especializadas se delegan a APIs externas.

## Capturas

| Inicio | Chat | Perfil y afinidad |
|---|---|---|
| ![Inicio](docs/capturas/inicio.png) | ![Chat](docs/capturas/chat.png) | ![Perfil y afinidad](docs/capturas/perfil.png) |

## Requisitos en Windows

- **PHP 8.3 o superior** con las extensiones `pdo_mysql`, `mysqli`, `curl`, `mbstring`, `gd`, `openssl` y `fileinfo` activadas en `php.ini`.
- **XAMPP** (solo se usa su MySQL/MariaDB y phpMyAdmin).

## Puesta en marcha

1. Abre el panel de XAMPP y enciende **MySQL**.
2. Doble clic en `crear-bd.bat`: crea la base `dbrrsscita` con datos de ejemplo.
3. Doble clic en `iniciar.bat` y abre http://localhost:8000

La primera vez, `iniciar.bat` crea `.env` a partir de `.env.example`. Ahí se configuran la base de datos y las claves de las APIs externas. `.env` no se sube a GitHub.

Usuarios de ejemplo: `admin` y `cliente`, con contraseña `B7K2M9R4`.

Datos de demostración (60 personas con escuchas, swipes, conversaciones, grupos y retos): `php BaseDatos/sembrardatos.php`. Se puede repetir sin duplicar; `--borrar` los quita. Todas usan la contraseña `B7K2M9R4`.

Base de datos en el navegador: http://localhost/phpmyadmin (con Apache encendido en XAMPP).

## Cómo funciona cada módulo

| Módulo | Cómo se resuelve |
|---|---|
| Perfilado de música, comida y deporte | Frecuencias por día, franja horaria y género calculadas desde la BD; se guardan en `tbperfilado`. |
| Perfiles afines | Porcentaje de gustos en común entre perfiles (`tbperfilado`). |
| Temas de interés en los chats | Palabras clave de la tabla `tbtemapalabra`. |
| Moderación de mensajes | Términos de la tabla `tbmoderacionpalabra` + API gratuita [PurgoMalum](https://www.purgomalum.com) (sin clave). |
| Inicio de sesión con rostro | API de [Face++](https://console.faceplusplus.com) (clave gratuita en `.env`). |
| Fotos de los retos | Se guardan en `Publico/imagenes/retos/`. |
| Vista previa de recetas | API de Microlink (plan gratuito sin clave). |
| Correos | API de Brevo (clave en `.env`). |

Pruebas: `php Pruebas/pruebas.php`, `php Pruebas/duplicados.php` y `node Pruebas/duplicados_harness.js`.

## Colaboradores

Agradecimiento a **Keylor Garcia** y **Andres Baltodano**, quienes ayudaron en una versión inicial del proyecto.
