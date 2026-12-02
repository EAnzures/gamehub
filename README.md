# GameHub — Proyecto SOA sencillo

Cuatro servicios en **PHP y SQLite**, basados en el servicio Torneos original: **un archivo PHP por operación**, parámetros en español y respuestas JSON. No necesitas MySQL, Composer, Node ni un framework.

## Abrir el proyecto

Requisitos: PHP 8.2+ con `pdo_sqlite`, `curl` y `mbstring` (ya disponibles en el PHP de XAMPP revisado en este equipo). Abre una terminal PowerShell en esta carpeta y ejecuta:

```powershell
powershell -ExecutionPolicy Bypass -File .\Iniciar.ps1
```

El script crea las cuatro bases y las claves si faltan, conserva tus datos e inicia los cuatro servicios. Visita **http://127.0.0.1:8003**.

Abre `configuracion.php`, copia el valor de `claveAdmin` y pégalo en «Clave de acceso». El acceso se comparte entre los cuatro servicios mediante una sesión PHP y una cookie HttpOnly: puedes cambiar de sección y recargar sin introducir la clave otra vez. Usa siempre las direcciones de los enlaces del panel (127.0.0.1). «Cerrar sesión» revoca el acceso en los cuatro servicios; también caduca tras dos horas sin actividad. Los archivos de sesión se guardan en `datos/sesiones/`, excluidos de Git. Esta solución local comparte almacenamiento de sesiones; no es un proveedor SSO externo para servidores independientes. `claveServicios` es para las llamadas internas y no se introduce en los formularios. No compartas ese archivo.

El puerto 8003 sirve el inicio y Torneos. Los otros servicios tienen sus propios procesos:

| Servicio | Página y base de URL | Base SQLite |
| --- | --- | --- |
| Jugadores | http://127.0.0.1:8001/jugadores/ | datos/jugadores.sqlite |
| Equipos | http://127.0.0.1:8002/equipos/ | datos/equipos.sqlite |
| Torneos | http://127.0.0.1:8003/torneos/ | datos/torneos.sqlite |
| Inscripciones | http://127.0.0.1:8004/inscripciones/ | datos/inscripciones.sqlite |

Deja la terminal abierta. **Ctrl+C** detiene los procesos. No es necesario encender Apache o MySQL ni copiar el proyecto a `htdocs`. No ejecutes todo con un único `php -S`: el servidor de desarrollo de PHP en Windows atiende una solicitud a la vez; las consultas de un servicio a otro necesitan procesos separados.



La lógica de cada operación está en su propio archivo; no hay un controlador que oculte todo el CRUD. Las utilidades comunes evitan repetir conexión, seguridad y formato de respuesta. Las reglas de inscripción se leen de principio a fin en **inscripciones/crearInscripcion.php**.

## Probar el flujo integrado

1. Crea dos jugadores y anota sus IDs.
2. Crea un equipo: capitán = uno de esos IDs; integrantes = ambos separados por coma, por ejemplo `1,2`.
3. Crea un torneo `Por equipos`, tamaño 2, cupo 4 y fecha futura.
4. Cambia su estado de `Proximo` a `Abierto`.
5. Crea la inscripción con `idTorneo` e `idEquipo`; deja vacío `idJugador`.
6. Comprueba la confirmación y la plantilla. Repite la petición para ver el error de duplicado. Cancela para liberar el lugar.

También hay torneos `Individual`, con tamaño 1 e inscripción mediante `idJugador`.

Para cargar ejemplos en un proyecto sin registros, con los servicios iniciados:

```powershell
php herramientas\datosEjemplo.php
```

Crea 4 jugadores, 2 equipos, 2 torneos con fechas futuras y una inscripción mediante HTTP. No añade datos si alguna lista ya contiene registros. Las fechas de los ejemplos no se actualizan automáticamente con el paso del tiempo.

## Contratos y pruebas

- Documentación navegable: http://127.0.0.1:8003/docs/api.html.
- Contratos descargables: `docs/contratos/*.openapi.json`; importables en Postman u otro cliente OpenAPI.
- Cada página de servicio muestra los parámetros, la operación, el código HTTP y el JSON recibido.
- GET consulta. POST crea, actualiza, cambia estado o elimina. Son endpoints HTTP/JSON orientados a operaciones (estilo RPC); no se presentan como un diseño REST puro por recursos.

```powershell
php pruebas\probar.php
php herramientas\exportarContratos.php
```

La primera orden arranca servicios en puertos libres, usa bases aisladas en `.pruebas/` y escribe `docs/resultado-pruebas.json`. No modifica tus bases de `datos/`. Incluye una prueba con dos procesos de Inscripciones compartiendo la misma base para comprobar el cupo bajo concurrencia real.

La prueba opcional `pruebas/navegador.py` usa Python, Playwright y Chrome; esos programas no son necesarios para ejecutar la aplicación ni las pruebas PHP. Con los servicios iniciados y esa dependencia disponible: `python pruebas/navegador.py`. La comprobación del inicio único, recarga, cierre global y protección de origen se ejecuta con `python pruebas/sesion.py`; no crea registros.

El documento técnico se revisa por separado y no está incluido en este repositorio. Las herramientas opcionales `generarInforme.py` y `generarDiagramas.py` son auxiliares de documentación; la primera necesita las fuentes del informe en `docs/`. No son dependencias de la aplicación.

## Reglas que debes conocer

- El capitán pertenece a la plantilla; un equipo tiene 1–10 integrantes. Un torneo por equipos requiere 2–10 jugadores por equipo.
- Solo se admite inscripción en estado `Abierto` y fecha de hoy o futura, según America/Mexico_City. Se usa una fecha, no una hora de inicio.
- Torneos define capacidad; Inscripciones controla ocupación. Se comprueba cupo y se escribe con una transacción `BEGIN IMMEDIATE` en Inscripciones.
- Un jugador no puede participar dos veces en el mismo torneo, ni con dos equipos diferentes.
- La inscripción conserva una copia de la plantilla y los nombres. Editar equipos no cambia inscripciones anteriores.
- Cancelar conserva historial y libera cupo. Eliminar una inscripción la borra físicamente. Jugadores, equipos y torneos se dan de baja lógicamente; sus nombres únicos siguen reservados y sus inscripciones previas no se cancelan automáticamente.
- Modalidad y tamaño quedan fijos después de crear el torneo. El cupo solo puede aumentar.
- Ciclo del torneo: `Proximo → Abierto → En curso → Finalizado`; también se puede cancelar. Desde Abierto se permite volver a Proximo para cerrar temporalmente las inscripciones. Finalizado y Cancelado son terminales.

## Ejecución individual para la demostración de fallas

Primero: `php herramientas/instalar.php`. Luego, en cuatro terminales PowerShell desde la raíz, asigna el servicio y ejecuta su servidor:

```powershell
$env:GAMEHUB_SERVICIO='jugadores'
php -S 127.0.0.1:8001 -t . herramientas/router.php
```

Repite con `equipos/8002`, `torneos/8003` e `inscripciones/8004`. Detén Equipos y trata de inscribir un equipo: debe aparecer 503. Reinícialo y reintenta. El lanzador conjunto detiene todo si un proceso termina; usa las terminales separadas para esta demostración.




El sistema se entrega para uso local. La configuración, las bases, logs y respaldos están excluidos de Git. No hay cuentas personales, pagos, resultados ni llaves eliminatorias. El prototipo no implementa transacciones distribuidas: una baja o cambio de estado simultáneo puede ocurrir entre la consulta remota y el guardado local. Las sesiones se comparten en disco y el despliegue está pensado para un único equipo.
