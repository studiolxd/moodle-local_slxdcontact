# Formulario de contacto (local_slxdcontact)

[English](README.md)

Plugin local de Moodle con una página de contacto pública en la que cualquiera, con sesión o sin ella, puede pedir
información sobre un curso o hacer una consulta general. Cada solicitud se guarda en el sitio, se envía completa al
equipo por correo (al responder se contesta a la persona) y se confirma a la persona con un acuse de recibo.

## Requisitos

- Moodle 4.5 a 5.3.
- Opcional: [local_slxdcatalogue](https://github.com/studiolxd/moodle-local_slxdcatalogue), para el menú de cursos y
  los enlaces a los cursos, y local_slxdbotguard, para Cloudflare Turnstile y sus otras comprobaciones. Ninguno es
  obligatorio y este plugin no depende de ellos.

## Instalación

Copia el plugin en `local/slxdcontact` y entra en Administración del sitio > Notificaciones.

## La página

El formulario está en `/local/slxdcontact/index.php`. Dos parámetros opcionales:

| Parámetro   | Qué hace                                                                          |
|-------------|-----------------------------------------------------------------------------------|
| `courseid`  | Preselecciona un curso en el menú.                                                |
| `returnurl` | Página del sitio de la que viene la persona (si no, se usa la de referencia). Se guarda con la solicitud y el botón «Continuar» vuelve a ella. |

Para conectarlo con el catálogo, pon como dirección de solicitud de información de local_slxdcatalogue
`/local/slxdcontact/index.php?courseid={courseid}`.

Quien ha iniciado sesión no escribe su nombre ni su correo: se usan los de su cuenta.

El formulario se envía sin salir de la página: los errores aparecen junto a cada campo y la confirmación ocupa el
sitio del formulario. Sin JavaScript se envía como un formulario normal.

## Incrustar el formulario en otra página

Cualquier página del sitio (una landing, un layout del tema, otro plugin) puede mostrar el mismo formulario:

```php
echo \local_slxdcontact\api::render_form([
    'courseid' => 0,     // Curso preseleccionado; si no se indica, se toma ?courseid= de la dirección de la página.
    'returnurl' => '',   // Dirección local de la página; '' es la página actual.
    'id' => 'contacto',  // Id del elemento que envuelve el formulario, el ancla para enlazarlo.
    'intro' => false,    // Si se muestra la introducción configurada en el plugin.
]);
```

Todas las opciones son opcionales. Llámala antes de imprimir el pie de la página: el formulario añade su JavaScript a
la página. Es el mismo formulario que el de la página de contacto, con los mismos ajustes y el mismo antispam, y se
envía igual: sin salir de la página o, sin JavaScript, a la página de contacto, cuyo botón «Continuar» vuelve a la
página que lo incrusta. La página se guarda con la solicitud. Un formulario por página.

Para elegir un curso desde la misma página:

- una dirección con el parámetro, como `/mi/landing.php?courseid=17#contacto`;
- o un enlace con el atributo `data-local-slxdcontact-courseid`, que elige el curso y lleva al formulario sin
  recargar la página:

  ```html
  <a href="#contacto" data-local-slxdcontact-courseid="17">Solicitar información</a>
  ```

El contenedor tiene `scroll-margin-top: 5rem`, para que una barra de navegación fija no tape el principio del
formulario; el tema puede cambiarlo.

## Ajustes

Administración del sitio > Extensiones > Extensiones locales > Formulario de contacto.

- **Destinatarios**: direcciones que reciben las solicitudes, separadas por comas. Si está vacío, el contacto de soporte
  del sitio.
- **Introducción**: texto encima del formulario.
- **Campos**: el nombre, el correo y la aceptación de la privacidad están siempre. Teléfono, empresa y mensaje pueden
  estar ocultos, ser opcionales u obligatorios. El menú de cursos muestra las fichas publicadas del catálogo o, sin
  catálogo, los cursos visibles.
- **Política de privacidad**: dirección enlazada desde la aceptación; si está vacía, la política del sitio, si la hay.
- **Consentimiento comercial**: una casilla opcional sin marcar, que se guarda con la solicitud y va en el evento.
- **Acuse de recibo**, **Guardar las solicitudes** y **Conservar las solicitudes** (una tarea programada borra las más
  antiguas; 12 meses por defecto).
- **Antispam**: tiempo mínimo y solicitudes por hora (por dirección IP, sesión y usuario cifrados; no se guardan
  direcciones IP).

## Solicitudes

Administración del sitio > Informes > Solicitudes de contacto: lista con filtros (estado, curso, texto), detalle,
estado (pendiente o atendida), borrado y descarga en cualquier formato de datos del sitio (CSV, Excel, ODS…).

| Capacidad                           | Por defecto | Permite                         |
|-------------------------------------|-------------|---------------------------------|
| `local/slxdcontact:viewrequests`    | Gestor      | Ver y descargar las solicitudes. |
| `local/slxdcontact:managerequests`  | Gestor      | Cambiarlas y borrarlas.          |

## Antispam

El formulario tiene su propio campo trampa, tiempo mínimo de rellenado y límite de envíos. Si está instalado
local_slxdbotguard, el formulario se registra con el hook `\local_slxdbotguard\hook\register_forms` y recibe sus
comprobaciones (entre ellas Cloudflare Turnstile), que se activan o desactivan en los ajustes de local_slxdbotguard.

## Para otros plugins

Cada solicitud lanza `\local_slxdcontact\event\request_created`, con `requestid`, `courseid` y `marketingconsent` en
`other` y el usuario, si tenía sesión, como usuario relacionado. Un plugin de CRM o de marketing puede observarlo, por
ejemplo para añadir a la persona a una lista si lo aceptó.

## Plantillas

Todo el HTML son plantillas Mustache que un tema puede sobrescribir en `templates/local_slxdcontact/`:

| Plantilla            | Qué pinta                                        |
|----------------------|--------------------------------------------------|
| `form`               | El formulario, en la página o incrustado: introducción, error y formulario (conserva sus atributos `data-region`). |
| `confirmation`       | El mensaje tras enviar.                          |
| `honeypot`           | El campo trampa para bots.                       |
| `email_team`         | Correo al equipo.                                |
| `email_confirmation` | Acuse de recibo a la persona.                    |
| `request`            | Detalle de una solicitud.                        |
| `requests_filters`   | Filtros de la lista de solicitudes.              |

## Privacidad

El plugin implementa la API de privacidad: una solicitud pertenece a un usuario si la envió con sesión o con el correo
de su cuenta, y se exporta y se borra con el resto de sus datos.

## Desarrollo

```bash
vendor/bin/phpunit --testsuite local_slxdcontact_testsuite
```

## Licencia

GNU GPL v3 o posterior. © 2026 Studio LXD.
